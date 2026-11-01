<?php
require_once __DIR__ . '/../config/config.php';
$page_title = 'My Favorites';
$page_description = 'Your saved favorite dishes at Golden Fork.';
$no_index = true;
require_login();

$user = current_user($pdo);

$stmt = $pdo->prepare("SELECT f.*, c.name AS category_name, c.slug AS category_slug
                        FROM favorites fav
                        JOIN foods f ON fav.food_id = f.id
                        JOIN categories c ON f.category_id = c.id
                        WHERE fav.user_id = ? ORDER BY fav.created_at DESC");
$stmt->execute([$user['id']]);
$favorites = $stmt->fetchAll();
$favorite_ids = array_column($favorites, 'id');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>My Favorites</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / Favorites</div>
  </div>
</div>

<section class="section">
  <div class="container dash-layout">
    <?php require __DIR__ . '/../includes/customer-sidebar.php'; ?>

    <div>
      <?php if (empty($favorites)): ?>
        <div class="empty-state">
          <i class="fa-solid fa-heart"></i>
          <h3>No favorites yet</h3>
          <p>Tap the heart icon on any dish to save it here.</p>
          <a href="<?= BASE_URL ?>/menu.php" class="btn btn-gold">Browse Menu</a>
        </div>
      <?php else: ?>
        <div class="food-grid">
          <?php foreach ($favorites as $food): ?>
            <?php include __DIR__ . '/../includes/food-card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
