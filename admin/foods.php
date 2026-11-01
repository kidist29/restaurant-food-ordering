<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Manage Foods';

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_food'])) {
    verify_csrf();
    $id = (int)$_POST['food_id'];
    $stmt = $pdo->prepare("DELETE FROM foods WHERE id = ?");
    $stmt->execute([$id]);
    set_flash('success', 'Food item deleted.');
    redirect('/admin/foods.php');
}

// Handle availability toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_availability'])) {
    verify_csrf();
    $id = (int)$_POST['food_id'];
    $stmt = $pdo->prepare("UPDATE foods SET is_available = 1 - is_available WHERE id = ?");
    $stmt->execute([$id]);
    redirect('/admin/foods.php');
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$search = trim($_GET['q'] ?? '');
$category_filter = (int)($_GET['category_id'] ?? 0);
$stock_filter = trim($_GET['stock'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($search !== '') {
    $where .= " AND f.name LIKE ?";
    $params[] = "%$search%";
}
if ($category_filter > 0) {
    $where .= " AND f.category_id = ?";
    $params[] = $category_filter;
}
if ($stock_filter === 'low') {
    $where .= " AND f.stock <= 5 AND f.is_available = 1";
} elseif ($stock_filter === 'out') {
    $where .= " AND (f.stock = 0 OR f.is_available = 0)";
}

$per_page = 15;
$page = max(1, (int)($_GET['page'] ?? 1));

$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM foods f JOIN categories c ON f.category_id = c.id $where");
$count_stmt->execute($params);
$total_items = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total_items / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$sql = "SELECT f.*, c.name AS category_name FROM foods f JOIN categories c ON f.category_id = c.id $where
        ORDER BY f.created_at DESC LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$foods = $stmt->fetchAll();

function foods_url(array $overrides = []) {
    $current = [
        'q' => $_GET['q'] ?? '',
        'category_id' => $_GET['category_id'] ?? '',
        'stock' => $_GET['stock'] ?? '',
        'page' => $_GET['page'] ?? 1,
    ];
    $final = array_merge($current, $overrides);
    $final = array_filter($final, fn($v) => $v !== '' && (int)$v !== 0 || $v === '0');
    if (isset($final['page']) && (int)$final['page'] <= 1) unset($final['page']);
    return BASE_URL . '/admin/foods.php' . (!empty($final) ? '?' . http_build_query($final) : '');
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<div class="d-flex" style="justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:14px;">
  <form method="GET" class="d-flex" style="gap:10px;flex-wrap:wrap;align-items:center;">
    <div class="toolbar-search" style="box-shadow:var(--shadow);">
      <i class="fa-solid fa-magnifying-glass"></i>
      <input type="text" name="q" value="<?= e($search) ?>" placeholder="Search foods...">
    </div>
    <select name="category_id" class="form-control" style="width:auto;" onchange="this.form.submit()">
      <option value="">All Categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int)$cat['id'] ?>" <?= $category_filter === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="stock" class="form-control" style="width:auto;" onchange="this.form.submit()">
      <option value="">All Stock Levels</option>
      <option value="low" <?= $stock_filter === 'low' ? 'selected' : '' ?>>Low Stock (≤5)</option>
      <option value="out" <?= $stock_filter === 'out' ? 'selected' : '' ?>>Out of Stock / Unavailable</option>
    </select>
    <?php if ($search !== '' || $category_filter > 0 || $stock_filter !== ''): ?>
      <a href="<?= BASE_URL ?>/admin/foods.php" class="menu-filter-clear">Clear <i class="fa-solid fa-xmark"></i></a>
    <?php endif; ?>
  </form>
  <a href="<?= BASE_URL ?>/admin/food-add.php" class="btn btn-gold"><i class="fa-solid fa-plus"></i> Add New Food</a>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Rating</th><th>Available</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($foods as $food): ?>
        <tr class="<?= (int)$food['stock'] <= 5 && $food['is_available'] ? 'row-low-stock' : '' ?>">
          <td><img src="<?= e($food['image']) ?>" class="img-thumb" alt=""></td>
          <td><strong><?= e($food['name']) ?></strong><?= $food['is_featured'] ? ' <span class="badge badge-ready">Featured</span>' : '' ?></td>
          <td><?= e($food['category_name']) ?></td>
          <td><?= money($food['price']) ?></td>
          <td>
            <?= (int)$food['stock'] ?>
            <?php if ((int)$food['stock'] <= 5 && $food['is_available']): ?>
              <i class="fa-solid fa-triangle-exclamation" style="color:var(--warning);" title="Low stock"></i>
            <?php endif; ?>
          </td>
          <td><i class="fa-solid fa-star" style="color:var(--gold);"></i> <?= number_format($food['avg_rating'], 1) ?> (<?= (int)$food['rating_count'] ?>)</td>
          <td>
            <form method="POST" style="display:inline;">
              <?= csrf_field() ?>
              <input type="hidden" name="food_id" value="<?= (int)$food['id'] ?>">
              <label class="toggle-switch">
                <input type="checkbox" onchange="this.form.submit()" name="toggle_availability" value="1" <?= $food['is_available'] ? 'checked' : '' ?>>
                <span class="toggle-slider"></span>
              </label>
            </form>
          </td>
          <td class="action-icons">
            <a href="<?= BASE_URL ?>/admin/food-edit.php?id=<?= (int)$food['id'] ?>" class="edit-icon" title="Edit food" aria-label="Edit food"><i class="fa-solid fa-pen"></i></a>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this food item permanently?');">
              <?= csrf_field() ?>
              <input type="hidden" name="food_id" value="<?= (int)$food['id'] ?>">
              <button type="submit" name="delete_food" class="delete-icon" title="Delete food" aria-label="Delete food"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($foods)): ?>
        <tr><td colspan="8" class="text-center" style="color:var(--text-muted);padding:30px;">No food items found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php if ($total_pages > 1): ?>
  <nav class="pagination" aria-label="Foods pagination">
    <a href="<?= foods_url(['page' => max(1, $page - 1)]) ?>" class="pagination-btn <?= $page <= 1 ? 'disabled' : '' ?>" aria-label="Previous page"><i class="fa-solid fa-chevron-left"></i></a>
    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
      <?php if ($p === 1 || $p === $total_pages || abs($p - $page) <= 1): ?>
        <a href="<?= foods_url(['page' => $p]) ?>" class="pagination-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
      <?php elseif (abs($p - $page) === 2): ?>
        <span class="pagination-ellipsis">&hellip;</span>
      <?php endif; ?>
    <?php endfor; ?>
    <a href="<?= foods_url(['page' => min($total_pages, $page + 1)]) ?>" class="pagination-btn <?= $page >= $total_pages ? 'disabled' : '' ?>" aria-label="Next page"><i class="fa-solid fa-chevron-right"></i></a>
  </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
