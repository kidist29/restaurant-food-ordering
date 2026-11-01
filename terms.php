<?php
require_once __DIR__ . '/config/config.php';
$page_title = 'Terms of Service';
$page_description = 'Read Golden Fork\'s terms of service covering ordering, payment and account use.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<div class="page-banner">
  <div class="container">
    <h1>Terms of Service</h1>
    <div class="breadcrumb"><a href="<?= BASE_URL ?>/index.php">Home</a> / Terms of Service</div>
  </div>
</div>

<section class="section">
  <div class="container" style="max-width:820px;">
    <p style="color:var(--text-muted);margin-bottom:20px;">Last updated: <?= date('F Y') ?></p>

    <h3 style="margin-bottom:10px;">Ordering &amp; Payment</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">Orders placed through <?= e(SITE_NAME) ?> are currently fulfilled on a Cash on Delivery basis. Prices shown at checkout, including the delivery fee, are final at the time the order is placed. A delivery fee of <?= money(DELIVERY_FEE) ?> applies to orders under <?= money(FREE_DELIVERY_THRESHOLD) ?>; orders at or above that amount qualify for free delivery.</p>

    <h3 style="margin-bottom:10px;">Order Accuracy</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">Please review your cart carefully before confirming checkout. Once an order has moved to "Preparing," changes or cancellations may not be possible — contact us as soon as possible if you need to make a change.</p>

    <h3 style="margin-bottom:10px;">Account Responsibility</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">You are responsible for keeping your account password confidential and for all activity that occurs under your account. Notify us immediately if you suspect unauthorized use of your account.</p>

    <h3 style="margin-bottom:10px;">Reviews</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">Reviews may only be submitted by customers who have ordered the item being reviewed. Reviews must be honest and free of offensive or misleading content; we reserve the right to hide reviews that violate this.</p>

    <h3 style="margin-bottom:10px;">Limitation of Liability</h3>
    <p style="color:var(--text-muted);margin-bottom:20px;">This site is provided as a demonstration project. While every effort is made to keep information accurate, <?= e(SITE_NAME) ?> makes no guarantee of uninterrupted availability and is not liable for indirect or incidental damages arising from use of the site.</p>

    <h3 style="margin-bottom:10px;">Contact</h3>
    <p style="color:var(--text-muted);">Questions about these terms can be sent through our <a href="<?= BASE_URL ?>/contact.php">contact form</a>.</p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
