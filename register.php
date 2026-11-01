<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Create Account';
$page_description = 'Create a free Golden Fork account to start ordering fresh food online.';
$no_index = true;

if (is_logged_in()) redirect('/index.php');

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['phone']     = trim($_POST['phone'] ?? '');
    $old['address']   = trim($_POST['address'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm          = $_POST['confirm_password'] ?? '';

    if ($old['full_name'] === '') $errors[] = 'Full name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if ($old['phone'] === '') $errors[] = 'Phone number is required.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $ins = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?)");
            $ins->execute([$old['full_name'], $old['email'], $old['phone'], $hash, $old['address']]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            set_flash('success', 'Welcome to Golden Fork, ' . $old['full_name'] . '!');
            redirect('/index.php');
        } catch (PDOException $e) {
            // Covers the rare race where two identical-email registrations
            // land at the same instant and both pass the earlier check —
            // the database's UNIQUE constraint is the real guard here.
            error_log('Registration failed: ' . $e->getMessage());
            if ($e->getCode() === '23000') {
                $errors[] = 'An account with this email already exists.';
            } else {
                $errors[] = 'Registration failed because of a database problem. Open setup-check.php to see what is missing.';
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="auth-page">
  <div class="container">
    <div class="form-card">
      <h2 style="text-align:center;margin-bottom:6px;">Create an Account</h2>
      <p style="text-align:center;color:var(--text-muted);margin-bottom:26px;font-size:14px;">Join Golden Fork for faster checkout and order tracking.</p>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
          <i class="fa-solid fa-circle-exclamation"></i>
          <div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div>
        </div>
      <?php endif; ?>

      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label>Full Name <span class="required">*</span></label>
          <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required>
        </div>
        <div class="form-group">
          <label>Email Address <span class="required">*</span></label>
          <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
        </div>
        <div class="form-group">
          <label>Phone Number <span class="required">*</span></label>
          <input type="text" name="phone" class="form-control" value="<?= e($old['phone']) ?>" required>
        </div>
        <div class="form-group">
          <label>Address (optional)</label>
          <input type="text" name="address" class="form-control" value="<?= e($old['address']) ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Password <span class="required">*</span></label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <div class="form-group">
            <label>Confirm Password <span class="required">*</span></label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
          </div>
        </div>
        <button type="submit" class="btn btn-gold btn-block">Create Account</button>
      </form>
      <p class="form-footer-link">Already have an account? <a href="<?= BASE_URL ?>/login.php">Log in</a></p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
