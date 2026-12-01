<?php

/**
 * Authentication Check Helper (same checks as the LIMS Middleware/auth.php)
 * Include this file at the top of any protected page.
 *
 * - Prevents caching of protected pages
 * - Checks the user is logged in, validates the session timeout
 * - Prevents session hijacking (public-IP change check)
 * - Regenerates the session id periodically
 *
 * @package Inventory
 * @subpackage Middleware
 */

//  PREVENT CACHING OF PROTECTED PAGES
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (session_status() === PHP_SESSION_NONE) {
    \Nara\Core\SessionManager::start();
}

//  CHECK IF USER IS LOGGED IN
if (!isset($_SESSION['user_id']) || !isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ' . \Nara\Core\Systems::loginUrl());
    exit;
}

require_once SESSION_HELPER_FILE;
checkSessionTimeout(false);

//  IP ADDRESS VALIDATION (REMOTE_ADDR only; forwarded headers are client-controlled)
if (isset($_SESSION['ip_address'])) {
    $currentIp = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    if (\Nara\Core\ClientSecurity::isSuspiciousIpChange($_SESSION['ip_address'], $currentIp)) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . \Nara\Core\Systems::loginUrl() . '?security=1');
        exit;
    }
}

//  REGENERATE SESSION ID PERIODICALLY (every 5 minutes)
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

//  UPDATE LAST ACTIVITY
$_SESSION['last_activity'] = time();

//  CSRF TOKEN FOR AJAX (views print it into #csrf_token)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

//  MAKE USER DATA AVAILABLE GLOBALLY
$currentUser = [
    'user_id'  => $_SESSION['user_id'],
    'fullname' => $_SESSION['fullname'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'email'    => $_SESSION['email'] ?? '',
    'role'     => $_SESSION['role'] ?? ''
];

//  GET USER INITIALS FOR DISPLAY
if (!function_exists('getUserInitials')) {
    function getUserInitials($fullname)
    {
        $names = explode(' ', trim($fullname));
        $initials = strtoupper(substr($names[0], 0, 1));
        if (isset($names[1])) {
            $initials .= strtoupper(substr($names[1], 0, 1));
        }
        return $initials;
    }
}

$userInitials = getUserInitials($currentUser['fullname']);
