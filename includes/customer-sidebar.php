<?php $current = basename($_SERVER['PHP_SELF']); ?>
<div class="dash-sidebar">
  <a href="<?= BASE_URL ?>/customer/profile.php" class="<?= $current === 'profile.php' ? 'active' : '' ?>"><i class="fa-solid fa-id-card"></i> My Profile</a>
  <a href="<?= BASE_URL ?>/customer/orders.php" class="<?= $current === 'orders.php' ? 'active' : '' ?>"><i class="fa-solid fa-receipt"></i> My Orders</a>
  <a href="<?= BASE_URL ?>/customer/favorites.php" class="<?= $current === 'favorites.php' ? 'active' : '' ?>"><i class="fa-solid fa-heart"></i> Favorites</a>
  <a href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
</div>
