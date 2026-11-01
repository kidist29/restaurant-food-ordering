<?php
require_once __DIR__ . '/../config/config.php';
require_admin_role();
$admin = current_admin($pdo);
$page_title = 'Manage Orders';

$statuses = ['Pending', 'Confirmed', 'Preparing', 'Ready', 'Out for Delivery', 'Delivered', 'Cancelled'];

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verify_csrf();
    $id = (int)$_POST['order_id'];
    $status = $_POST['status'] ?? '';
    [$ok, $msg] = transition_order_status($pdo, $id, $status, $admin['role'], $admin['id'], null, 'Updated by ' . $admin['username']);
    set_flash($ok ? 'success' : 'error', $msg);
    redirect('/admin/orders.php' . (isset($_GET['view']) ? '?view=' . (int)$_GET['view'] : ''));
}

// Update payment status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    verify_csrf();
    $id = (int)$_POST['order_id'];
    $pstatus = $_POST['payment_status'] ?? '';
    $chk = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
    $chk->execute([$id]);
    $o_st = $chk->fetchColumn();
    if ($o_st === false) {
        set_flash('error', 'Order not found.');
    } elseif ($o_st === 'Cancelled' && $pstatus === 'paid') {
        set_flash('error', 'A cancelled order cannot be marked as paid.');
    } elseif (set_payment_status($pdo, $id, $pstatus)) {
        set_flash('success', 'Payment status updated.');
    } else {
        set_flash('error', 'Invalid payment status.');
    }
    redirect('/admin/orders.php?view=' . $id);
}

// Single order view
$view_id = (int)($_GET['view'] ?? 0);
if ($view_id) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$view_id]);
    $order = $stmt->fetch();
    if ($order) {
        $items_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $items_stmt->execute([$order['id']]);
        $order_items = $items_stmt->fetchAll();

        $pay_stmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = ?");
        $pay_stmt->execute([$order['id']]);
        $payment = $pay_stmt->fetch();

        $hist_stmt = $pdo->prepare("SELECT * FROM order_status_history WHERE order_id = ? ORDER BY id");
        $hist_stmt->execute([$order['id']]);
        $history = $hist_stmt->fetchAll();
        $next_statuses = allowed_next_statuses($order['status'], $admin['role']);
    }
}

if (empty($order)) {
    $status_filter = trim($_GET['status'] ?? '');
    $search = trim($_GET['q'] ?? '');
    $sql = "SELECT * FROM orders WHERE 1=1";
    $params = [];
    if ($status_filter !== '' && in_array($status_filter, $statuses, true)) {
        $sql .= " AND status = ?";
        $params[] = $status_filter;
    }
    if ($search !== '') {
        $sql .= " AND (order_code LIKE ? OR full_name LIKE ? OR phone LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($order)): ?>
  <a href="<?= BASE_URL ?>/admin/orders.php" style="color:var(--gold-dark);font-weight:600;font-size:14px;"><i class="fa-solid fa-arrow-left"></i> Back to all orders</a>

  <div class="dash-card mt-4">
    <div class="order-card-head">
      <div>
        <h3>Order #<?= e($order['order_code']) ?></h3>
        <span class="form-note">Placed <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
      </div>
      <span class="badge <?= status_badge_class($order['status']) ?>"><?= e($order['status']) ?></span>
    </div>

    <form method="POST" class="d-flex gap-2 mt-4" style="align-items:center;">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
      <label style="font-weight:600;font-size:14px;">Update Status:</label>
      <select name="status" class="status-select">
        <option value="" selected disabled>Current: <?= e($order['status']) ?></option>
        <?php foreach ($next_statuses as $s): ?>
          <option value="<?= e($s) ?>"><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="update_status" class="btn btn-gold btn-sm" <?= empty($next_statuses) ? 'disabled' : '' ?>>Update</button>
    </form>

    <form method="POST" class="d-flex gap-2 mt-4" style="align-items:center;">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
      <label style="font-weight:600;font-size:14px;">Payment Status:</label>
      <select name="payment_status" class="status-select">
        <?php foreach (['pending', 'paid', 'failed'] as $ps): ?>
          <option value="<?= $ps ?>" <?= ($payment['status'] ?? 'pending') === $ps ? 'selected' : '' ?>><?= ucfirst($ps) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="update_payment" class="btn btn-gold btn-sm">Update</button>
    </form>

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

    <h4 style="margin:26px 0 12px;">Customer & Delivery Info</h4>
    <p style="color:var(--text-muted);font-size:14px;line-height:1.9;">
      <strong>Name:</strong> <?= e($order['full_name']) ?><br>
      <strong>Phone:</strong> <?= e($order['phone']) ?><br>
      <strong>Email:</strong> <?= e($order['email']) ?><br>
      <strong>Address:</strong> <?= e($order['address']) ?><br>
      <?php if ($order['delivery_note']): ?><strong>Note:</strong> <?= e($order['delivery_note']) ?><br><?php endif; ?>
      <strong>Payment Method:</strong> <?= $order['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card Gateway' ?><br>
      <strong>Payment Status:</strong> <span class="badge <?= ($payment['status'] ?? 'pending') === 'paid' ? 'badge-ready' : 'badge-pending' ?>"><?= e(ucfirst($payment['status'] ?? 'pending')) ?></span>
    </p>

    <h4 style="margin:26px 0 12px;">Status History</h4>
    <div class="table-wrap">
      <table>
        <thead><tr><th>When</th><th>From</th><th>To</th><th>By</th></tr></thead>
        <tbody>
          <?php foreach ($history as $h): ?>
            <tr>
              <td><?= date('M j, Y g:i A', strtotime($h['created_at'])) ?></td>
              <td><?= e($h['old_status'] ?? '—') ?></td>
              <td><?= e($h['new_status']) ?></td>
              <td><?= e(ucfirst($h['changed_by_type'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

<?php else: ?>
  <div class="d-flex" style="justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:14px;">
    <div class="filter-chips" style="margin-bottom:0;">
      <a href="<?= BASE_URL ?>/admin/orders.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" class="filter-chip <?= empty($_GET['status']) ? 'active' : '' ?>">All</a>
      <?php foreach ($statuses as $s): ?>
        <a href="<?= BASE_URL ?>/admin/orders.php?status=<?= urlencode($s) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" class="filter-chip <?= ($_GET['status'] ?? '') === $s ? 'active' : '' ?>"><?= e($s) ?></a>
      <?php endforeach; ?>
    </div>
    <form method="GET" class="toolbar-search" style="box-shadow:var(--shadow);">
      <?php if (!empty($_GET['status'])): ?><input type="hidden" name="status" value="<?= e($_GET['status']) ?>"><?php endif; ?>
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search by order # or customer...">
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Order</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?= e($o['order_code']) ?></td>
            <td><?= e($o['full_name']) ?></td>
            <td><?= e($o['phone']) ?></td>
            <td><?= money($o['total']) ?></td>
            <td><span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
            <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline">View</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?>
          <tr><td colspan="7" class="text-center" style="color:var(--text-muted);padding:30px;">No orders found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
