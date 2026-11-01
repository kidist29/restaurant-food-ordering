<?php
require_once __DIR__ . '/../config/config.php';

if (is_admin_logged_in()) {
    $__a = current_admin($pdo);
    redirect($__a && $__a['role'] === 'chef' ? '/admin/chef.php' : '/admin/index.php');
}

$errors = [];
$old_username = '';

$lock_remaining = rate_limit_check('admin_login', 5, 120);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lock_remaining === null) {
    verify_csrf();
    $old_username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($old_username === '' || $password === '') {
        $errors[] = 'Please enter your username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
        $stmt->execute([$old_username, $old_username]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, $admin['password'])) {
            rate_limit_hit('admin_login', 5, 120);
            $errors[] = 'Invalid username or password.';
        } else {
            rate_limit_reset('admin_login');
            maybe_rehash_password($pdo, 'admins', $admin['id'], $password, $admin['password']);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            redirect($admin['role'] === 'chef' ? '/admin/chef.php' : '/admin/index.php');
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $lock_remaining !== null) {
    $errors[] = "Too many failed attempts. Please try again in {$lock_remaining} seconds.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | <?= SITE_NAME ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍽️</text></svg>">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="admin-login-wrap">
  <div class="form-card">
    <div class="text-center mb-4">
      <div class="logo" style="justify-content:center;color:var(--charcoal);font-size:26px;"><i class="fa-solid fa-utensils" style="color:var(--gold-dark);"></i> Golden<span style="color:var(--gold-dark);">Fork</span></div>
      <p style="color:var(--text-muted);font-size:14px;margin-top:6px;">Admin Dashboard Login</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>Username or Email</label>
        <input type="text" name="username" class="form-control" value="<?= e($old_username) ?>" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-gold btn-block">Log In to Dashboard</button>
    </form>
    <p class="form-footer-link"><a href="<?= BASE_URL ?>/index.php">&larr; Back to website</a></p>
  </div>
</div>
<script src="<?= BASE_URL ?>/assets/js/password-toggle.js"></script>
</body>
</html>
