<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Reports';

// Daily sales — last 14 days
$daily = $pdo->query("SELECT DATE(created_at) d, COUNT(*) cnt, COALESCE(SUM(total),0) total
                       FROM orders WHERE status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                       GROUP BY d ORDER BY d DESC")->fetchAll();

// Weekly sales — last 8 weeks
$weekly = $pdo->query("SELECT YEARWEEK(created_at, 1) yw, MIN(DATE(created_at)) week_start, COUNT(*) cnt, COALESCE(SUM(total),0) total
                        FROM orders WHERE status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
                        GROUP BY yw ORDER BY yw DESC")->fetchAll();

// Monthly sales — last 6 months (existing chart)
$monthly = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') ym, SUM(total) total, COUNT(*) cnt
                         FROM orders WHERE status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                         GROUP BY ym ORDER BY ym ASC")->fetchAll();

// Top products — top 10 by quantity sold
$top_products = $pdo->query("SELECT food_name, SUM(quantity) qty, SUM(line_total) revenue, COUNT(DISTINCT order_id) order_count
                              FROM order_items GROUP BY food_name ORDER BY qty DESC LIMIT 10")->fetchAll();

// Orders by status (with percentage)
$total_all_orders = (int)$pdo->query("SELECT COUNT(*) c FROM orders")->fetch()['c'];
$order_status_report = $pdo->query("SELECT status, COUNT(*) cnt FROM orders GROUP BY status ORDER BY cnt DESC")->fetchAll();

// Revenue by category
$by_category = $pdo->query("SELECT c.name, SUM(oi.line_total) revenue, SUM(oi.quantity) qty
                             FROM order_items oi
                             JOIN foods f ON oi.food_id = f.id
                             JOIN categories c ON f.category_id = c.id
                             JOIN orders o ON oi.order_id = o.id
                             WHERE o.status != 'Cancelled'
                             GROUP BY c.name ORDER BY revenue DESC")->fetchAll();

// Payment method breakdown
$by_payment = $pdo->query("SELECT payment_method, COUNT(*) cnt, SUM(total) total FROM orders WHERE status != 'Cancelled' GROUP BY payment_method")->fetchAll();

$month_labels = array_map(fn($r) => date('M Y', strtotime($r['ym'] . '-01')), $monthly);
$month_values = array_map(fn($r) => (float)$r['total'], $monthly);

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="dash-card mb-4">
  <h3 style="margin-bottom:16px;">Revenue — Last 6 Months</h3>
  <canvas id="monthlyChart" height="90"></canvas>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;" class="report-row mb-4">
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:16px;">Daily Sales — Last 14 Days</h3>
    <div class="table-wrap" style="box-shadow:none;max-height:360px;overflow-y:auto;">
      <table>
        <thead><tr><th>Date</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($daily as $d): ?>
            <tr><td><?= date('M j, Y (D)', strtotime($d['d'])) ?></td><td><?= (int)$d['cnt'] ?></td><td><?= money($d['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($daily)): ?><tr><td colspan="3" class="text-center" style="color:var(--text-muted);">No data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:16px;">Weekly Sales — Last 8 Weeks</h3>
    <div class="table-wrap" style="box-shadow:none;max-height:360px;overflow-y:auto;">
      <table>
        <thead><tr><th>Week Of</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($weekly as $w): ?>
            <tr><td><?= date('M j, Y', strtotime($w['week_start'])) ?></td><td><?= (int)$w['cnt'] ?></td><td><?= money($w['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($weekly)): ?><tr><td colspan="3" class="text-center" style="color:var(--text-muted);">No data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1.3fr 1fr;gap:22px;" class="report-row mb-4">
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:16px;">Top Products</h3>
    <div class="table-wrap" style="box-shadow:none;">
      <table>
        <thead><tr><th>#</th><th>Product</th><th>Units Sold</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($top_products as $i => $tp): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= e($tp['food_name']) ?></strong></td>
              <td><?= (int)$tp['qty'] ?></td>
              <td><?= (int)$tp['order_count'] ?></td>
              <td><?= money($tp['revenue']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($top_products)): ?><tr><td colspan="5" class="text-center" style="color:var(--text-muted);">No sales data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:16px;">Orders by Status</h3>
    <div class="table-wrap" style="box-shadow:none;">
      <table>
        <thead><tr><th>Status</th><th>Orders</th><th>%</th></tr></thead>
        <tbody>
          <?php foreach ($order_status_report as $sr): ?>
            <tr>
              <td><span class="badge <?= status_badge_class($sr['status']) ?>"><?= e($sr['status']) ?></span></td>
              <td><?= (int)$sr['cnt'] ?></td>
              <td><?= $total_all_orders > 0 ? round(($sr['cnt'] / $total_all_orders) * 100) : 0 ?>%</td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($order_status_report)): ?><tr><td colspan="3" class="text-center" style="color:var(--text-muted);">No data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;" class="report-row">
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:16px;">Revenue by Category</h3>
    <div class="table-wrap" style="box-shadow:none;">
      <table>
        <thead><tr><th>Category</th><th>Items Sold</th><th>Revenue</th></tr></thead>
        <tbody>
          <?php foreach ($by_category as $cat): ?>
            <tr><td><?= e($cat['name']) ?></td><td><?= (int)$cat['qty'] ?></td><td><?= money($cat['revenue']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($by_category)): ?><tr><td colspan="3" class="text-center" style="color:var(--text-muted);">No data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:16px;">Payment Methods</h3>
    <div class="table-wrap" style="box-shadow:none;">
      <table>
        <thead><tr><th>Method</th><th>Orders</th><th>Total</th></tr></thead>
        <tbody>
          <?php foreach ($by_payment as $p): ?>
            <tr><td><?= $p['payment_method'] === 'cod' ? 'Cash on Delivery' : 'Card Gateway' ?></td><td><?= (int)$p['cnt'] ?></td><td><?= money($p['total']) ?></td></tr>
          <?php endforeach; ?>
          <?php if (empty($by_payment)): ?><tr><td colspan="3" class="text-center" style="color:var(--text-muted);">No data yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($month_labels) ?>,
    datasets: [{ label: 'Revenue', data: <?= json_encode($month_values) ?>, backgroundColor: '#d4af37', borderRadius: 6 }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
<style>@media (max-width: 900px){ .report-row { grid-template-columns: 1fr !important; } }</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
