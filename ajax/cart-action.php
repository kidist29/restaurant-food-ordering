<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');
verify_csrf_ajax();

$action  = $_POST['action']  ?? '';
$food_id = (int)($_POST['food_id'] ?? 0);
$qty     = max(0, (int)($_POST['qty'] ?? 1));

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    echo json_encode(['success' => true, 'cart_count' => 0]);
    exit;
}

if (!$food_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid item.']);
    exit;
}

// Always re-check the food's live availability/stock from the database —
// never trust anything the client claims about what's in stock.
$stmt = $pdo->prepare("SELECT id, name, price, stock, is_available FROM foods WHERE id = ?");
$stmt->execute([$food_id]);
$food = $stmt->fetch();

if (!$food) {
    echo json_encode(['success' => false, 'message' => 'Food item not found.']);
    exit;
}

$cart = &cart_items();
$stock = (int)$food['stock'];
$currently_in_cart = (int)($cart[$food_id] ?? 0);

switch ($action) {
    case 'add':
        if (!$food['is_available'] || $stock <= 0) {
            echo json_encode(['success' => false, 'message' => e($food['name']) . ' is currently out of stock.']);
            exit;
        }
        $requested = $qty > 0 ? $qty : 1;
        $room_left = $stock - $currently_in_cart;

        if ($room_left <= 0) {
            echo json_encode([
                'success' => false,
                'message' => "You already have the maximum available quantity ($stock) of " . e($food['name']) . ' in your cart.',
            ]);
            exit;
        }

        $to_add = min($requested, $room_left);
        $cart[$food_id] = $currently_in_cart + $to_add;

        $message = $to_add < $requested
            ? 'Only ' . $stock . ' in stock — added ' . $to_add . ' to your cart.'
            : e($food['name']) . ' added to cart!';

        echo json_encode([
            'success'    => true,
            'message'    => $message,
            'cart_count' => cart_count(),
            'capped'     => $to_add < $requested,
        ]);
        break;

    case 'update':
        if ($qty <= 0) {
            unset($cart[$food_id]);
            echo json_encode(['success' => true, 'cart_count' => cart_count(), 'qty' => 0]);
            break;
        }
        if (!$food['is_available'] || $stock <= 0) {
            unset($cart[$food_id]);
            echo json_encode([
                'success' => true,
                'cart_count' => cart_count(),
                'qty' => 0,
                'message' => e($food['name']) . ' is no longer available and was removed from your cart.',
            ]);
            break;
        }
        if ($qty > $stock) {
            $cart[$food_id] = $stock;
            echo json_encode([
                'success' => true,
                'cart_count' => cart_count(),
                'qty' => $stock,
                'message' => "Only $stock in stock — quantity adjusted.",
            ]);
            break;
        }
        $cart[$food_id] = $qty;
        echo json_encode(['success' => true, 'cart_count' => cart_count(), 'qty' => $qty]);
        break;

    case 'remove':
        unset($cart[$food_id]);
        echo json_encode(['success' => true, 'cart_count' => cart_count()]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
}
