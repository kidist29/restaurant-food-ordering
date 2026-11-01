<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Privacy Policy';
$page_description = 'Read Golden Fork\'s privacy policy on how we collect and use your information.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Privacy Policy</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / Privacy Policy</div>
  </div>
</div>

<section class="section">
  <div class="container" style="max-width:820px;">
    <p style="color:var(--text-muted);margin-bottom:20px;">Last updated: <?= date('F Y') ?></p>

    <h3 style="margin-bottom:10px;">Information We Collect</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">When you create an account or place an order, we collect your name, email address, phone number, delivery address, and order history. This information is used solely to process your orders, manage your account, and improve our service.</p>

    <h3 style="margin-bottom:10px;">How We Use Your Information</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">Your information is used to fulfill and track orders, communicate order updates, respond to support requests submitted through our contact form, and maintain your favorites and order history. We do not sell your personal information to third parties.</p>

    <h3 style="margin-bottom:10px;">Cookies &amp; Sessions</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">We use a session cookie to keep you logged in and to remember the contents of your shopping cart while you browse. This cookie is required for the site to function and is removed when you log out or your browser session ends.</p>

    <h3 style="margin-bottom:10px;">Data Security</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">Passwords are stored using industry-standard one-way hashing and are never stored or displayed in plain text. All account and order data is protected against unauthorized access on our servers.</p>

    <h3 style="margin-bottom:10px;">Your Rights</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">You can review and update your personal information at any time from <a href="<?= BASE_URL ?>/customer/profile.php">My Profile</a>. To request deletion of your account and associated data, please contact us using the details on our <a href="<?= BASE_URL ?>/contact.php">Contact page</a>.</p>

    <h3 style="margin-bottom:10px;">Contact</h3>
    <p style="color:var(--text-muted);">Questions about this policy can be sent to <?= e('hello@' . strtolower(str_replace(' ', '', SITE_NAME)) . '.com') ?> or through our <a href="<?= BASE_URL ?>/contact.php">contact form</a>.</p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
