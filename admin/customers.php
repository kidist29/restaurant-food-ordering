<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Manage Customers';

// Toggle block/unblock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    verify_csrf();
    $id = (int)$_POST['user_id'];
    $upd = $pdo->prepare("UPDATE users SET status = IF(status='active','blocked','active') WHERE id = ?");
    $upd->execute([$id]);
    set_flash('success', 'Customer status updated.');
    redirect('/admin/customers.php');
}

$search = trim($_GET['q'] ?? '');
$sql = "SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at,
        (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS order_count,
        (SELECT COALESCE(SUM(total),0) FROM orders WHERE user_id = u.id AND status != 'Cancelled') AS total_spent
        FROM users u WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= " ORDER BY u.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

require_once __DIR__ . '/includes/admin-header.php';
?>

<form method="GET" class="toolbar-search mb-4" style="box-shadow:var(--shadow);">
  <i class="fa-solid fa-magnifying-glass"></i>
  <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search customers by name or email...">
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><strong><?= e($c['full_name']) ?></strong></td>
          <td><?= e($c['email']) ?></td>
          <td><?= e($c['phone']) ?></td>
          <td><?= (int)$c['order_count'] ?></td>
          <td><?= money($c['total_spent']) ?></td>
          <td><span class="badge <?= $c['status'] === 'active' ? 'badge-ready' : 'badge-cancelled' ?>"><?= e(ucfirst($c['status'])) ?></span></td>
          <td><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
          <td>
            <div class="action-icons" style="display:inline-flex;">
              <a href="<?= BASE_URL ?>/admin/customer-details.php?id=<?= (int)$c['id'] ?>" class="edit-icon" title="View details" aria-label="View customer details"><i class="fa-solid fa-eye"></i></a>
            </div>
            <form method="POST" style="display:inline;" onsubmit="return confirm('<?= $c['status'] === 'active' ? 'Block' : 'Unblock' ?> this customer?');">
              <?= csrf_field() ?>
              <input type="hidden" name="user_id" value="<?= (int)$c['id'] ?>">
              <button type="submit" name="toggle_status" class="btn btn-sm <?= $c['status'] === 'active' ? 'btn-danger' : 'btn-outline' ?>">
                <?= $c['status'] === 'active' ? 'Block' : 'Unblock' ?>
              </button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($customers)): ?>
        <tr><td colspan="8" class="text-center" style="color:var(--text-muted);padding:30px;">No customers found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
