<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Home';
$page_description = 'Golden Fork is a premium restaurant offering fresh, chef-crafted dishes — from wood-fired pizza to Ethiopian classics — delivered fast to your door.';

$categories = $pdo->query("SELECT * FROM categories WHERE status = 'active' ORDER BY name")->fetchAll();

// Featured foods, joined with category so the card can show its category label
// (same JOIN pattern already used in menu.php).
$featured = $pdo->query(
    "SELECT f.*, c.name AS category_name, c.slug AS category_slug
     FROM foods f JOIN categories c ON f.category_id = c.id
     WHERE f.is_featured = 1 AND f.is_available = 1
     ORDER BY f.created_at DESC LIMIT 8"
)->fetchAll();

$favorite_ids = [];
if (is_logged_in()) {
    $f = $pdo->prepare("SELECT food_id FROM favorites WHERE user_id = ?");
    $f->execute([$_SESSION['user_id']]);
    $favorite_ids = array_column($f->fetchAll(), 'food_id');
}

// Real customer reviews for the homepage: highest-rated, most recent, visible only.
$reviews = $pdo->query(
    "SELECT r.rating, r.comment, r.created_at, u.full_name, f.name AS food_name
     FROM reviews r
     JOIN users u ON r.user_id = u.id
     JOIN foods f ON r.food_id = f.id
     WHERE r.status = 'visible' AND r.comment IS NOT NULL AND r.comment != ''
     ORDER BY r.rating DESC, r.created_at DESC LIMIT 3"
)->fetchAll();

// Curated fallback reviews shown only when no real reviews exist yet
// (e.g. on a freshly-imported database) so the homepage never looks empty.
if (empty($reviews)) {
    $reviews = [
        ['rating' => 5, 'comment' => 'The Doro Wat tasted just like my grandmother\'s cooking. Delivery was fast and the food arrived still hot!', 'full_name' => 'Selam T.', 'food_name' => null, 'created_at' => null],
        ['rating' => 5, 'comment' => 'Best burger I\'ve had delivered — the ordering site is smooth and checkout took less than a minute.', 'full_name' => 'Daniel K.', 'food_name' => null, 'created_at' => null],
        ['rating' => 4.5, 'comment' => 'Elegant website, real food photos, and the order tracker actually works. Highly recommend Golden Fork.', 'full_name' => 'Marta A.', 'food_name' => null, 'created_at' => null],
    ];
}

/**
 * Static category → image map for the homepage's circular category
 * showcase. Categories are still pulled live from the database above;
 * this only supplies a representative photo per known slug so the
 * section doesn't depend on a new `image` column on `categories`.
 * Any category without a mapped photo falls back to a themed food
 * icon placeholder (handled automatically by the onerror fallback in
 * main.js), so adding a new category in admin never breaks the layout.
 */
$category_images = [
    'pizza'     => 'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=300&h=300&q=80&auto=format&fit=crop',
    'burgers'   => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=300&h=300&q=80&auto=format&fit=crop',
    'pasta'     => 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?w=300&h=300&q=80&auto=format&fit=crop',
    'chicken'   => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=300&h=300&q=80&auto=format&fit=crop',
    'steak'     => 'https://images.unsplash.com/photo-1544025162-d76694265947?w=300&h=300&q=80&auto=format&fit=crop',
    'seafood'   => 'https://images.unsplash.com/photo-1615141982883-c7ad0e69fd62?w=300&h=300&q=80&auto=format&fit=crop',
    'ethiopian' => 'https://images.unsplash.com/photo-1604329760661-e71dc83f8f26?w=300&h=300&q=80&auto=format&fit=crop',
    'salads'    => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=300&h=300&q=80&auto=format&fit=crop',
    'drinks'    => 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=300&h=300&q=80&auto=format&fit=crop',
    'desserts'  => 'https://images.unsplash.com/photo-1551024506-0bccd828d307?w=300&h=300&q=80&auto=format&fit=crop',
    'breakfast' => 'https://images.unsplash.com/photo-1533089860892-a7c6f10a081a?w=300&h=300&q=80&auto=format&fit=crop',
    'special-meals' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=300&h=300&q=80&auto=format&fit=crop',
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="hero">
  <div class="container hero-inner">
    <div class="hero-content">
      <span class="eyebrow">Welcome to Golden Fork</span>
      <h1>Exceptional Food, <span>Delivered</span> With Love</h1>
      <p>From wood-fired pizzas to traditional Ethiopian classics — every dish is prepared fresh with premium ingredients and delivered right to your door.</p>
      <div class="hero-actions">
        <a href="#featured" class="btn btn-gold"><i class="fa-solid fa-utensils"></i> Order Now</a>
        <a href="<?= BASE_URL ?>/menu.php" class="btn btn-outline" style="border-color:#fff;color:#fff;"><i class="fa-solid fa-book-open"></i> View Menu</a>
      </div>
      <div class="hero-stats">
        <div><strong>20+</strong><span>Signature Dishes</span></div>
        <div><strong>4.8<i class="fa-solid fa-star" style="font-size:16px;"></i></strong><span>Average Rating</span></div>
        <div><strong>15k+</strong><span>Orders Delivered</span></div>
        <div><strong>25–35</strong><span>Min Delivery</span></div>
      </div>
    </div>
    <?php if (!empty($featured)): $spotlight = $featured[0]; ?>
    <div class="hero-highlight">
      <span class="hero-highlight-tag"><i class="fa-solid fa-fire"></i> Chef's Pick</span>
      <img src="<?= e($spotlight['image']) ?>" alt="<?= e($spotlight['name']) ?>">
      <div class="hero-highlight-body">
        <h4><?= e($spotlight['name']) ?></h4>
        <div class="hero-highlight-row">
          <span class="hero-highlight-price"><?= money($spotlight['price']) ?></span>
          <div class="hero-highlight-stars"><?= render_stars($spotlight['avg_rating']) ?></div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<div class="container search-bar-wrap">
  <form class="search-bar" action="<?= BASE_URL ?>/menu.php" method="GET">
    <i class="fa-solid fa-magnifying-glass"></i>
    <input type="text" name="q" placeholder="Search for pizza, burgers, Ethiopian food...">
    <button type="submit" class="btn btn-gold">Search</button>
  </form>
</div>

<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Browse</span>
      <h2>Explore Our Categories</h2>
      <p>Pick a category and discover dishes crafted by our award-winning chefs.</p>
    </div>
    <div class="category-circle-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/menu.php?category=<?= e($cat['slug']) ?>" class="category-circle">
          <span class="category-circle-img">
            <?php $cat_img = $cat['image'] ?: ($category_images[$cat['slug']] ?? null); ?>
            <?php if ($cat_img): ?>
              <img src="<?= e($cat_img) ?>" alt="<?= e($cat['name']) ?> category" loading="lazy">
            <?php else: ?>
              <i class="fa-solid fa-<?= e($cat['icon']) ?>"></i>
            <?php endif; ?>
          </span>
          <span class="category-circle-label"><?= e($cat['name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="featured" style="padding-top:0;scroll-margin-top:90px;">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Chef's Picks</span>
      <h2>Popular &amp; Featured Dishes</h2>
      <p>Our most loved and highest-rated menu items, chosen just for you.</p>
    </div>
    <div class="food-grid">
      <?php foreach ($featured as $food): ?>
        <?php include __DIR__ . '/includes/food-card.php'; ?>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-4">
      <a href="<?= BASE_URL ?>/menu.php" class="btn btn-dark">View Full Menu <i class="fa-solid fa-arrow-right"></i></a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container about-grid">
    <div class="about-imgs">
      <img src="https://images.unsplash.com/photo-1466978913421-dad2ebd01d17?w=900&q=80&auto=format&fit=crop" alt="Our kitchen" loading="lazy">
      <div class="float-card">
        <i class="fa-solid fa-award"></i>
        <div><strong>12+ Years</strong><span>Of Culinary Excellence</span></div>
      </div>
    </div>
    <div>
      <span class="eyebrow" style="color:var(--gold-dark);text-transform:uppercase;letter-spacing:3px;font-size:13px;font-weight:600;">Why Choose Us</span>
      <h2 style="font-size:34px;margin:12px 0 16px;">A Premium Dining Experience, At Home</h2>
      <p style="color:var(--text-muted);">We combine restaurant-quality cooking with fast, reliable delivery — so every meal feels like a special occasion, wherever you're eating it.</p>
      <div class="feature-list">
        <div class="feature-item">
          <i class="fa-solid fa-leaf"></i>
          <div><h4>Fresh Ingredients</h4><p>Sourced daily from trusted local suppliers.</p></div>
        </div>
        <div class="feature-item">
          <i class="fa-solid fa-truck-fast"></i>
          <div><h4>Fast Delivery</h4><p>Hot, fresh food delivered in 25–35 minutes.</p></div>
        </div>
        <div class="feature-item">
          <i class="fa-solid fa-shield-heart"></i>
          <div><h4>Secure Ordering</h4><p>Safe checkout with real-time order tracking.</p></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section offer-section">
  <div class="container offer-grid">
    <div class="offer-image">
      <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=800&q=80&auto=format&fit=crop" alt="Special weekend meal offer" loading="lazy">
    </div>
    <div class="offer-content">
      <span class="eyebrow" style="color:var(--gold-light);text-transform:uppercase;letter-spacing:3px;font-size:13px;font-weight:600;">Limited-Time Offer</span>
      <h2>Free Delivery On Orders Over <?= money(FREE_DELIVERY_THRESHOLD) ?></h2>
      <p>No promo code needed — the discount is applied automatically at checkout the moment your cart reaches <?= money(FREE_DELIVERY_THRESHOLD) ?>. Stack up your favorites and skip the <?= money(DELIVERY_FEE) ?> delivery fee.</p>
      <ul class="offer-points">
        <li><i class="fa-solid fa-circle-check"></i> Applies automatically — no code to remember</li>
        <li><i class="fa-solid fa-circle-check"></i> Valid on every category, every day</li>
        <li><i class="fa-solid fa-circle-check"></i> Combine dishes from the whole menu to qualify</li>
      </ul>
      <a href="<?= BASE_URL ?>/menu.php" class="btn btn-gold">Start Your Order <i class="fa-solid fa-arrow-right"></i></a>
    </div>
  </div>
</section>

<section class="section bg-dark">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Testimonials</span>
      <h2>What Our Guests Say</h2>
    </div>
    <div class="testimonial-grid">
      <?php foreach ($reviews as $rev):
        $initials = strtoupper(substr($rev['full_name'], 0, 1) . (strpos($rev['full_name'], ' ') !== false ? substr(strrchr($rev['full_name'], ' '), 1, 1) : ''));
      ?>
        <div class="testimonial-card">
          <div class="stars"><?= render_stars($rev['rating']) ?></div>
          <p>"<?= e($rev['comment']) ?>"</p>
          <div class="testimonial-user">
            <span class="testimonial-avatar"><?= e($initials) ?></span>
            <div>
              <strong><?= e($rev['full_name']) ?></strong>
              <span>
                <?php if (!empty($rev['food_name'])): ?><?= e($rev['food_name']) ?><?php endif; ?>
                <?php if (!empty($rev['created_at'])): ?>
                  <?= !empty($rev['food_name']) ? ' · ' : '' ?><?= date('M j, Y', strtotime($rev['created_at'])) ?>
                <?php endif; ?>
              </span>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="cta-band">
    <h2>Hungry Already?</h2>
    <p>Browse our full menu of 24 handcrafted dishes and get fresh food delivered today.</p>
    <a href="<?= BASE_URL ?>/menu.php" class="btn btn-dark">Order Now</a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
