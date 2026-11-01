<?php
$user = is_logged_in() ? current_user($pdo) : null;
$cart_qty = cart_count();
$current_page = basename($_SERVER['PHP_SELF']);
?>
<header class="site-header">
  <div class="container navbar">
    <a href="<?= BASE_URL ?>/index.php" class="logo">
      <i class="fa-solid fa-utensils"></i> Golden<span>Fork</span>
    </a>

    <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false" aria-controls="mainNav">
      <i class="fa-solid fa-bars"></i>
    </button>

    <nav class="main-nav" id="mainNav">
      <a href="<?= BASE_URL ?>/index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">Home</a>
      <a href="<?= BASE_URL ?>/menu.php" class="<?= $current_page === 'menu.php' ? 'active' : '' ?>">Menu</a>
      <a href="<?= BASE_URL ?>/about.php" class="<?= $current_page === 'about.php' ? 'active' : '' ?>">About</a>
      <a href="<?= BASE_URL ?>/contact.php" class="<?= $current_page === 'contact.php' ? 'active' : '' ?>">Contact</a>

      <div class="nav-actions">
        <a href="<?= BASE_URL ?>/cart.php" class="nav-icon-link" title="Cart">
          <i class="fa-solid fa-cart-shopping"></i>
          <?php if ($cart_qty > 0): ?><span class="cart-badge"><?= $cart_qty ?></span><?php endif; ?>
        </a>

        <?php if ($user): ?>
          <div class="user-menu">
            <button class="user-menu-btn" id="userMenuBtn">
              <i class="fa-solid fa-circle-user"></i> <?= e(explode(' ', $user['full_name'])[0]) ?>
              <i class="fa-solid fa-chevron-down" style="font-size:11px;"></i>
            </button>
            <div class="user-dropdown" id="userDropdown">
              <a href="<?= BASE_URL ?>/customer/profile.php"><i class="fa-solid fa-id-card"></i> My Profile</a>
              <a href="<?= BASE_URL ?>/customer/orders.php"><i class="fa-solid fa-receipt"></i> My Orders</a>
              <a href="<?= BASE_URL ?>/customer/favorites.php"><i class="fa-solid fa-heart"></i> Favorites</a>
              <a href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
          </div>
        <?php else: ?>
          <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline-sm">Login</a>
          <a href="<?= BASE_URL ?>/register.php" class="btn btn-gold-sm">Sign Up</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>
