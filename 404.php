<?php
require_once __DIR__ . '/config/config.php';
http_response_code(404);
$page_title = 'Page Not Found';
$page_description = 'The page you were looking for could not be found.';
$no_index = true;
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>
<section class="empty-state-page">
  <div class="container">
    <div class="empty-state">
      <i class="fa-solid fa-utensils empty-state-icon"></i>
      <h1>404</h1>
      <h2>This page isn't on the menu.</h2>
      <p>The page you're looking for may have been moved or no longer exists.</p>
      <a href="<?= BASE_URL ?>/index.php" class="btn btn-gold"><i class="fa-solid fa-house"></i> Back to Home</a>
      <a href="<?= BASE_URL ?>/menu.php" class="btn btn-outline"><i class="fa-solid fa-book-open"></i> View Menu</a>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
