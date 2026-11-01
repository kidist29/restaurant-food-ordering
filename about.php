<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'About Us';
$page_description = 'Learn about Golden Fork\'s story, our commitment to fresh ingredients, and the team behind every dish we serve.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>About Golden Fork</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / About</div>
  </div>
</div>

<section class="section">
  <div class="container about-grid">
    <div class="about-imgs">
      <img src="https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=900&q=80&auto=format&fit=crop" alt="Golden Fork restaurant interior">
      <div class="float-card">
        <i class="fa-solid fa-users"></i>
        <div><strong>15,000+</strong><span>Happy Customers</span></div>
      </div>
    </div>
    <div>
      <span class="eyebrow" style="color:var(--gold-dark);text-transform:uppercase;letter-spacing:3px;font-size:13px;font-weight:600;">Our Story</span>
      <h2 style="font-size:34px;margin:12px 0 16px;">Cooking With Passion Since 2012</h2>
      <p style="color:var(--text-muted);margin-bottom:16px;">Golden Fork began as a small family kitchen with one goal: bring restaurant-quality food to every table, whether you're dining in or ordering from home. Today, we blend international favorites — pizza, burgers, pasta, steak and seafood — with cherished Ethiopian classics like Doro Wat and Tibs, all made from scratch daily.</p>
      <p style="color:var(--text-muted);">Every dish that leaves our kitchen is prepared by chefs who take pride in fresh ingredients, bold flavor, and consistent quality — delivered to your door in record time.</p>
    </div>
  </div>
</section>

<section class="section bg-dark">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Our Values</span>
      <h2>What Drives Us Every Day</h2>
    </div>
    <div class="testimonial-grid">
      <div class="testimonial-card">
        <i class="fa-solid fa-seedling" style="color:var(--gold);font-size:26px;margin-bottom:14px;display:block;"></i>
        <p style="color:var(--cream-2);">We source fresh, quality ingredients from trusted local farmers and suppliers every single day.</p>
      </div>
      <div class="testimonial-card">
        <i class="fa-solid fa-fire-burner" style="color:var(--gold);font-size:26px;margin-bottom:14px;display:block;"></i>
        <p style="color:var(--cream-2);">Our chefs bring decades of combined experience across international and traditional Ethiopian cuisine.</p>
      </div>
      <div class="testimonial-card">
        <i class="fa-solid fa-heart" style="color:var(--gold);font-size:26px;margin-bottom:14px;display:block;"></i>
        <p style="color:var(--cream-2);">Customer happiness comes first — from the moment you browse the menu to the moment your food arrives.</p>
      </div>
    </div>
  </div>
</section>

<section class="section-tight">
  <div class="cta-band">
    <h2>Taste The Difference</h2>
    <p>Explore our full menu and discover why thousands of customers choose Golden Fork every week.</p>
    <a href="<?= BASE_URL ?>/menu.php" class="btn btn-dark">Order Now</a>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
