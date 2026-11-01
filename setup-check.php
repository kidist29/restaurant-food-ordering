<?php
/**
 * Local setup check + staff password reset.
 * Open: http://localhost/restaurant-food-ordering/setup-check.php
 * Works ONLY from the same computer (localhost). DELETE this file when done.
 */
require_once __DIR__ . '/config/config.php';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    die('This page only works from the computer running XAMPP.');
}

$required = ['users','admins','categories','foods','addresses','orders','order_status_history','order_items','payments','coupons','reviews','favorites','contacts'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        try { $pdo->exec("ALTER TABLE admins MODIFY role ENUM('super_admin','admin','chef') NOT NULL DEFAULT 'admin'"); } catch (Throwable $e) {}
        $accounts = [
            ['System Administrator', 'admin', 'admin@goldenfork.com', 'Admin@123', 'super_admin'],
            ['Head Chef',            'chef',  'chef@goldenfork.com',  'Chef@123',  'chef'],
        ];
        foreach ($accounts as [$name, $user, $mail, $pass, $role]) {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $st = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
            $st->execute([$user]);
            $id = $st->fetchColumn();
            if ($id) {
                $pdo->prepare("UPDATE admins SET password = ?, role = ?, email = ? WHERE id = ?")->execute([$hash, $role, $mail, $id]);
            } else {
                $pdo->prepare("INSERT INTO admins (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)")->execute([$name, $user, $mail, $hash, $role]);
            }
        }
        unset($_SESSION['_rl']);
        $msg = 'Done. admin / Admin@123 and chef / Chef@123 are now set. Login lock cleared.';
    } catch (Throwable $e) {
        $msg = 'Error: ' . $e->getMessage();
    }
}

$tables = [];
foreach ($required as $t) {
    try { $pdo->query("SELECT 1 FROM `$t` LIMIT 1"); $tables[$t] = true; } catch (Throwable $e) { $tables[$t] = false; }
}
$expected_cols = [
    'users'  => ['id','full_name','email','phone','password','address','status'],
    'admins' => ['id','full_name','username','email','password','role'],
    'foods'  => ['id','category_id','name','slug','price','image','stock','is_available','is_featured'],
    'orders' => ['id','order_code','user_id','address_id','full_name','phone','email','address','payment_method','coupon_code','subtotal','discount','delivery_fee','total','status'],
];
$col_problems = [];
foreach ($expected_cols as $t => $cols) {
    if (empty($tables[$t])) continue;
    foreach ($cols as $c) {
        try { $pdo->query("SELECT `$c` FROM `$t` LIMIT 1"); } catch (Throwable $e) { $col_problems[] = "$t.$c"; }
    }
}
$staff = [];
try { $staff = $pdo->query("SELECT id, username, email, role FROM admins")->fetchAll(); } catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup check</title>
<style>body{font-family:sans-serif;max-width:720px;margin:30px auto;padding:0 16px}.ok{color:#15803d}.bad{color:#b91c1c}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:6px 10px}button{padding:10px 18px;font-size:15px;cursor:pointer}</style></head>
<body>
<h2>Setup check</h2>
<p class="ok">Database connection: OK (<?= e(defined('DB_NAME') ? DB_NAME : 'db') ?>)</p>
<?php if ($msg): ?><p><strong><?= e($msg) ?></strong></p><?php endif; ?>
<h3>Tables</h3>
<ul><?php foreach ($tables as $t => $okk): ?><li class="<?= $okk ? 'ok' : 'bad' ?>"><?= e($t) ?>: <?= $okk ? 'found' : 'MISSING — import restaurant_db.sql again' ?></li><?php endforeach; ?></ul>
<h3>Columns</h3>
<?php if ($col_problems): ?><p class="bad">Missing columns: <?= e(implode(', ', $col_problems)) ?> — this database is from an older version. Import database/restaurant_db.sql (it adds them), or Drop restaurant_db and import again.</p>
<?php else: ?><p class="ok">All required columns found.</p><?php endif; ?>
<p class="<?= session_id() !== '' ? 'ok' : 'bad' ?>">PHP sessions: <?= session_id() !== '' ? 'working' : 'NOT working' ?></p>
<h3>Staff accounts</h3>
<table><tr><th>id</th><th>username</th><th>email</th><th>role</th></tr>
<?php foreach ($staff as $s): ?><tr><td><?= (int)$s['id'] ?></td><td><?= e($s['username']) ?></td><td><?= e($s['email']) ?></td><td><?= e($s['role'] === '' ? '(empty!)' : $s['role']) ?></td></tr><?php endforeach; ?>
<?php if (!$staff): ?><tr><td colspan="4">none</td></tr><?php endif; ?></table>
<form method="POST" style="margin-top:20px"><?= csrf_field() ?>
<button type="submit">Reset admin + chef passwords</button></form>
<p style="color:#b45309">Delete <code>setup-check.php</code> when finished.</p>
</body></html>
