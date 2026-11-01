<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Dashboard';

// ---- Stat cards ----
$total_orders     = (int)$pdo->query("SELECT COUNT(*) c FROM orders")->fetch()['c'];
$pending_orders   = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status = 'Pending'")->fetch()['c'];
$completed_orders = (int)$pdo->query("SELECT COUNT(*) c FROM orders WHERE status = 'Delivered'")->fetch()['c'];
$total_customers  = (int)$pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'];
$total_foods      = (int)$pdo->query("SELECT COUNT(*) c FROM foods")->fetch()['c'];
$low_stock_items  = (int)$pdo->query("SELECT COUNT(*) c FROM foods WHERE is_available = 1 AND stock <= 5")->fetch()['c'];
$total_revenue    = (float)$pdo->query("SELECT COALESCE(SUM(total),0) r FROM orders WHERE status != 'Cancelled'")->fetch()['r'];
$today_revenue    = (float)$pdo->query("SELECT COALESCE(SUM(total),0) r FROM orders WHERE status != 'Cancelled' AND DATE(created_at) = CURDATE()")->fetch()['r'];

// ---- Sales last 7 days ----
$sales_stmt = $pdo->query("SELECT DATE(created_at) d, COALESCE(SUM(total),0) total
                            FROM orders WHERE status != 'Cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                            GROUP BY DATE(created_at) ORDER BY d ASC");
$sales_raw = $sales_stmt->fetchAll();
$sales_map = [];
foreach ($sales_raw as $row) { $sales_map[$row['d']] = (float)$row['total']; }
$chart_labels = [];
$chart_values = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $chart_labels[] = date('D', strtotime($d));
    $chart_values[] = $sales_map[$d] ?? 0;
}

// ---- Orders by status ----
$status_stmt = $pdo->query("SELECT status, COUNT(*) c FROM orders GROUP BY status");
$status_counts = ['Pending'=>0,'Confirmed'=>0,'Preparing'=>0,'Ready'=>0,'Out for Delivery'=>0,'Delivered'=>0,'Cancelled'=>0];
foreach ($status_stmt->fetchAll() as $row) { $status_counts[$row['status']] = (int)$row['c']; }

// ---- Revenue summary: this week vs last week ----
$this_week_revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) r FROM orders
    WHERE status != 'Cancelled' AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)")->fetch()['r'];
$last_week_revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) r FROM orders
    WHERE status != 'Cancelled' AND YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1) - 1")->fetch()['r'];
$this_month_revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) r FROM orders
    WHERE status != 'Cancelled' AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())")->fetch()['r'];
$last_month_revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) r FROM orders
    WHERE status != 'Cancelled' AND YEAR(created_at) = YEAR(CURDATE() - INTERVAL 1 MONTH) AND MONTH(created_at) = MONTH(CURDATE() - INTERVAL 1 MONTH)")->fetch()['r'];

// ---- Recent orders ----
$recent_orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll();

// ---- Top selling foods (for chart) ----
$top_foods = $pdo->query("SELECT food_name, SUM(quantity) qty, SUM(line_total) revenue
                           FROM order_items GROUP BY food_name ORDER BY qty DESC LIMIT 6")->fetchAll();
$top_food_labels = array_column($top_foods, 'food_name');
$top_food_values = array_map('intval', array_column($top_foods, 'qty'));

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="stat-icon" style="background:#fdf2e2;color:var(--gold-dark);"><i class="fa-solid fa-sack-dollar"></i></div>
    <div><h3><?= money($total_revenue) ?></h3><span>Total Revenue</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f6ee;color:var(--success);"><i class="fa-solid fa-receipt"></i></div>
    <div><h3><?= $total_orders ?></h3><span>Total Orders</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fff3cd;color:#856404;"><i class="fa-solid fa-hourglass-half"></i></div>
    <div><h3><?= $pending_orders ?></h3><span>Pending Orders</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f6ee;color:var(--success);"><i class="fa-solid fa-circle-check"></i></div>
    <div><h3><?= $completed_orders ?></h3><span>Completed Orders</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e2e9fb;color:#31489a;"><i class="fa-solid fa-users"></i></div>
    <div><h3><?= $total_customers ?></h3><span>Customers</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fde8ea;color:var(--danger);"><i class="fa-solid fa-drumstick-bite"></i></div>
    <div><h3><?= $total_foods ?></h3><span>Food Items</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#fde8ea;color:var(--danger);"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <div><h3><?= $low_stock_items ?></h3><span>Low Stock Items</span></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon" style="background:#e8f6ee;color:var(--success);"><i class="fa-solid fa-calendar-day"></i></div>
    <div><h3><?= money($today_revenue) ?></h3><span>Today's Revenue</span></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:22px;margin-bottom:22px;" class="chart-row">
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:17px;">Sales — Last 7 Days</h3>
    <canvas id="salesChart" height="110"></canvas>
  </div>
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:17px;">Orders by Status</h3>
    <canvas id="statusChart" height="220"></canvas>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-bottom:22px;" class="chart-row">
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:17px;">Top-Selling Items (by units sold)</h3>
    <?php if (empty($top_foods)): ?>
      <p style="color:var(--text-muted);font-size:14px;">No sales data yet.</p>
    <?php else: ?>
      <canvas id="topFoodsChart" height="180"></canvas>
    <?php endif; ?>
  </div>
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:17px;">Revenue Summary</h3>
    <canvas id="revenueSummaryChart" height="180"></canvas>
    <p class="form-note" style="text-align:center;margin-top:10px;">
      This week: <strong><?= money($this_week_revenue) ?></strong> · This month: <strong><?= money($this_month_revenue) ?></strong>
    </p>
  </div>
</div>

<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:22px;" class="bottom-row">
  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:17px;">Recent Orders</h3>
    <div class="table-wrap" style="box-shadow:none;">
      <table>
        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($recent_orders as $o): ?>
            <tr>
              <td>#<?= e($o['order_code']) ?></td>
              <td><?= e($o['full_name']) ?></td>
              <td><?= money($o['total']) ?></td>
              <td><span class="badge <?= status_badge_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
              <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline">View</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($recent_orders)): ?>
            <tr><td colspan="5" class="text-center" style="color:var(--text-muted);">No orders yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="dash-card">
    <h3 style="margin-bottom:16px;font-size:17px;">Top Selling Items</h3>
    <?php if (empty($top_foods)): ?>
      <p style="color:var(--text-muted);font-size:14px;">No sales data yet.</p>
    <?php else: ?>
      <?php foreach ($top_foods as $i => $tf): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--cream-2);">
          <div>
            <strong style="font-size:14px;"><?= $i + 1 ?>. <?= e($tf['food_name']) ?></strong>
            <div style="font-size:12px;color:var(--text-muted);"><?= (int)$tf['qty'] ?> sold</div>
          </div>
          <strong style="color:var(--gold-dark);"><?= money($tf['revenue']) ?></strong>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<script>
new Chart(document.getElementById('salesChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chart_labels) ?>,
    datasets: [{
      label: 'Revenue',
      data: <?= json_encode($chart_values) ?>,
      borderColor: '#d4af37',
      backgroundColor: 'rgba(212,175,55,0.15)',
      fill: true,
      tension: 0.35,
      pointBackgroundColor: '#d4af37',
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_keys($status_counts)) ?>,
    datasets: [{
      data: <?= json_encode(array_values($status_counts)) ?>,
      backgroundColor: ['#ffc107','#17a2b8','#fd7e14','#28a745','#6f42c1','#20c997','#dc3545'],
    }]
  },
  options: { plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } } }
});

<?php if (!empty($top_foods)): ?>
new Chart(document.getElementById('topFoodsChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($top_food_labels) ?>,
    datasets: [{ label: 'Units Sold', data: <?= json_encode($top_food_values) ?>, backgroundColor: '#a8842a', borderRadius: 6 }]
  },
  options: {
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
  }
});
<?php endif; ?>

new Chart(document.getElementById('revenueSummaryChart'), {
  type: 'bar',
  data: {
    labels: ['Last Week', 'This Week', 'Last Month', 'This Month'],
    datasets: [{
      data: [<?= $last_week_revenue ?>, <?= $this_week_revenue ?>, <?= $last_month_revenue ?>, <?= $this_month_revenue ?>],
      backgroundColor: ['#e9cd6a', '#d4af37', '#e9cd6a', '#d4af37'],
      borderRadius: 6,
    }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>

<style>
@media (max-width: 900px) { .chart-row, .bottom-row { grid-template-columns: 1fr !important; } }
</style>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
