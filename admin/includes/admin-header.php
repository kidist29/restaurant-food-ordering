<?php
if (!isset($pdo)) { require_once __DIR__ . '/../../config/config.php'; }
require_admin_login();
$admin = current_admin($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? e($page_title) . ' | Admin — ' . SITE_NAME : 'Admin Dashboard' ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍽️</text></svg>">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body data-base="<?= BASE_URL ?>" data-csrf="<?= e($_SESSION['csrf_token']) ?>">
<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
<div class="flash-toast flash-<?= e($flash['type']) ?>" id="flashToast">
    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
    <span><?= e($flash['message']) ?></span>
    <button onclick="this.parentElement.remove()">&times;</button>
</div>
<?php endif; ?>

<div class="admin-body">
  <?php require __DIR__ . '/admin-sidebar.php'; ?>

  <div class="admin-main">
    <div class="admin-topbar">
      <div style="display:flex;align-items:center;gap:14px;">
        <button class="nav-toggle" id="adminNavToggle" style="display:none;color:var(--charcoal);"><i class="fa-solid fa-bars"></i></button>
        <h1><?= isset($page_title) ? e($page_title) : 'Dashboard' ?></h1>
      </div>
      <div class="admin-user">
        <i class="fa-solid fa-circle-user" style="font-size:22px;color:var(--gold-dark);"></i>
        <span><?= e($admin['full_name']) ?></span>
      </div>
    </div>
    <div class="admin-content">
