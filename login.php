<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Login';
$page_description = 'Log in to your Golden Fork account to order food, track deliveries and manage favorites.';
$no_index = true;

if (is_logged_in()) redirect('/index.php');

$errors = [];
$old_email = '';

$lock_remaining = rate_limit_check('login');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lock_remaining === null) {
    verify_csrf();
    $old_email = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($old_email === '' || $password === '') {
        $errors[] = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$old_email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            rate_limit_hit('login');
            $errors[] = 'Invalid email or password.';
        } elseif ($user['status'] === 'blocked') {
            $errors[] = 'Your account has been blocked. Please contact support.';
        } else {
            rate_limit_reset('login');
            maybe_rehash_password($pdo, 'users', $user['id'], $password, $user['password']);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            set_flash('success', 'Welcome back, ' . explode(' ', $user['full_name'])[0] . '!');
            redirect('/index.php');
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $lock_remaining !== null) {
    $errors[] = "Too many failed attempts. Please try again in {$lock_remaining} seconds.";
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="auth-page">
  <div class="container">
    <div class="form-card">
      <h2 style="text-align:center;margin-bottom:6px;">Welcome Back</h2>
      <p style="text-align:center;color:var(--text-muted);margin-bottom:26px;font-size:14px;">Log in to order and track your food.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div>
        </div>
      <?php endif; ?>

      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Email Address <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" value="<?= e($old_email) ?>" required autofocus>
        </div>
        <div class="form-group">
          <label>Password <span class="required">*</span></label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Log In</button>
      </form>
      <p class="form-footer-link">Don't have an account? <a href="<?= BASE_URL ?>/register.php">Sign up</a></p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
