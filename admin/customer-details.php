<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Customer Details';

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT id, full_name, email, phone, address, status, created_at FROM users WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();

if (!$customer) {
    set_flash('error', 'Customer not found.');
    redirect('/admin/customers.php');
}

$orders_stmt = $pdo->prepare("SELECT id, order_code, total, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orders_stmt->execute([$id]);
$orders = $orders_stmt->fetchAll();

$total_spent = 0;
$completed = 0;
foreach ($orders as $o) {
    if ($o['status'] !== 'Cancelled') $total_spent += $o['total'];
    if ($o['status'] === 'Delivered') $completed++;
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<a href="<?= BASE_URL ?>/admin/customers.php" style="color:var(--gold-dark);font-weight:600;font-size:14px;"><i class="fa-solid fa-arrow-left"></i> Back to all customers</a>

<div class="dash-card mt-4">
  <div class="order-card-head">
    <div>
      <h3><?= e($customer['full_name']) ?></h3>
      <span class="form-note">Customer since <?= date('M j, Y', strtotime($customer['created_at'])) ?></span>
    </div>
    <span class="badge <?= $customer['status'] === 'active' ? 'badge-ready' : 'badge-cancelled' ?>"><?= e(ucfirst($customer['status'])) ?></span>
  </div>

  <p style="color:var(--text-muted);font-size:14px;line-height:1.9;margin-top:16px;">
    <strong>Email:</strong> <?= e($customer['email']) ?><br>
    <strong>Phone:</strong> <?= e($customer['phone']) ?: '—' ?><br>
    <strong>Address:</strong> <?= e($customer['address']) ?: '—' ?>
  </p>
</div>

<div class="stat-grid" style="margin-top:22px;">
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f6ee;color:var(--success);"><i class="fa-solid fa-receipt"></i></div>
    <div><h3><?= count($orders) ?></h3><span>Total Orders</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fdf2e2;color:var(--gold-dark);"><i class="fa-solid fa-sack-dollar"></i></div>
    <div><h3><?= money($total_spent) ?></h3><span>Total Spent</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e2e9fb;color:#31489a;"><i class="fa-solid fa-circle-check"></i></div>
    <div><h3><?= $completed ?></h3><span>Delivered Orders</span></div>
  </div>
</div>

<div class="dash-card mt-4">
  <h3 style="margin-bottom:16px;font-size:17px;">Order History</h3>
  <div class="table-wrap" style="box-shadow:none;">
    <table>
      <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td>#<?= e($o['order_code']) ?></td>
            <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
            <td><?= money($o['total']) ?></td>
            <td><span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
            <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline">View</a></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($orders)): ?>
          <tr><td colspan="5" class="text-center" style="color:var(--text-muted);padding:30px;">This customer hasn't placed any orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
