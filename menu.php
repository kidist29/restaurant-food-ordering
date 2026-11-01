<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Our Menu';
$page_description = 'Browse Golden Fork\'s full menu — pizza, burgers, pasta, seafood, breakfast and more. Filter by price, availability and rating, and order online.';

$categories = $pdo->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name")->fetchAll();

// ---- Read filters from the query string ----
$search        = trim($_GET['q'] ?? '');
$active_cat    = trim($_GET['category'] ?? 'all');
$price_range   = trim($_GET['price'] ?? 'all');
$in_stock_only = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
$featured_only = isset($_GET['featured']) && $_GET['featured'] === '1';
$sort          = trim($_GET['sort'] ?? 'featured');

$price_ranges = [
    '0-10'   => [0, 10],
    '10-20'  => [10, 20],
    '20-30'  => [20, 30],
    '30-999' => [30, 999999],
];

$per_page = 12;
$page = max(1, (int)($_GET['page'] ?? 1));

// ---- Build the shared WHERE clause once, reused for both COUNT and SELECT ----
$where = "WHERE 1=1";
$params = [];

if ($search !== '') {
    $where .= " AND (f.name LIKE ? OR f.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($active_cat !== 'all' && $active_cat !== '') {
    $where .= " AND c.slug = ?";
    $params[] = $active_cat;
}
if ($price_range !== 'all' && isset($price_ranges[$price_range])) {
    [$min, $max] = $price_ranges[$price_range];
    $where .= " AND f.price BETWEEN ? AND ?";
    $params[] = $min;
    $params[] = $max;
}
if ($in_stock_only) {
    $where .= " AND f.is_available = 1 AND f.stock > 0";
}
if ($featured_only) {
    $where .= " AND f.is_featured = 1";
}

$sort_options = [
    'featured'   => 'f.is_available DESC, f.is_featured DESC, f.name ASC',
    'price_asc'  => 'f.price ASC',
    'price_desc' => 'f.price DESC',
    'rating'     => 'f.avg_rating DESC, f.rating_count DESC',
    'newest'     => 'f.created_at DESC',
];
$order_by = $sort_options[$sort] ?? $sort_options['featured'];

// Total count for pagination (same filters, no LIMIT)
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM foods f JOIN categories c ON f.category_id = c.id $where");
$count_stmt->execute($params);
$total_items = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total_items / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

// $per_page and $offset are internally computed integers (never raw user
// input), so it's safe to interpolate them directly — LIMIT/OFFSET can't
// be bound as positional params under PDO::ATTR_EMULATE_PREPARES = false.
$sql = "SELECT f.*, c.name AS category_name, c.slug AS category_slug
        FROM foods f JOIN categories c ON f.category_id = c.id
        $where
        ORDER BY $order_by
        LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$foods = $stmt->fetchAll();

$favorite_ids = [];
if (is_logged_in()) {
    $f = $pdo->prepare("SELECT food_id FROM favorites WHERE user_id = ?");
    $f->execute([$_SESSION['user_id']]);
    $favorite_ids = array_column($f->fetchAll(), 'food_id');
}

/** Build a menu URL, keeping current filters and overriding only what's passed in. */
function menu_url(array $overrides = []) {
    $current = [
        'q'        => $_GET['q'] ?? '',
        'category' => $_GET['category'] ?? 'all',
        'price'    => $_GET['price'] ?? 'all',
        'in_stock' => $_GET['in_stock'] ?? '',
        'featured' => $_GET['featured'] ?? '',
        'sort'     => $_GET['sort'] ?? 'featured',
        'page'     => $_GET['page'] ?? 1,
    ];
    $merged = array_merge($current, $overrides);

    $final = [];
    foreach ($merged as $k => $v) {
        if ($v === '') continue;
        if ($k === 'category' && $v === 'all') continue;
        if ($k === 'sort' && $v === 'featured') continue;
        if ($k === 'page' && (int)$v <= 1) continue;
        $final[$k] = $v;
    }
    return BASE_URL . '/menu.php' . (!empty($final) ? '?' . http_build_query($final) : '');
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Our Full Menu</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / Menu</div>
  </div>
</div>

<section class="section">
  <div class="container">
    <div class="menu-toolbar">
      <div class="filter-chips">
        <a href="<?= menu_url(['category' => 'all', 'page' => 1]) ?>" class="filter-chip <?= $active_cat === 'all' ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $cat): ?>
          <a href="<?= menu_url(['category' => $cat['slug'], 'page' => 1]) ?>" class="filter-chip <?= $active_cat === $cat['slug'] ? 'active' : '' ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <form class="toolbar-search" method="GET" action="<?= BASE_URL ?>/menu.php">
        <?php foreach (['category', 'price', 'in_stock', 'featured', 'sort'] as $keep): ?>
          <?php if (!empty($_GET[$keep])): ?><input type="hidden" name="<?= $keep ?>" value="<?= e($_GET[$keep]) ?>"><?php endif; ?>
        <?php endforeach; ?>
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="liveSearch" name="q" value="<?= e($search) ?>" placeholder="Search dishes...">
      </form>
    </div>

    <form method="GET" action="<?= BASE_URL ?>/menu.php" class="menu-filters">
      <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
      <?php if ($active_cat !== 'all'): ?><input type="hidden" name="category" value="<?= e($active_cat) ?>"><?php endif; ?>

      <div class="menu-filter-group">
        <label for="priceFilter">Price</label>
        <select id="priceFilter" name="price" onchange="this.form.submit()">
          <option value="all" <?= $price_range === 'all' ? 'selected' : '' ?>>Any Price</option>
          <option value="0-10" <?= $price_range === '0-10' ? 'selected' : '' ?>>Under <?= CURRENCY ?>10</option>
          <option value="10-20" <?= $price_range === '10-20' ? 'selected' : '' ?>><?= CURRENCY ?>10 – <?= CURRENCY ?>20</option>
          <option value="20-30" <?= $price_range === '20-30' ? 'selected' : '' ?>><?= CURRENCY ?>20 – <?= CURRENCY ?>30</option>
          <option value="30-999" <?= $price_range === '30-999' ? 'selected' : '' ?>><?= CURRENCY ?>30+</option>
        </select>
      </div>

      <div class="menu-filter-group">
        <label for="sortFilter">Sort By</label>
        <select id="sortFilter" name="sort" onchange="this.form.submit()">
          <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Recommended</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
          <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
        </select>
      </div>

      <label class="menu-filter-check">
        <input type="checkbox" name="in_stock" value="1" onchange="this.form.submit()" <?= $in_stock_only ? 'checked' : '' ?>>
        In Stock Only
      </label>
      <label class="menu-filter-check">
        <input type="checkbox" name="featured" value="1" onchange="this.form.submit()" <?= $featured_only ? 'checked' : '' ?>>
        Popular Only
      </label>

      <?php if ($price_range !== 'all' || $in_stock_only || $featured_only || $sort !== 'featured'): ?>
        <a href="<?= menu_url(['price' => '', 'in_stock' => '', 'featured' => '', 'sort' => 'featured', 'page' => 1]) ?>" class="menu-filter-clear">Clear filters <i class="fa-solid fa-xmark"></i></a>
      <?php endif; ?>

      <span class="menu-result-count"><?= $total_items ?> dish<?= $total_items === 1 ? '' : 'es' ?> found</span>
    </form>

    <?php if (empty($foods)): ?>
      <div class="empty-state">
        <i class="fa-solid fa-magnifying-glass"></i>
        <h3>No dishes found</h3>
        <p>Try a different search term, price range, or browse another category.</p>
        <a href="<?= BASE_URL ?>/menu.php" class="btn btn-gold">View Full Menu</a>
      </div>
    <?php else: ?>
      <div class="food-grid">
        <?php foreach ($foods as $food): ?>
          <?php include __DIR__ . '/includes/food-card.php'; ?>
        <?php endforeach; ?>
      </div>

      <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="Menu pagination">
          <a href="<?= menu_url(['page' => max(1, $page - 1)]) ?>" class="pagination-btn <?= $page <= 1 ? 'disabled' : '' ?>" aria-label="Previous page" <?= $page <= 1 ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
            <i class="fa-solid fa-chevron-left"></i>
          </a>
          <?php for ($p = 1; $p <= $total_pages; $p++): ?>
            <?php if ($p === 1 || $p === $total_pages || abs($p - $page) <= 1): ?>
              <a href="<?= menu_url(['page' => $p]) ?>" class="pagination-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php elseif (abs($p - $page) === 2): ?>
              <span class="pagination-ellipsis">&hellip;</span>
            <?php endif; ?>
          <?php endfor; ?>
          <a href="<?= menu_url(['page' => min($total_pages, $page + 1)]) ?>" class="pagination-btn <?= $page >= $total_pages ? 'disabled' : '' ?>" aria-label="Next page" <?= $page >= $total_pages ? 'tabindex="-1" aria-disabled="true"' : '' ?>>
            <i class="fa-solid fa-chevron-right"></i>
          </a>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
