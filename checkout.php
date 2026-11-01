<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Checkout';
$page_description = 'Complete your Golden Fork order — enter delivery details and choose a payment method.';
$no_index = true;

require_login();

$cart_details = get_cart_details($pdo);
if (empty($cart_details)) {
    set_flash('error', 'Your cart is empty. Add some items before checking out.');
    redirect('/menu.php');
}

// Defense in depth: get_cart_details() already flags anything that's no
// longer purchasable. Don't let checkout render at all if the cart still
// contains an unavailable item — send the user back to fix it first,
// even if they navigated here directly instead of via the Cart page.
foreach ($cart_details as $row) {
    if (!$row['in_stock']) {
        set_flash('error', 'Some items in your cart are no longer available. Please review your cart before checking out.');
        redirect('/cart.php');
    }
}

$user = current_user($pdo);
$subtotal = 0;
foreach ($cart_details as $row) { $subtotal += $row['total']; }

$discount = 0;
$applied_coupon_code = null;
if (!empty($_SESSION['coupon_code'])) {
    $coupon_check = validate_coupon($pdo, $_SESSION['coupon_code'], $subtotal);
    if ($coupon_check['valid']) {
        $discount = $coupon_check['discount'];
        $applied_coupon_code = strtoupper($_SESSION['coupon_code']);
    } else {
        // No longer valid at this cart total — drop it quietly, checkout can proceed without it.
        unset($_SESSION['coupon_code']);
    }
}

$after_discount = max(0, $subtotal - $discount);
$delivery_fee = $after_discount >= FREE_DELIVERY_THRESHOLD ? 0 : DELIVERY_FEE;
$grand_total = $after_discount + $delivery_fee;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // ---- Duplicate-submission guard ----
    // Separate from CSRF: this is a one-time token that's consumed the
    // instant a POST arrives, so a double-click, a slow network retry, or
    // a back-button resubmission can't create two orders from one checkout.
    $submitted_token = $_POST['checkout_token'] ?? '';
    $expected_token  = $_SESSION['checkout_token'] ?? '';
    if ($submitted_token === '' || $expected_token === '' || !hash_equals($expected_token, $submitted_token)) {
        set_flash('error', 'It looks like this order may have already been submitted. Please check your order history before placing it again.');
        redirect('/customer/orders.php');
    }
    unset($_SESSION['checkout_token']);

    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $note      = trim($_POST['delivery_note'] ?? '');
    $payment   = $_POST['payment_method'] ?? 'cod';

    if ($full_name === '') $errors[] = 'Full name is required.';
    if ($phone === '') $errors[] = 'Phone number is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($address === '') $errors[] = 'Delivery address is required.';
    if (!in_array($payment, ['cod', 'card_gateway'], true)) $errors[] = 'Invalid payment method.';
    if ($payment === 'card_gateway') $errors[] = 'Online card payment is not available yet. Please choose Cash on Delivery.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // ---- Re-check stock under a row lock, at the actual moment of
            // purchase. This is the real source of truth — everything shown
            // on the cart/checkout page so far was best-effort display only.
            // Locking these specific rows prevents two customers from both
            // successfully buying the last unit of something at the same time.
            $food_ids = array_map(fn($r) => (int)$r['food']['id'], $cart_details);
            $placeholders = implode(',', array_fill(0, count($food_ids), '?'));
            $lock_stmt = $pdo->prepare("SELECT id, name, price, stock, is_available FROM foods WHERE id IN ($placeholders) FOR UPDATE");
            $lock_stmt->execute($food_ids);
            $locked_foods = [];
            foreach ($lock_stmt->fetchAll() as $lf) { $locked_foods[$lf['id']] = $lf; }

            $stock_errors = [];
            $verified_subtotal = 0;
            $verified_items = [];
            foreach ($cart_details as $row) {
                $id = (int)$row['food']['id'];
                $qty = (int)$row['qty'];
                $live = $locked_foods[$id] ?? null;

                if (!$live || !$live['is_available'] || (int)$live['stock'] <= 0) {
                    $stock_errors[] = ($live['name'] ?? $row['food']['name']) . ' just went out of stock.';
                    continue;
                }
                if ($qty > (int)$live['stock']) {
                    $stock_errors[] = 'Only ' . (int)$live['stock'] . ' × ' . $live['name'] . ' available (you had ' . $qty . ' in your cart).';
                    continue;
                }
                // Use the live, locked price — not whatever was shown earlier —
                // as the authoritative price for this order line.
                $line_total = $live['price'] * $qty;
                $verified_subtotal += $line_total;
                $verified_items[] = ['food' => $live, 'qty' => $qty, 'total' => $line_total];
            }

            if (!empty($stock_errors)) {
                $pdo->rollBack();
                set_flash('error', 'We had to stop your order: ' . implode(' ', $stock_errors) . ' Please review your cart.');
                redirect('/cart.php');
            }

            // Re-validate the coupon one final time against the verified subtotal,
            // locking the coupon row so concurrent checkouts can't both squeeze
            // through the last use of a limited-use code (same race-condition
            // class as the stock check above).
            $final_discount = 0;
            $final_coupon = null;
            if ($applied_coupon_code) {
                $recheck = validate_coupon($pdo, $applied_coupon_code, $verified_subtotal, true);
                if ($recheck['valid']) {
                    $final_discount = $recheck['discount'];
                    $final_coupon = $recheck['coupon'];
                }
            }
            $final_after_discount = max(0, $verified_subtotal - $final_discount);
            $final_delivery = $final_after_discount >= FREE_DELIVERY_THRESHOLD ? 0 : DELIVERY_FEE;
            $final_total = $final_after_discount + $final_delivery;

            $address_id = save_customer_address($pdo, $_SESSION['user_id'], $full_name, $phone, $address, $note);

            $order_code = generate_order_code();
            $ins = $pdo->prepare("INSERT INTO orders
                (order_code, user_id, address_id, full_name, phone, email, address, delivery_note, payment_method, coupon_code, subtotal, discount, delivery_fee, total, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')");
            $ins->execute([
                $order_code, $_SESSION['user_id'], $address_id, $full_name, $phone, $email, $address, $note,
                'cod', $final_coupon ? $final_coupon['code'] : null,
                $verified_subtotal, $final_discount, $final_delivery, $final_total,
            ]);
            $order_id = $pdo->lastInsertId();

            $item_stmt  = $pdo->prepare("INSERT INTO order_items (order_id, food_id, food_name, price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)");
            $stock_stmt = $pdo->prepare("UPDATE foods SET stock = stock - ? WHERE id = ?");
            foreach ($verified_items as $vi) {
                $item_stmt->execute([$order_id, $vi['food']['id'], $vi['food']['name'], $vi['food']['price'], $vi['qty'], $vi['total']]);
                // Safe because we're still holding the FOR UPDATE lock from above.
                $stock_stmt->execute([$vi['qty'], $vi['food']['id']]);
            }

            $pay_stmt = $pdo->prepare("INSERT INTO payments (order_id, method, amount, status) VALUES (?, 'cod', ?, 'pending')");
            $pay_stmt->execute([$order_id, $final_total]);

            $pdo->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_type, changed_by_id, note)
                           VALUES (?, NULL, 'Pending', 'customer', ?, 'Order placed')")->execute([$order_id, $_SESSION['user_id']]);

            if ($final_coupon) {
                $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")->execute([$final_coupon['id']]);
            }

            $pdo->commit();

            // Clear cart + coupon only after the transaction has fully committed
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon_code']);

            redirect('/order-confirmation.php?code=' . urlencode($order_code));
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Checkout failed: ' . $e->getMessage());
            $errors[] = 'Something went wrong while placing your order. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

// Issue a fresh one-time token for this render of the form — covers the
// initial GET, and also a POST that fell through to re-render with
// validation errors (its earlier token was already consumed above).
if (empty($_SESSION['checkout_token'])) {
    $_SESSION['checkout_token'] = bin2hex(random_bytes(16));
}
?>

<div class="page-banner">
  <div class="container">
    <h1>Checkout</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / <a href="<?= BASE_URL ?>/cart.php">Cart</a> / Checkout</div>
  </div>
</div>

<section class="section">
  <div class="container">
    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <i class="fa-solid fa-circle-exclamation"></i>
        <div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div>
      </div>
    <?php endif; ?>

    <form method="POST" class="checkout-grid" id="checkoutForm" onsubmit="return lockCheckoutSubmit(this);">
      <?= csrf_field() ?>
      <input type="hidden" name="checkout_token" value="<?= e($_SESSION['checkout_token']) ?>">
      <div class="form-card wide">
        <h3 style="margin-bottom:20px;">Delivery Information</h3>
        <div class="form-row">
          <div class="form-group">
            <label>Full Name <span class="required">*</span></label>
            <input type="text" name="full_name" class="form-control" value="<?= e($_POST['full_name'] ?? $user['full_name']) ?>" required>
          </div>
          <div class="form-group">
            <label>Phone Number <span class="required">*</span></label>
            <input type="text" name="phone" class="form-control" value="<?= e($_POST['phone'] ?? $user['phone']) ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label>Email Address <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" value="<?= e($_POST['email'] ?? $user['email']) ?>" required>
        </div>
        <div class="form-group">
          <label>Delivery Address <span class="required">*</span></label>
          <textarea name="address" class="form-control" placeholder="Street, building, city..." required><?= e($_POST['address'] ?? $user['address']) ?></textarea>
        </div>
        <div class="form-group">
          <label>Order Notes (optional)</label>
          <input type="text" name="delivery_note" class="form-control" placeholder="E.g. Ring the bell twice, no onions, leave at door..." value="<?= e($_POST['delivery_note'] ?? '') ?>">
        </div>

        <h3 style="margin:26px 0 16px;">Payment Method</h3>
        <label class="payment-option selected">
          <input type="radio" name="payment_method" value="cod" checked>
          <i class="fa-solid fa-money-bill-wave" style="font-size:20px;color:var(--gold-dark);"></i>
          <div><strong>Cash on Delivery</strong><div class="form-note">Pay with cash when your order arrives.</div></div>
        </label>
        <label class="payment-option">
          <input type="radio" name="payment_method" value="card_gateway">
          <i class="fa-solid fa-credit-card" style="font-size:20px;color:var(--gold-dark);"></i>
          <div><strong>Credit / Debit Card</strong><div class="form-note">Online card payment gateway.</div></div>
          <span class="disabled-tag">Not yet implemented</span>
        </label>
      </div>

      <div class="order-summary-mini">
        <h3 style="margin-bottom:16px;">Your Order</h3>
        <?php foreach ($cart_details as $row): ?>
          <div class="mini-item">
            <span><?= (int)$row['qty'] ?> × <?= e($row['food']['name']) ?></span>
            <span><?= money($row['total']) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="summary-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
        <?php if ($discount > 0): ?>
          <div class="summary-row" style="color:var(--success);">
            <span>Discount <?= $applied_coupon_code ? '(' . e($applied_coupon_code) . ')' : '' ?></span>
            <span>−<?= money($discount) ?></span>
          </div>
        <?php endif; ?>
        <div class="summary-row"><span>Delivery Fee</span><span><?= $delivery_fee == 0 ? 'FREE' : money($delivery_fee) ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= money($grand_total) ?></span></div>
        <button type="submit" id="placeOrderBtn" class="btn btn-gold btn-block mt-4"><i class="fa-solid fa-lock"></i> Place Order</button>
      </div>
    </form>
  </div>
</section>

<script>
// First line of defense against a double-click creating two orders — the
// real protection is the server-side one-time checkout token, since this
// alone can't stop a resubmitted request or a slow network retry.
function lockCheckoutSubmit(form) {
  const btn = document.getElementById('placeOrderBtn');
  if (btn.disabled) return false; // already submitting — ignore extra clicks
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Placing your order...';
  return true;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
