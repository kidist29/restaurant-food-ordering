<?php
/**
 * Shared helper functions used across the site.
 */

/** Escape output safely */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Format a number as currency */
function money($amount) {
    return CURRENCY . number_format((float)$amount, 2);
}

/** Redirect helper */
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

/** Generate a CSRF input field */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

/** Verify CSRF token from POST request (regular form submissions) */
function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        die('Security check failed. Please go back and try again.');
    }
}

/**
 * Verify CSRF token for AJAX/JSON endpoints. Instead of killing the whole
 * response with plain text, it returns a JSON error and stops execution,
 * so front-end fetch() calls can still parse the response.
 */
function verify_csrf_ajax() {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Security check failed. Please refresh the page and try again.']);
        exit;
    }
}

/**
 * Simple session-based login throttling (no schema change required).
 * Locks a given key (e.g. 'login' or 'admin_login') for LOCK_SECONDS after
 * MAX_ATTEMPTS failures. Returns null if not locked, or the seconds
 * remaining until unlock.
 */
function rate_limit_check($key, $max_attempts = 5, $lock_seconds = 60) {
    $bucket = $_SESSION['_rl'][$key] ?? ['count' => 0, 'locked_until' => 0];
    $remaining = $bucket['locked_until'] - time();
    if ($remaining > 0) {
        return $remaining;
    }
    return null;
}

function rate_limit_hit($key, $max_attempts = 5, $lock_seconds = 60) {
    $bucket = $_SESSION['_rl'][$key] ?? ['count' => 0, 'locked_until' => 0];
    $bucket['count']++;
    if ($bucket['count'] >= $max_attempts) {
        $bucket['locked_until'] = time() + $lock_seconds;
        $bucket['count'] = 0;
    }
    $_SESSION['_rl'][$key] = $bucket;
}

function rate_limit_reset($key) {
    unset($_SESSION['_rl'][$key]);
}

/** Rehash a password on successful login if the algorithm/cost is outdated */
function maybe_rehash_password(PDO $pdo, $table, $id, $plain, $hash) {
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $newHash = password_hash($plain, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE `$table` SET password = ? WHERE id = ?");
        $stmt->execute([$newHash, $id]);
    }
}

/** Generate a unique order code, e.g. GF-8F3K9C2A */
function generate_order_code() {
    return 'GF-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
}

/** Flash message helpers */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/** Slugify a string */
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    return $text ?: 'item';
}

/** Get cart contents from session as [food_id => qty] */
function &cart_items() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

/** Count total items in cart */
function cart_count() {
    $items = cart_items();
    return array_sum($items);
}

/** Fetch full cart details (joined with foods table), auto-adjusted to live stock/availability */
function get_cart_details(PDO $pdo) {
    $items = &cart_items();
    if (empty($items)) return [];

    $ids = array_keys($items);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM foods WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $foods = $stmt->fetchAll();
    $found_ids = array_column($foods, 'id');

    // A food that was deleted entirely since being added to the cart
    // can't be displayed at all — drop it from the session cart.
    foreach ($ids as $id) {
        if (!in_array($id, $found_ids)) unset($items[$id]);
    }

    $cart = [];
    foreach ($foods as $food) {
        $qty = (int)($items[$food['id']] ?? 0);
        if ($qty <= 0) continue;

        $in_stock = (bool)$food['is_available'] && (int)$food['stock'] > 0;
        $adjusted = false;

        // If stock dropped below what's already in the cart (e.g. an admin
        // reduced it, or someone else just checked out), clamp it down and
        // keep the session in sync rather than letting checkout silently
        // fail later.
        if ($in_stock && $qty > (int)$food['stock']) {
            $qty = (int)$food['stock'];
            $items[$food['id']] = $qty;
            $adjusted = true;
        }

        $cart[] = [
            'food'     => $food,
            'qty'      => $qty,
            'total'    => $in_stock ? $food['price'] * $qty : 0,
            'in_stock' => $in_stock,
            'adjusted' => $adjusted,
        ];
    }
    return $cart;
}

/** Calculate cart subtotal */
function cart_subtotal(PDO $pdo) {
    $subtotal = 0;
    foreach (get_cart_details($pdo) as $row) {
        $subtotal += $row['total'];
    }
    return $subtotal;
}

/** Star rating renderer (returns HTML) */
function render_stars($rating) {
    $rating = round($rating * 2) / 2; // nearest half
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="fa-solid fa-star"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
        } else {
            $html .= '<i class="fa-regular fa-star"></i>';
        }
    }
    return $html;
}

/** Order status badge color class */
function status_badge_class($status) {
    return match ($status) {
        'Pending'          => 'badge-pending',
        'Confirmed'        => 'badge-confirmed',
        'Preparing'        => 'badge-preparing',
        'Ready'            => 'badge-ready',
        'Out for Delivery' => 'badge-out',
        'Delivered'        => 'badge-delivered',
        'Cancelled'        => 'badge-cancelled',
        default            => 'badge-pending',
    };
}

/** Order status progress percentage (for tracker UI) */
function status_progress($status) {
    $steps = ['Pending', 'Confirmed', 'Preparing', 'Ready', 'Out for Delivery', 'Delivered'];
    $idx = array_search($status, $steps);
    if ($idx === false) return 0;
    return (int) round((($idx) / (count($steps) - 1)) * 100);
}

/**
 * Validate a coupon code against the current cart subtotal.
 * Always re-checks live against the database — never trust a
 * previously-computed discount amount stored in the session.
 *
 * Returns ['valid' => bool, 'message' => string, 'coupon' => array|null, 'discount' => float]
 */
function validate_coupon(PDO $pdo, string $code, float $subtotal, bool $lock_for_update = false): array {
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['valid' => false, 'message' => 'Please enter a coupon code.', 'coupon' => null, 'discount' => 0];
    }
    $sql = "SELECT * FROM coupons WHERE code = ?" . ($lock_for_update ? " FOR UPDATE" : "");
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$code]);
    $coupon = $stmt->fetch();

    if (!$coupon) {
        return ['valid' => false, 'message' => 'That coupon code is not valid.', 'coupon' => null, 'discount' => 0];
    }
    if ($coupon['status'] !== 'active') {
        return ['valid' => false, 'message' => 'That coupon is no longer active.', 'coupon' => null, 'discount' => 0];
    }
    if ($coupon['expires_at'] !== null && strtotime($coupon['expires_at']) < strtotime('today')) {
        return ['valid' => false, 'message' => 'That coupon has expired.', 'coupon' => null, 'discount' => 0];
    }
    if ($coupon['max_uses'] !== null && (int)$coupon['used_count'] >= (int)$coupon['max_uses']) {
        return ['valid' => false, 'message' => 'That coupon has reached its usage limit.', 'coupon' => null, 'discount' => 0];
    }
    if ($subtotal < (float)$coupon['min_order']) {
        return ['valid' => false, 'message' => 'This coupon requires a minimum order of ' . money($coupon['min_order']) . '.', 'coupon' => null, 'discount' => 0];
    }

    $discount = $coupon['type'] === 'percent'
        ? round($subtotal * ((float)$coupon['value'] / 100), 2)
        : (float)$coupon['value'];
    $discount = min($discount, $subtotal); // never discount below zero

    return ['valid' => true, 'message' => 'Coupon applied!', 'coupon' => $coupon, 'discount' => $discount];
}

/**
 * Cancel an order and safely restore stock for its items inside a
 * single transaction with row locking, so a concurrent status update
 * can't restore stock twice or race with a new order being placed.
 * Returns true on success, false if the order doesn't exist or is
 * already cancelled.
 */
function cancel_order_and_restore_stock(PDO $pdo, int $order_id): bool {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ? FOR UPDATE");
        $stmt->execute([$order_id]);
        $current_status = $stmt->fetchColumn();

        if ($current_status === false || $current_status === 'Cancelled') {
            $pdo->rollBack();
            return false;
        }

        $items_stmt = $pdo->prepare("SELECT food_id, quantity FROM order_items WHERE order_id = ?");
        $items_stmt->execute([$order_id]);
        $restore_stmt = $pdo->prepare("UPDATE foods SET stock = stock + ? WHERE id = ?");
        foreach ($items_stmt->fetchAll() as $item) {
            $restore_stmt->execute([$item['quantity'], $item['food_id']]);
        }

        $pdo->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?")->execute([$order_id]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('cancel_order_and_restore_stock failed: ' . $e->getMessage());
        return false;
    }
}

/* =========================================================
   BACKEND ADDITIONS: roles, order workflow, payments, addresses
   ========================================================= */

/** Allowed next statuses for a role (customer | chef | admin | super_admin). */
function allowed_next_statuses($current, $role) {
    $map = [
        'Pending'          => ['Confirmed', 'Cancelled'],
        'Confirmed'        => ['Preparing', 'Cancelled'],
        'Preparing'        => ['Ready', 'Cancelled'],
        'Ready'            => ['Out for Delivery', 'Delivered'],
        'Out for Delivery' => ['Delivered'],
        'Delivered'        => [],
        'Cancelled'        => [],
    ];
    $next = $map[$current] ?? [];
    if ($role === 'chef') {
        return array_values(array_intersect($next, ['Preparing', 'Ready']));
    }
    if ($role === 'customer') {
        return in_array($current, ['Pending', 'Confirmed'], true) ? ['Cancelled'] : [];
    }
    return $next;
}

/**
 * The single place where an order's status changes: validates the transition
 * for the role, logs history, marks COD paid on delivery, and restores stock
 * on cancel (all in one locked transaction). $owner_id limits a customer to
 * their own order. Returns [bool ok, string message].
 */
function transition_order_status(PDO $pdo, $order_id, $new_status, $role, $actor_id, $owner_id = null, $note = null) {
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT * FROM orders WHERE id = ? FOR UPDATE");
        $st->execute([$order_id]);
        $order = $st->fetch();
        if (!$order || ($owner_id !== null && (int)$order['user_id'] !== (int)$owner_id)) {
            $pdo->rollBack();
            return [false, 'Order not found.'];
        }
        if (!in_array($new_status, allowed_next_statuses($order['status'], $role), true)) {
            $pdo->rollBack();
            return [false, 'This status change is not allowed for the current order status.'];
        }

        $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$new_status, $order['id']]);

        $type = $role === 'customer' ? 'customer' : ($role === 'chef' ? 'chef' : 'admin');
        $pdo->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, changed_by_type, changed_by_id, note)
                       VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$order['id'], $order['status'], $new_status, $type, $actor_id, $note]);

        if ($new_status === 'Delivered') {
            $pdo->prepare("UPDATE payments SET status = 'paid' WHERE order_id = ? AND status = 'pending'")->execute([$order['id']]);
        }
        if ($new_status === 'Cancelled') {
            $pdo->prepare("UPDATE payments SET status = 'failed' WHERE order_id = ? AND status = 'pending'")->execute([$order['id']]);
            $its = $pdo->prepare("SELECT food_id, quantity FROM order_items WHERE order_id = ? AND food_id IS NOT NULL ORDER BY food_id");
            $its->execute([$order['id']]);
            $up = $pdo->prepare("UPDATE foods SET stock = stock + ? WHERE id = ?");
            foreach ($its->fetchAll() as $it) { $up->execute([$it['quantity'], $it['food_id']]); }
        }
        $pdo->commit();
        return [true, 'Order status updated to ' . $new_status . '.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('transition_order_status: ' . $e->getMessage());
        return [false, 'Could not update the order. Please try again.'];
    }
}

/** Admin-only payment status change (pending | paid | failed). */
function set_payment_status(PDO $pdo, $order_id, $status) {
    if (!in_array($status, ['pending', 'paid', 'failed'], true)) return false;
    $pdo->prepare("UPDATE payments SET status = ? WHERE order_id = ?")->execute([$status, $order_id]);
    return true;
}

/** Save (or reuse) a customer's delivery address; returns the address id. */
function save_customer_address(PDO $pdo, $user_id, $name, $phone, $line, $note) {
    $st = $pdo->prepare("SELECT id FROM addresses WHERE user_id = ? AND address_line = ? LIMIT 1");
    $st->execute([$user_id, $line]);
    $id = $st->fetchColumn();
    if ($id) return (int)$id;
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM addresses WHERE user_id = ?");
    $cnt->execute([$user_id]);
    $first = (int)$cnt->fetchColumn() === 0 ? 1 : 0;
    $pdo->prepare("INSERT INTO addresses (user_id, label, recipient_name, phone, address_line, delivery_note, is_default) VALUES (?, 'Home', ?, ?, ?, ?, ?)")
        ->execute([$user_id, $name, $phone, $line, $note ?: null, $first]);
    return (int)$pdo->lastInsertId();
}
