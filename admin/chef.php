<?php
require_once __DIR__ . '/../config/config.php';
require_chef_login();
$admin = current_admin($pdo);
$page_title = 'Kitchen Orders';

// Chef action: Confirmed -> Preparing, Preparing -> Ready
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kitchen_update'])) {
    verify_csrf();
    $id = (int)($_POST['order_id'] ?? 0);
    $to = $_POST['status'] ?? '';
    if (!in_array($to, ['Preparing', 'Ready'], true)) {
        set_flash('error', 'Invalid status.');
    } else {
        [$ok, $msg] = transition_order_status($pdo, $id, $to, $admin['role'] === 'chef' ? 'chef' : $admin['role'], $admin['id'], null, 'Kitchen: ' . $admin['username']);
        set_flash($ok ? 'success' : 'error', $msg);
    }
    redirect('/admin/chef.php');
}

$stmt = $pdo->query("SELECT * FROM orders WHERE status IN ('Confirmed','Preparing') ORDER BY created_at ASC");
$orders = $stmt->fetchAll();
$items_stmt = $pdo->prepare("SELECT food_name, quantity FROM order_items WHERE order_id = ?");

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (empty($orders)): ?>
  <div class="dash-card"><p style="color:var(--text-muted);text-align:center;padding:20px;">No confirmed orders waiting for the kitchen.</p></div>
<?php endif; ?>

<?php foreach ($orders as $o):
  $items_stmt->execute([$o['id']]);
  $items = $items_stmt->fetchAll();
  $next = $o['status'] === 'Confirmed' ? 'Preparing' : 'Ready';
?>
  <div class="dash-card mb-4">
    <div class="order-card-head">
      <div>
        <h3>Order #<?= e($o['order_code']) ?></h3>
        <span class="form-note">Placed <?= date('M j, g:i A', strtotime($o['created_at'])) ?></span>
      </div>
      <span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span>
    </div>
    <ul style="margin:14px 0;padding-left:20px;line-height:1.9;">
      <?php foreach ($items as $it): ?>
        <li><strong><?= (int)$it['quantity'] ?> &times;</strong> <?= e($it['food_name']) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($o['delivery_note']): ?><p class="form-note"><strong>Note:</strong> <?= e($o['delivery_note']) ?></p><?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
      <input type="hidden" name="status" value="<?= e($next) ?>">
      <button type="submit" name="kitchen_update" class="btn btn-gold btn-sm">Mark as <?= e($next) ?></button>
    </form>
  </div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
