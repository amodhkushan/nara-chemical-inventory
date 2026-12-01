<?php
use Inventory\Helpers\Auth;

/**
 * Page Access Control Middleware (include after auth.php).
 * Permission levels are unchanged from the original app:
 *   write  -> receive + record usage
 *   manage -> categories, suppliers, edit chemical
 * Pages not listed here are open to every signed-in user.
 */
$pageLevels = [
    'receive'       => 'write',
    'usage'         => 'write',
    'categories'    => 'manage',
    'suppliers'     => 'manage',
    'chemical-edit' => 'manage',
];

$currentPage = inventoryQueryString('page', 'dashboard');   // always a plain string (never an array)

if (isset($pageLevels[$currentPage]) && !Auth::can($pageLevels[$currentPage])) {
    error_log(sprintf(
        'ACCESS DENIED: user_id=%s, page=%s, role=%s, ip=%s, time=%s',
        $_SESSION['user_id'] ?? 'unknown',
        preg_replace('/[^\w\-]/', '_', $currentPage),
        $_SESSION['role'] ?? 'unknown',
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        date('Y-m-d H:i:s')
    ));

    $_SESSION['access_denied'] = true;
    $_SESSION['access_denied_page'] = $currentPage;
    header('Location: ' . INVENTORY_ENTRY_URL . '?page=dashboard&error=access_denied');
    exit;
}
