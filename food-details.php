<?php
require_once __DIR__ . '/config/config.php';

$slug = trim($_GET['slug'] ?? '');
$stmt = $pdo->prepare("SELECT f.*, c.name AS category_name, c.slug AS category_slug
                        FROM foods f JOIN categories c ON f.category_id = c.id WHERE f.slug = ?");
$stmt->execute([$slug]);
$food = $stmt->fetch();

if (!$food) {
    http_response_code(404);
    set_flash('error', 'That food item could not be found.');
    redirect('/menu.php');
}

$page_title = $food['name'];
$page_description = mb_substr(strip_tags($food['description']), 0, 155);
$page_image = $food['image'];
$in_stock = (bool)$food['is_available'] && (int)$food['stock'] > 0;

// Reviews
$rstmt = $pdo->prepare("SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.user_id = u.id
                         WHERE r.food_id = ? AND r.status = 'visible' ORDER BY r.created_at DESC LIMIT 20");
$rstmt->execute([$food['id']]);
$reviews = $rstmt->fetchAll();

// Related foods (same category, joined so the shared food-card partial gets its category label)
$related_stmt = $pdo->prepare(
    "SELECT f.*, c.name AS category_name, c.slug AS category_slug
     FROM foods f JOIN categories c ON f.category_id = c.id
     WHERE f.category_id = ? AND f.id != ? AND f.is_available = 1
     LIMIT 4"
);
$related_stmt->execute([$food['category_id'], $food['id']]);
$related = $related_stmt->fetchAll();

$is_fav = false;
$already_reviewed = false;
if (is_logged_in()) {
    $f = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND food_id = ?");
    $f->execute([$_SESSION['user_id'], $food['id']]);
    $is_fav = (bool)$f->fetch();

    $rev = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND food_id = ?");
    $rev->execute([$_SESSION['user_id'], $food['id']]);
    $already_reviewed = (bool)$rev->fetch();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    verify_csrf();
    require_login();
    $rating  = max(1, min(5, (int)($_POST['rating'] ?? 0)));
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $comment === '') {
        set_flash('error', 'Please provide a rating and a comment.');
    } elseif ($already_reviewed) {
        set_flash('error', 'You already reviewed this item.');
    } else {
        try {
            $ins = $pdo->prepare("INSERT INTO reviews (food_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
            $ins->execute([$food['id'], $_SESSION['user_id'], $rating, $comment]);

            // Recalculate average rating
            $agg = $pdo->prepare("SELECT AVG(rating) avg_r, COUNT(*) cnt FROM reviews WHERE food_id = ? AND status='visible'");
            $agg->execute([$food['id']]);
            $stats = $agg->fetch();
            $upd = $pdo->prepare("UPDATE foods SET avg_rating = ?, rating_count = ? WHERE id = ?");
            $upd->execute([round($stats['avg_r'], 2), $stats['cnt'], $food['id']]);

            set_flash('success', 'Thanks for your review!');
        } catch (PDOException $e) {
            // The unique_review constraint is the real guard against a
            // double-submit race slipping past the $already_reviewed check above.
            error_log('Review insert race: ' . $e->getMessage());
            set_flash('error', 'You already reviewed this item.');
        }
    }
    redirect('/food-details.php?slug=' . urlencode($slug) . '#reviews');
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="section" style="padding-top:40px;">
  <div class="container">
    <div class="breadcrumb" style="color:var(--text-muted);margin-bottom:26px;">
      <a href="<?= BASE_URL ?>/index.php" style="color:var(--gold-dark);">Home</a> /
      <a href="<?= BASE_URL ?>/menu.php" style="color:var(--gold-dark);">Menu</a> / <?= e($food['name']) ?>
    </div>

    <div class="details-grid">
      <div class="details-img">
        <img src="<?= e($food['image']) ?>" alt="<?= e($food['name']) ?>">
      </div>
      <div class="details-info">
        <span class="details-cat"><?= e($food['category_name']) ?></span>
        <h1><?= e($food['name']) ?></h1>
        <div class="details-rating">
          <?= render_stars($food['avg_rating']) ?>
          <span><?= number_format($food['avg_rating'], 1) ?> (<?= (int)$food['rating_count'] ?> reviews)</span>
        </div>
        <p class="details-desc"><?= e($food['description']) ?></p>
        <div class="details-price"><?= money($food['price']) ?></div>

        <?php if ($in_stock): ?>
          <div class="qty-selector">
            <div class="qty-control">
              <button type="button" onclick="stepQty(-1)" aria-label="Decrease quantity">−</button>
              <span id="detailsQty">1</span>
              <button type="button" onclick="stepQty(1)" aria-label="Increase quantity">+</button>
            </div>
            <button class="btn btn-gold" onclick="addToCart(<?= (int)$food['id'] ?>, parseInt(document.getElementById('detailsQty').textContent), this)">
              <i class="fa-solid fa-cart-plus"></i> Add to Cart
            </button>
            <button class="fav-btn <?= $is_fav ? 'active' : '' ?>" style="position:static;box-shadow:var(--shadow);" onclick="toggleFavorite(<?= (int)$food['id'] ?>, this)" title="<?= $is_fav ? 'Remove from favorites' : 'Add to favorites' ?>" aria-label="<?= $is_fav ? 'Remove from favorites' : 'Add to favorites' ?>" aria-pressed="<?= $is_fav ? 'true' : 'false' ?>">
              <i class="fa-<?= $is_fav ? 'solid' : 'regular' ?> fa-heart"></i>
            </button>
          </div>
        <?php else: ?>
          <p class="form-error" style="margin-bottom:20px;"><i class="fa-solid fa-circle-exclamation"></i> This item is currently sold out.</p>
        <?php endif; ?>

        <div class="feature-list">
          <div class="feature-item">
            <i class="fa-solid fa-truck-fast"></i>
            <div><h4>Fast Delivery</h4><p>Delivered fresh in 25–35 minutes.</p></div>
          </div>
          <div class="feature-item">
            <i class="fa-solid fa-box-open"></i>
            <?php if ($in_stock && (int)$food['stock'] <= 5): ?>
              <div><h4>Only <?= (int)$food['stock'] ?> left</h4><p>Order soon — limited quantity remaining today.</p></div>
            <?php elseif ($in_stock): ?>
              <div><h4><?= (int)$food['stock'] ?> in stock</h4><p>Ready to prepare and dispatch today.</p></div>
            <?php else: ?>
              <div><h4>Currently unavailable</h4><p>Check back soon or explore similar dishes below.</p></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="review-block" id="reviews">
      <h2 style="margin-bottom:20px;">Customer Reviews (<?= count($reviews) ?>)</h2>

      <?php if (empty($reviews)): ?>
        <p style="color:var(--text-muted);">No reviews yet. Be the first to review this dish!</p>
      <?php else: ?>
        <?php foreach ($reviews as $r): ?>
          <div class="review-item">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($r['full_name']) ?>&background=d4af37&color=14120f" alt="<?= e($r['full_name']) ?>" data-fallback="avatar" loading="lazy">
            <div>
              <strong><?= e($r['full_name']) ?></strong>
              <div class="stars"><?= render_stars($r['rating']) ?></div>
              <p><?= e($r['comment']) ?></p>
              <span class="review-date"><?= date('M j, Y', strtotime($r['created_at'])) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (is_logged_in() && !$already_reviewed): ?>
        <form method="POST" class="review-form">
          <?= csrf_field() ?>
          <label>Your Rating</label>
          <div class="star-input" id="starInput">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <i class="fa-solid fa-star" data-val="<?= $i ?>"></i>
            <?php endfor; ?>
          </div>
          <input type="hidden" name="rating" id="ratingValue" value="5">
          <div class="form-group">
            <textarea name="comment" class="form-control" placeholder="Share your experience with this dish..." required></textarea>
          </div>
          <button type="submit" name="submit_review" class="btn btn-gold">Submit Review</button>
        </form>
      <?php elseif (!is_logged_in()): ?>
        <p style="margin-top:20px;color:var(--text-muted);"><a href="<?= BASE_URL ?>/login.php" style="color:var(--gold-dark);font-weight:600;">Log in</a> to leave a review.</p>
      <?php endif; ?>
    </div>

    <?php if (!empty($related)): ?>
      <div class="section-title" style="margin-top:70px;">
        <h2 style="font-size:28px;">You May Also Like</h2>
      </div>
      <div class="food-grid">
        <?php foreach ($related as $food): ?>
          <?php include __DIR__ . '/includes/food-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
function stepQty(delta) {
  const el = document.getElementById('detailsQty');
  let val = parseInt(el.textContent, 10) + delta;
  if (val < 1) val = 1;
  el.textContent = val;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
