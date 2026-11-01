<?php
require_once __DIR__ . '/../config/config.php';
$page_title = 'My Orders';
$page_description = 'View your Golden Fork order history and track current orders.';
$no_index = true;
require_login();

$user = current_user($pdo);

// Single order detail view
$view_code = trim($_GET['view'] ?? '');
$order = null;
$order_items = [];

if ($view_code !== '') {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ? AND user_id = ?");
    $stmt->execute([$view_code, $user['id']]);
    $order = $stmt->fetch();
    if ($order) {
        $items_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $items_stmt->execute([$order['id']]);
        $order_items = $items_stmt->fetchAll();
    }
}

// Handle cancel request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    verify_csrf();
    $order_id = (int)$_POST['order_id'];
    [$ok, $msg] = transition_order_status($pdo, $order_id, 'Cancelled', 'customer', $user['id'], $user['id'], 'Cancelled by customer');
    set_flash($ok ? 'success' : 'error', $ok ? 'Your order has been cancelled.' : 'This order can no longer be cancelled.');
    redirect('/customer/orders.php');
}

if (!$order) {
    $orders_stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $orders_stmt->execute([$user['id']]);
    $orders = $orders_stmt->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>My Orders</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / My Orders</div>
  </div>
</div>

<section class="section">
  <div class="container dash-layout">
    <?php require __DIR__ . '/../includes/customer-sidebar.php'; ?>

    <div>
      <?php if ($order): ?>
        <div class="dash-card">
          <a href="<?= BASE_URL ?>/customer/orders.php" style="color:var(--gold-dark);font-weight:600;font-size:14px;"><i class="fa-solid fa-arrow-left"></i> Back to all orders</a>
          <div class="order-card-head" style="margin-top:18px;">
            <div>
              <h3>Order #<?= e($order['order_code']) ?></h3>
              <span class="form-note">Placed on <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
            </div>
            <span class="badge <?= status_badge_class($order['status']) ?>"><?= e($order['status']) ?></span>
          </div>

          <?php if ($order['status'] === 'Cancelled'): ?>
            <div class="tracker-cancelled"><i class="fa-solid fa-circle-xmark"></i> This order was cancelled.</div>
          <?php else: ?>
            <?php $steps = ['Pending', 'Confirmed', 'Preparing', 'Ready', 'Out for Delivery', 'Delivered']; $progress = status_progress($order['status']); ?>
            <div class="tracker">
              <div class="tracker-fill" style="width:<?= $progress ?>%;"></div>
              <?php foreach ($steps as $i => $step):
                  $done = array_search($order['status'], $steps) >= $i; ?>
                <div class="tracker-step <?= $done ? 'done' : '' ?>">
                  <div class="tracker-dot"><i class="fa-solid <?= $done ? 'fa-check' : 'fa-circle' ?>" style="<?= $done ? '' : 'font-size:8px;' ?>"></i></div>
                  <span><?= e($step) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <h4 style="margin:26px 0 12px;">Items</h4>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
              <tbody>
                <?php foreach ($order_items as $item): ?>
                  <tr>
                    <td><?= e($item['food_name']) ?></td>
                    <td><?= money($item['price']) ?></td>
                    <td><?= (int)$item['quantity'] ?></td>
                    <td><?= money($item['line_total']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div style="max-width:320px;margin-left:auto;margin-top:20px;">
            <div class="summary-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
            <?php if ($order['discount'] > 0): ?>
              <div class="summary-row" style="color:var(--success);">
                <span>Discount <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span>
                <span>−<?= money($order['discount']) ?></span>
              </div>
            <?php endif; ?>
            <div class="summary-row"><span>Delivery Fee</span><span><?= money($order['delivery_fee']) ?></span></div>
            <div class="summary-row total"><span>Total</span><span><?= money($order['total']) ?></span></div>
          </div>

          <h4 style="margin:26px 0 12px;">Delivery Details</h4>
          <p style="color:var(--text-muted);font-size:14px;line-height:1.9;">
            <strong>Name:</strong> <?= e($order['full_name']) ?><br>
            <strong>Phone:</strong> <?= e($order['phone']) ?><br>
            <strong>Address:</strong> <?= e($order['address']) ?><br>
            <?php if ($order['delivery_note']): ?><strong>Note:</strong> <?= e($order['delivery_note']) ?><br><?php endif; ?>
            <strong>Payment:</strong> Cash on Delivery
          </p>

          <?php if (in_array($order['status'], ['Pending', 'Confirmed'])): ?>
            <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this order?');" style="margin-top:20px;">
              <?= csrf_field() ?>
              <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
              <button type="submit" name="cancel_order" class="btn btn-danger btn-sm">Cancel Order</button>
            </form>
          <?php endif; ?>
        </div>

      <?php elseif (empty($orders)): ?>
        <div class="empty-state">
          <i class="fa-solid fa-receipt"></i>
          <h3>No orders yet</h3>
          <p>When you place an order, it will show up here.</p>
          <a href="<?= BASE_URL ?>/menu.php" class="btn btn-gold">Order Now</a>
        </div>
      <?php else: ?>
        <?php foreach ($orders as $o): ?>
          <div class="order-card">
            <div class="order-card-head">
              <div>
                <h4>Order #<?= e($o['order_code']) ?></h4>
                <span class="form-note"><?= date('M j, Y g:i A', strtotime($o['created_at'])) ?></span>
              </div>
              <span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span>
            </div>
            <div class="order-card-items">Total: <strong><?= money($o['total']) ?></strong> · Cash on Delivery</div>
            <a href="<?= BASE_URL ?>/customer/orders.php?view=<?= urlencode($o['order_code']) ?>" class="btn btn-outline btn-sm">View Details</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
