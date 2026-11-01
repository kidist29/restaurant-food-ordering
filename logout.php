<?php
require_once __DIR__ . '/config/config.php';

unset($_SESSION['user_id']);
// Preserve the cart across logout, but clear identity-related session data
session_regenerate_id(true);

set_flash('success', 'You have been logged out.');
redirect('/index.php');
