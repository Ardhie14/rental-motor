<?php
// config/path.php
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$base_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/RENTAL-MOTOR/";

define('BASE_URL', $base_url);
define('ADMIN_URL', BASE_URL . 'admin/');
define('USER_URL', BASE_URL . 'user/');
define('AUTH_URL', BASE_URL . 'auth/');
?>
