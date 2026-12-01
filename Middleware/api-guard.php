<?php
/**
 * The preamble every controller repeats (session timeout -> auth -> JSON headers -> error handler -> CSRF),
 * kept in one function so each Controllers/*.php stays focused on its actions.
 *
 *   inventoryApiGuard();                  // session, active system, rate limit, CSRF on POST
 *   inventoryApiRequireLevel('write');   // 403 JSON unless the user has the permission level (write | manage)
 *   inventoryAudit([...]);                // writes the service's audit list to Nara\Core\AuditLogger (after commit)
 *
 * NOTE: the inventory container ships only packages/core-auth + apps/inventory, so this file must not rely on
 * sendJsonResponse() (it lives in apps/lims/Helpers/Functions.php). inventoryJson() replaces it.
 */

use Inventory\Helpers\Auth;

function inventoryJson(array $data, int $httpCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function inventoryApiGuard(): void
{
    if (defined('VENDOR_AUTOLOAD') && file_exists(VENDOR_AUTOLOAD)) {
        require_once VENDOR_AUTOLOAD;
    }

    require_once SESSION_HELPER_FILE;
    checkSessionTimeout(true);
    require_once API_SECURITY_FILE;          // apiRateLimit()

    header('Content-Type: application/json');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');           // API answers (stock, users, reports) must never be kept in a cache

    if (empty($_SESSION['user_id']) || ($_SESSION['logged_in'] ?? false) !== true) {
        inventorySecurityLog('unauthenticated_api_call');
        inventoryJson(['status' => 'error', 'message' => 'Unauthorized. Please log in.'], 401);
    }
    // A session signed in to another system (e.g. LIMS) must not be able to call these endpoints.
    if (($_SESSION['active_system'] ?? '') !== INVENTORY_SYSTEM_ID) {
        inventorySecurityLog('wrong_system', ['active_system' => $_SESSION['active_system'] ?? null]);
        inventoryJson(['status' => 'error', 'message' => 'Access denied. Select the Chemical Inventory system first.', 'code' => 'wrong_system'], 403);
    }
    if (function_exists('apiRateLimit')) {
        apiRateLimit((int) \Inventory\Config\Settings::get('security.rate_limit', 300),
                     (int) \Inventory\Config\Settings::get('security.rate_window', 60));
    }

    set_error_handler(function ($errno, $errstr, $errfile, $errline) {
        if (!(error_reporting() & $errno)) return false;
        error_log("[inventory] PHP error: $errstr in $errfile:$errline");
        inventoryJson(['status' => 'error', 'message' => 'An internal PHP error occurred.']);
    });

    // CSRF validation for POST requests
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
            inventorySecurityLog('csrf_failed', ['action' => is_string($_POST['action'] ?? null) ? substr($_POST['action'], 0, 40) : null]);
            inventoryJson(['status' => 'error', 'message' => 'Invalid security token']);
        }
    }
}

/**
 * Message for the generic catch-all of the controllers. A database that was created from an older setup file (missing
 * columns / tables) gets a clear instruction instead of "An internal error occurred."; the real error is in the PHP log.
 */
function inventoryErrorMessage(\Throwable $e): string
{
    if ($e instanceof \mysqli_sql_exception && in_array((int) $e->getCode(), [1054, 1146], true)) {   // unknown column / missing table
        return 'The database is out of date for this version of the app. Run the newest SQL from the database folder '
             . '(database/migrations, or re-import the setup file) and reload the page.';
    }
    return 'An internal error occurred.';
}

function inventoryApiRequireLevel(string $level): void
{
    if (!Auth::can($level)) {
        inventorySecurityLog('forbidden_action', ['level' => $level, 'action' => is_string($_POST['action'] ?? null) ? substr($_POST['action'], 0, 40) : null]);
        inventoryJson(['status' => 'error', 'message' => 'You do not have permission to do that.', 'code' => 'forbidden'], 403);
    }
}

function inventoryAudit(array $entries): void
{
    foreach ($entries as [$action, $table, $id, $details]) {
        try { \Nara\Core\AuditLogger::log(strtolower($action), $table, (int) $id, null, ['details' => $details]); }
        catch (\Throwable $e) { error_log('[Audit] ' . $e->getMessage()); }
    }
}
