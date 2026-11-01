<?php
require_once __DIR__ . '/../config/config.php';
$page_title = 'My Profile';
$page_description = 'Manage your Golden Fork account details and password.';
$no_index = true;
require_login();

$user = current_user($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $address   = trim($_POST['address'] ?? '');

        if ($full_name === '') $errors[] = 'Full name is required.';
        if ($phone === '') $errors[] = 'Phone number is required.';

        if (empty($errors)) {
            $upd = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
            $upd->execute([$full_name, $phone, $address, $user['id']]);
            set_flash('success', 'Your profile has been updated.');
            redirect('/customer/profile.php');
        }
    } elseif (isset($_POST['change_password'])) {
        $current_pw = $_POST['current_password'] ?? '';
        $new_pw     = $_POST['new_password'] ?? '';
        $confirm_pw = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_pw, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new_pw) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new_pw !== $confirm_pw) {
            $errors[] = 'New passwords do not match.';
        } else {
            $hash = password_hash($new_pw, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->execute([$hash, $user['id']]);
            set_flash('success', 'Your password has been changed.');
            redirect('/customer/profile.php');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>My Profile</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / My Profile</div>
  </div>
</div>

<section class="section">
  <div class="container dash-layout">
    <?php require __DIR__ . '/../includes/customer-sidebar.php'; ?>

    <div>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
      <?php endif; ?>

      <div class="dash-card mb-4">
        <h3 style="margin-bottom:20px;">Account Details</h3>
        <form method="POST">
          <?= csrf_field() ?>
          <div class="form-row">
            <div class="form-group">
              <label>Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div class="form-group">
              <label>Phone Number</label>
              <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>" required>
            </div>
          </div>
          <div class="form-group">
            <label>Email Address</label>
            <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled style="background:#f1ead9;">
            <p class="form-note">Email address cannot be changed.</p>
          </div>
          <div class="form-group">
            <label>Delivery Address</label>
            <input type="text" name="address" class="form-control" value="<?= e($user['address']) ?>">
          </div>
          <button type="submit" name="update_profile" class="btn btn-gold">Save Changes</button>
        </form>
      </div>

      <div class="dash-card">
        <h3 style="margin-bottom:20px;">Change Password</h3>
        <form method="POST">
          <?= csrf_field() ?>
          <div class="form-group">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>New Password</label>
              <input type="password" name="new_password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
              <label>Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" required minlength="6">
            </div>
          </div>
          <button type="submit" name="change_password" class="btn btn-outline">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
