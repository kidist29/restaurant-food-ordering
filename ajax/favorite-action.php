<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');
verify_csrf_ajax();

if (!is_logged_in()) {
    echo json_encode(['success' => false, 'require_login' => true]);
    exit;
}

$food_id = (int)($_POST['food_id'] ?? 0);
$user_id = $_SESSION['user_id'];

if (!$food_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid item.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND food_id = ?");
$stmt->execute([$user_id, $food_id]);
$existing = $stmt->fetch();

if ($existing) {
    $del = $pdo->prepare("DELETE FROM favorites WHERE id = ?");
    $del->execute([$existing['id']]);
    echo json_encode(['success' => true, 'is_favorite' => false]);
} else {
    try {
        $ins = $pdo->prepare("INSERT INTO favorites (user_id, food_id) VALUES (?, ?)");
        $ins->execute([$user_id, $food_id]);
    } catch (PDOException $e) {
        // A near-simultaneous double-click can race past the SELECT above;
        // the table's UNIQUE(user_id, food_id) constraint is the real guard,
        // and hitting it here just means it's already favorited — fine.
        error_log('Favorite insert race: ' . $e->getMessage());
    }
    echo json_encode(['success' => true, 'is_favorite' => true]);
}
