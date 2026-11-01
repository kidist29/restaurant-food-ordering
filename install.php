<?php
/**
 * One-click installer (localhost only). Builds the database with PHP and
 * shows any SQL error in plain text. DELETE this file when finished.
 * Open: http://localhost/restaurant-food-ordering/install.php
 */
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($ip, ['127.0.0.1', '::1'], true)) { http_response_code(403); die('Localhost only.'); }

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** Split SQL into statements, respecting quotes and comments. */
function split_sql($sql) {
    $out = []; $cur = ''; $q = ''; $n = strlen($sql);
    for ($i = 0; $i < $n; $i++) {
        $c = $sql[$i];
        if ($q !== '') {
            $cur .= $c;
            if ($c === '\\' && $i + 1 < $n) { $cur .= $sql[++$i]; continue; }
            if ($c === $q) {
                if ($i + 1 < $n && $sql[$i + 1] === $q) { $cur .= $sql[++$i]; continue; }
                $q = '';
            }
            continue;
        }
        if ($c === "'" || $c === '"' || $c === '`') { $q = $c; $cur .= $c; continue; }
        if ($c === '-' && substr($sql, $i, 2) === '--') { while ($i < $n && $sql[$i] !== "\n") $i++; $cur .= "\n"; continue; }
        if ($c === ';') { if (trim($cur) !== '') $out[] = trim($cur); $cur = ''; continue; }
        $cur .= $c;
    }
    if (trim($cur) !== '') $out[] = trim($cur);
    return $out;
}

$log = []; $done = false; $fatal = '';
$host = $_POST['host'] ?? 'localhost'; $user = $_POST['user'] ?? 'root'; $pass = $_POST['pass'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true,
        ]);
        $log[] = ['ok', 'Connected to MySQL.'];
        if (!empty($_POST['fresh'])) {
            $pdo->exec("DROP DATABASE IF EXISTS restaurant_db");
            $log[] = ['ok', 'Old restaurant_db deleted (fresh start).'];
        }
        $sql = file_get_contents(__DIR__ . '/database/restaurant_db.sql');
        if ($sql === false) throw new RuntimeException('database/restaurant_db.sql not found.');
        $stmts = split_sql($sql);
        $failed = 0;
        foreach ($stmts as $i => $st) {
            try { $pdo->exec($st); }
            catch (Throwable $e) { $failed++; $log[] = ['bad', 'Statement ' . ($i + 1) . ' failed: ' . $e->getMessage() . ' — ' . substr(preg_replace('/\s+/', ' ', $st), 0, 90)]; }
        }
        $log[] = [$failed ? 'bad' : 'ok', count($stmts) . ' SQL statements run, ' . $failed . ' failed.'];

        // Make sure staff passwords are correct, then verify them.
        $pdo->exec("USE restaurant_db");
        foreach ([['admin', 'Admin@123', 'System Administrator', 'admin@goldenfork.com', 'super_admin'], ['chef', 'Chef@123', 'Head Chef', 'chef@goldenfork.com', 'chef']] as [$u, $p, $name, $mail, $role]) {
            $hash = password_hash($p, PASSWORD_DEFAULT);
            $st = $pdo->prepare("SELECT id FROM admins WHERE username = ?"); $st->execute([$u]); $id = $st->fetchColumn();
            if ($id) $pdo->prepare("UPDATE admins SET password = ?, role = ?, email = ? WHERE id = ?")->execute([$hash, $role, $mail, $id]);
            else $pdo->prepare("INSERT INTO admins (full_name, username, email, password, role) VALUES (?,?,?,?,?)")->execute([$name, $u, $mail, $hash, $role]);
            $st = $pdo->prepare("SELECT password FROM admins WHERE username = ?"); $st->execute([$u]);
            $okv = password_verify($p, (string)$st->fetchColumn());
            $log[] = [$okv ? 'ok' : 'bad', "Login check for $u / $p: " . ($okv ? 'PASSED' : 'FAILED')];
        }
        foreach (['users','admins','categories','foods','addresses','orders','order_status_history','order_items','payments','coupons','reviews','favorites','contacts'] as $t) {
            try { $c = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn(); $log[] = ['ok', "Table $t: OK ($c rows)"]; }
            catch (Throwable $e) { $log[] = ['bad', "Table $t: MISSING"]; }
        }
        $done = true;
    } catch (Throwable $e) { $fatal = $e->getMessage(); }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Installer</title>
<style>body{font-family:sans-serif;max-width:760px;margin:30px auto;padding:0 16px}.ok{color:#15803d}.bad{color:#b91c1c;font-weight:600}input{padding:8px;margin:4px 0}button{padding:12px 20px;font-size:15px;cursor:pointer}li{margin:3px 0}</style></head><body>
<h2>Golden Fork installer</h2>
<?php if ($fatal): ?><p class="bad">Could not finish: <?= h($fatal) ?></p><p>Check that MySQL is started in XAMPP and the user/password below are right.</p><?php endif; ?>
<?php if ($log): ?><ul><?php foreach ($log as [$k, $m]): ?><li class="<?= $k ?>"><?= h($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($done): ?><p><strong>Next:</strong> open <a href="admin/login.php">admin/login.php</a> and log in with <code>admin</code> / <code>Admin@123</code> or <code>chef</code> / <code>Chef@123</code>. Then <strong>delete install.php and setup-check.php</strong>.</p><?php endif; ?>
<form method="POST">
<p>MySQL host <input name="host" value="<?= h($host) ?>"> user <input name="user" value="<?= h($user) ?>"> password <input name="pass" type="password" value=""> (XAMPP default: root, empty)</p>
<p><label><input type="checkbox" name="fresh" value="1" checked> Start fresh: delete the old <code>restaurant_db</code> first (recommended; removes its data)</label></p>
<button type="submit">Install database</button></form>
<p style="color:#b45309">Make sure <code>config/database.php</code> uses the same host/user/password.</p>
</body></html>
