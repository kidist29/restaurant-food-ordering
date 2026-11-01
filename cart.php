<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Your Cart';
$page_description = 'Review the items in your Golden Fork cart before checkout.';
$no_index = true;

// ---- Coupon apply / remove (server-side; session only stores the code,
// the discount amount is always recomputed live, never trusted from before) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['apply_coupon'])) {
        $code = trim($_POST['coupon_code'] ?? '');
        $subtotal_check = cart_subtotal($pdo);
        $result = validate_coupon($pdo, $code, $subtotal_check);
        if ($result['valid']) {
            $_SESSION['coupon_code'] = strtoupper($code);
            set_flash('success', $result['message']);
        } else {
            unset($_SESSION['coupon_code']);
            set_flash('error', $result['message']);
        }
    } elseif (isset($_POST['remove_coupon'])) {
        unset($_SESSION['coupon_code']);
        set_flash('success', 'Coupon removed.');
    }
    redirect('/cart.php');
}

$cart_details = get_cart_details($pdo);
$subtotal = 0;
$has_unavailable = false;
$has_adjusted = false;
foreach ($cart_details as $row) {
    $subtotal += $row['total'];
    if (!$row['in_stock']) $has_unavailable = true;
    if ($row['adjusted']) $has_adjusted = true;
}

$discount = 0;
$coupon_message = null;
if (!empty($_SESSION['coupon_code'])) {
    $result = validate_coupon($pdo, $_SESSION['coupon_code'], $subtotal);
    if ($result['valid']) {
        $discount = $result['discount'];
    } else {
        // Coupon no longer qualifies (e.g. cart shrank below minimum) — keep
        // the code visible with an explanation rather than silently dropping it.
        $coupon_message = $result['message'];
    }
}

$after_discount = max(0, $subtotal - $discount);
$delivery_fee = $after_discount > 0 ? ($after_discount >= FREE_DELIVERY_THRESHOLD ? 0 : DELIVERY_FEE) : 0;
$grand_total = $after_discount + $delivery_fee;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Your Cart</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / Cart</div>
  </div>
</div>

<section class="section">
  <div class="container">
    <?php if (empty($cart_details)): ?>
      <div class="empty-state">
        <i class="fa-solid fa-cart-shopping"></i>
        <h3>Your cart is empty</h3>
        <p>Looks like you haven't added anything to your cart yet.</p>
        <a href="<?= BASE_URL ?>/menu.php" class="btn btn-gold">Browse Menu</a>
      </div>
    <?php else: ?>
      <?php if ($has_adjusted): ?>
        <div class="alert alert-error" style="background:#fff8e6;border-color:#f0d78c;color:#7a5c00;">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <div>Some item quantities were adjusted to match current stock availability.</div>
        </div>
      <?php endif; ?>

      <div class="cart-layout">
        <div>
          <div style="display:flex;justify-content:flex-end;margin-bottom:12px;">
            <button type="button" class="menu-filter-clear" onclick="clearCartAndReload()">
              <i class="fa-solid fa-trash-can"></i> Clear Cart
            </button>
          </div>

          <?php foreach ($cart_details as $row): $food = $row['food']; ?>
            <div class="cart-item <?= !$row['in_stock'] ? 'cart-item-unavailable' : '' ?>" id="cart-item-<?= (int)$food['id'] ?>">
              <img src="<?= e($food['image']) ?>" alt="<?= e($food['name']) ?>" loading="lazy">
              <div class="cart-item-info">
                <h4><?= e($food['name']) ?></h4>
                <?php if (!$row['in_stock']): ?>
                  <span class="food-stock-note"><i class="fa-solid fa-circle-exclamation"></i> No longer available</span>
                <?php else: ?>
                  <span class="unit-price"><?= money($food['price']) ?> each</span>
                  <?php if ($row['adjusted']): ?>
                    <span class="food-stock-note"><i class="fa-solid fa-triangle-exclamation"></i> Adjusted to <?= (int)$row['qty'] ?> (max in stock)</span>
                  <?php elseif ((int)$food['stock'] <= 5): ?>
                    <span class="food-stock-note"><i class="fa-solid fa-triangle-exclamation"></i> Only <?= (int)$food['stock'] ?> left</span>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <?php if ($row['in_stock']): ?>
                <div class="qty-control">
                  <button type="button" onclick="updateCartQty(<?= (int)$food['id'] ?>, <?= (int)$row['qty'] - 1 ?>)" aria-label="Decrease quantity of <?= e($food['name']) ?>">−</button>
                  <span><?= (int)$row['qty'] ?></span>
                  <button type="button" onclick="updateCartQty(<?= (int)$food['id'] ?>, <?= (int)$row['qty'] + 1 ?>)" aria-label="Increase quantity of <?= e($food['name']) ?>" <?= (int)$row['qty'] >= (int)$food['stock'] ? 'disabled title="Maximum stock reached"' : '' ?>>+</button>
                </div>
                <div class="cart-item-total"><?= money($row['total']) ?></div>
              <?php else: ?>
                <div></div>
                <div class="cart-item-total">—</div>
              <?php endif; ?>
              <button class="remove-btn" onclick="removeFromCart(<?= (int)$food['id'] ?>)" title="Remove item" aria-label="Remove <?= e($food['name']) ?> from cart">
                <i class="fa-solid fa-trash"></i>
              </button>
            </div>
          <?php endforeach; ?>
          <a href="<?= BASE_URL ?>/menu.php" class="btn btn-outline" style="margin-top:10px;"><i class="fa-solid fa-arrow-left"></i> Continue Shopping</a>
        </div>

        <div class="summary-card">
          <h3 style="margin-bottom:18px;">Order Summary</h3>

          <form method="POST" class="coupon-form">
            <?= csrf_field() ?>
            <?php if (!empty($_SESSION['coupon_code']) && $discount > 0): ?>
              <div class="coupon-applied">
                <span><i class="fa-solid fa-tag"></i> <?= e($_SESSION['coupon_code']) ?> applied</span>
                <button type="submit" name="remove_coupon">Remove</button>
              </div>
            <?php else: ?>
              <div class="coupon-input">
                <input type="text" name="coupon_code" placeholder="Coupon code" value="<?= e($_SESSION['coupon_code'] ?? '') ?>">
                <button type="submit" name="apply_coupon" class="btn btn-dark btn-sm">Apply</button>
              </div>
              <?php if ($coupon_message): ?><p class="form-error" style="font-size:12.5px;margin-top:6px;"><?= e($coupon_message) ?></p><?php endif; ?>
            <?php endif; ?>
          </form>

          <div class="summary-row"><span>Subtotal</span><span><?= money($subtotal) ?></span></div>
          <?php if ($discount > 0): ?>
            <div class="summary-row" style="color:var(--success);"><span>Discount</span><span>−<?= money($discount) ?></span></div>
          <?php endif; ?>
          <div class="summary-row">
            <span>Delivery Fee</span>
            <span><?= $delivery_fee == 0 ? 'FREE' : money($delivery_fee) ?></span>
          </div>
          <?php if ($after_discount > 0 && $after_discount < FREE_DELIVERY_THRESHOLD): ?>
            <p class="form-note">Add <?= money(FREE_DELIVERY_THRESHOLD - $after_discount) ?> more for free delivery!</p>
          <?php endif; ?>
          <div class="summary-row total"><span>Total</span><span><?= money($grand_total) ?></span></div>

          <?php if ($has_unavailable): ?>
            <p class="form-error" style="margin-top:10px;">Remove unavailable items before checking out.</p>
            <button class="btn btn-outline btn-block mt-4" disabled>Proceed to Checkout</button>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-gold btn-block mt-4">Proceed to Checkout <i class="fa-solid fa-arrow-right"></i></a>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<script>
function clearCartAndReload() {
  if (!confirm('Remove all items from your cart?')) return;
  goldFetch(`${BASE}/ajax/cart-action.php`, { action: 'clear' })
    .then(res => { if (res.success) window.location.reload(); });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
