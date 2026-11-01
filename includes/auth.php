<?php
/**
 * Authentication helpers for customers (users) and admins.
 */

/** ---------- CUSTOMER AUTH ---------- */

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function current_user(PDO $pdo) {
    if (!is_logged_in()) return null;
    static $cached = null;
    if ($cached !== null) return $cached;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch();
    return $cached;
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        redirect('/login.php');
    }
}

/** ---------- ADMIN AUTH ---------- */

function is_admin_logged_in() {
    return !empty($_SESSION['admin_id']);
}

function current_admin(PDO $pdo) {
    if (!is_admin_logged_in()) return null;
    static $cached = null;
    if ($cached !== null) return $cached;
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $cached = $stmt->fetch();
    return $cached;
}

/** Role of the logged-in staff member: super_admin | admin | chef | null */
function admin_role(PDO $pdo) {
    $a = current_admin($pdo);
    return $a ? $a['role'] : null;
}

/**
 * Server-side staff gate. Every admin page calls this (directly or through
 * admin-header.php). Chefs may ONLY use the kitchen page.
 */
function require_admin_login() {
    global $pdo;
    if (!is_admin_logged_in()) {
        redirect('/admin/login.php');
    }
    $a = current_admin($pdo);
    if (!$a) {                       // staff account was removed
        unset($_SESSION['admin_id']);
        redirect('/admin/login.php');
    }
    if ($a['role'] === 'chef') {
        $page = basename($_SERVER['SCRIPT_NAME']);
        if (!in_array($page, ['chef.php', 'logout.php'], true)) {
            redirect('/admin/chef.php');
        }
    }
}

/** Pages that only admin / super_admin may use (chef is rejected). */
function require_admin_role() {
    global $pdo;
    require_admin_login();
    if (!in_array(admin_role($pdo), ['admin', 'super_admin'], true)) {
        http_response_code(403);
        die('Access denied.');
    }
}

/** Kitchen page: chef, admin and super_admin. */
function require_chef_login() {
    require_admin_login();
}
