<?php if (!isset($pdo)) { require_once __DIR__ . '/../config/config.php'; } ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? e($page_title) . ' | ' . SITE_NAME : SITE_NAME . ' — ' . SITE_TAGLINE ?></title>
<meta name="description" content="<?= e($page_description ?? 'Golden Fork — premium restaurant and food ordering, delivered fresh to your door.') ?>">
<meta name="robots" content="<?= $no_index ?? false ? 'noindex, nofollow' : 'index, follow' ?>">
<link rel="canonical" href="<?= 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? '') ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
<meta property="og:title" content="<?= isset($page_title) ? e($page_title) . ' | ' . SITE_NAME : e(SITE_NAME) ?>">
<meta property="og:description" content="<?= e($page_description ?? 'Premium restaurant and food ordering, delivered fresh to your door.') ?>">
<meta property="og:image" content="<?= e($page_image ?? 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=1200&q=80&auto=format&fit=crop') ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍽️</text></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body data-base="<?= BASE_URL ?>" data-csrf="<?= e($_SESSION['csrf_token']) ?>">
<?php $flash = get_flash(); ?>
<?php if ($flash): ?>
<div class="flash-toast flash-<?= e($flash['type']) ?>" id="flashToast" role="status" aria-live="polite">
    <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
    <span><?= e($flash['message']) ?></span>
    <button onclick="this.parentElement.remove()" aria-label="Dismiss notification">&times;</button>
</div>
<?php endif; ?>
