<?php $current = basename($_SERVER['PHP_SELF']); $__is_chef = (isset($admin['role']) && $admin['role'] === 'chef'); ?>
<aside class="admin-sidebar" id="adminSidebar">
  <a href="<?= BASE_URL ?>/admin/index.php" class="logo"><i class="fa-solid fa-utensils"></i> Golden<span style="color:var(--gold);">Fork</span></a>

<?php if ($__is_chef): ?>
  <div class="nav-section">Kitchen</div>
  <a href="<?= BASE_URL ?>/admin/chef.php" class="active"><i class="fa-solid fa-fire-burner"></i> Kitchen Orders</a>
  <div class="nav-section">Account</div>
  <a href="<?= BASE_URL ?>/admin/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
<?php else: ?>
  <div class="nav-section">Overview</div>
  <a href="<?= BASE_URL ?>/admin/index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
  <a href="<?= BASE_URL ?>/admin/reports.php" class="<?= $current === 'reports.php' ? 'active' : '' ?>"><i class="fa-solid fa-chart-line"></i> Reports</a>

  <div class="nav-section">Catalog</div>
  <a href="<?= BASE_URL ?>/admin/foods.php" class="<?= $current === 'foods.php' || $current === 'food-add.php' || $current === 'food-edit.php' ? 'active' : '' ?>"><i class="fa-solid fa-drumstick-bite"></i> Foods</a>
  <a href="<?= BASE_URL ?>/admin/categories.php" class="<?= $current === 'categories.php' ? 'active' : '' ?>"><i class="fa-solid fa-tags"></i> Categories</a>

  <div class="nav-section">Sales</div>
  <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= $current === 'orders.php' ? 'active' : '' ?>"><i class="fa-solid fa-receipt"></i> Orders</a>
  <a href="<?= BASE_URL ?>/admin/chef.php" class="<?= $current === 'chef.php' ? 'active' : '' ?>"><i class="fa-solid fa-fire-burner"></i> Kitchen</a>
  <a href="<?= BASE_URL ?>/admin/customers.php" class="<?= in_array($current, ['customers.php', 'customer-details.php']) ? 'active' : '' ?>"><i class="fa-solid fa-users"></i> Customers</a>
  <a href="<?= BASE_URL ?>/admin/reviews.php" class="<?= $current === 'reviews.php' ? 'active' : '' ?>"><i class="fa-solid fa-star"></i> Reviews</a>
  <a href="<?= BASE_URL ?>/admin/contacts.php" class="<?= $current === 'contacts.php' ? 'active' : '' ?>"><i class="fa-solid fa-envelope"></i> Messages</a>

  <div class="nav-section">Account</div>
  <a href="<?= BASE_URL ?>/admin/settings.php" class="<?= $current === 'settings.php' ? 'active' : '' ?>"><i class="fa-solid fa-gear"></i> Settings</a>
  <a href="<?= BASE_URL ?>/admin/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
  <a href="<?= BASE_URL ?>/index.php" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Website</a>
<?php endif; ?>
</aside>
<script>
document.getElementById('adminNavToggle')?.addEventListener('click', () => {
  document.getElementById('adminSidebar').classList.toggle('open');
});
</script>
