<?php
require_once __DIR__ . '/../config/config.php';
require_admin_login();
$page_title = 'Settings';

$admin = current_admin($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name'] ?? '');
        $email     = trim($_POST['email'] ?? '');

        if ($full_name === '') $errors[] = 'Full name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';

        if (empty($errors)) {
            $upd = $pdo->prepare("UPDATE admins SET full_name = ?, email = ? WHERE id = ?");
            $upd->execute([$full_name, $email, $admin['id']]);
            set_flash('success', 'Profile updated.');
            redirect('/admin/settings.php');
        }
    } elseif (isset($_POST['change_password'])) {
        $current_pw = $_POST['current_password'] ?? '';
        $new_pw     = $_POST['new_password'] ?? '';
        $confirm_pw = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_pw, $admin['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new_pw) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($new_pw !== $confirm_pw) {
            $errors[] = 'New passwords do not match.';
        } else {
            $hash = password_hash($new_pw, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$hash, $admin['id']]);
            set_flash('success', 'Password changed successfully.');
            redirect('/admin/settings.php');
        }
    }
}

require_once __DIR__ . '/includes/admin-header.php';
?>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
<?php endif; ?>

<div class="dash-card mb-4" style="max-width:600px;">
  <h3 style="margin-bottom:20px;">Admin Profile</h3>
  <form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
      <label>Full Name</label>
      <input type="text" name="full_name" class="form-control" value="<?= e($admin['full_name']) ?>" required>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" class="form-control" value="<?= e($admin['email']) ?>" required>
    </div>
    <div class="form-group">
      <label>Username</label>
      <input type="text" class="form-control" value="<?= e($admin['username']) ?>" disabled style="background:#f1ead9;">
    </div>
    <button type="submit" name="update_profile" class="btn btn-gold">Save Changes</button>
  </form>
</div>

<div class="dash-card" style="max-width:600px;">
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

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
