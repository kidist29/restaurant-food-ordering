<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Order Confirmed';
$page_description = 'Your Golden Fork order has been placed successfully.';
$no_index = true;

require_login();

$code = trim($_GET['code'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? AND user_id = ?");
$stmt->execute([$code, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect('/index.php');
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="section">
  <div class="container">
    <div class="confirm-box">
      <div class="confirm-icon"><i class="fa-solid fa-check"></i></div>
      <h1 style="font-size:30px;">Order Placed Successfully!</h1>
      <p style="color:var(--text-muted);margin-top:10px;">Thank you, <?= e($order['full_name']) ?>! Your order has been received and is being processed.</p>
      <div class="confirm-code">Order #<?= e($order['order_code']) ?></div>
      <div style="display:flex;gap:14px;justify-content:center;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/customer/orders.php" class="btn btn-gold">Track My Order</a>
        <a href="<?= BASE_URL ?>/menu.php" class="btn btn-outline">Order More Food</a>
      </div>
      <p class="form-note" style="margin-top:26px;">A confirmation has been recorded for <?= e($order['email']) ?>. Payment method: Cash on Delivery — Total: <?= money($order['total']) ?><?php if ($order['discount'] > 0): ?> (<?= e($order['coupon_code']) ?> saved you <?= money($order['discount']) ?>)<?php endif; ?></p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
