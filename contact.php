<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Contact Us';
$page_description = 'Get in touch with Golden Fork — find our address, phone number, opening hours, or send us a message.';

$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['name']    = trim($_POST['name'] ?? '');
    $old['email']   = trim($_POST['email'] ?? '');
    $old['subject'] = trim($_POST['subject'] ?? '');
    $old['message'] = trim($_POST['message'] ?? '');

    if ($old['name'] === '') $errors[] = 'Name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if ($old['message'] === '') $errors[] = 'Message cannot be empty.';

    if (empty($errors)) {
        $ins = $pdo->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $ins->execute([$old['name'], $old['email'], $old['subject'], $old['message']]);
        set_flash('success', 'Your message has been sent! We will get back to you soon.');
        redirect('/contact.php');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Contact Us</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / Contact</div>
  </div>
</div>

<section class="section">
  <div class="container contact-grid">
    <div class="contact-info-card">
      <h3 style="color:#fff;margin-bottom:24px;">Get In Touch</h3>
      <div class="info-row">
        <i class="fa-solid fa-location-dot"></i>
        <div><h4>Our Location</h4><p>Bole Road, Addis Ababa, Ethiopia</p></div>
      </div>
      <div class="info-row">
        <i class="fa-solid fa-phone"></i>
        <div><h4>Phone Number</h4><p>+251 911 234 567</p></div>
      </div>
      <div class="info-row">
        <i class="fa-solid fa-envelope"></i>
        <div><h4>Email Address</h4><p>hello@goldenfork.com</p></div>
      </div>
      <div class="info-row">
        <i class="fa-solid fa-clock"></i>
        <div><h4>Opening Hours</h4><p>Daily: 9:00 AM – 11:00 PM</p></div>
      </div>
      <div class="map-embed">
        <iframe src="https://www.openstreetmap.org/export/embed.html?bbox=38.74%2C8.97%2C38.80%2C9.03&layer=mapnik" loading="lazy"></iframe>
      </div>
    </div>

    <div class="form-card wide" style="margin:0;">
      <h3 style="margin-bottom:20px;">Send Us a Message</h3>
      <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i><div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div></div>
      <?php endif; ?>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-row">
          <div class="form-group">
            <label>Your Name <span class="required">*</span></label>
            <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
          </div>
          <div class="form-group">
            <label>Email Address <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
          </div>
        </div>
        <div class="form-group">
          <label>Subject</label>
          <input type="text" name="subject" class="form-control" value="<?= e($old['subject']) ?>">
        </div>
        <div class="form-group">
          <label>Message <span class="required">*</span></label>
          <textarea name="message" class="form-control" required><?= e($old['message']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-gold">Send Message <i class="fa-solid fa-paper-plane"></i></button>
      </form>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
