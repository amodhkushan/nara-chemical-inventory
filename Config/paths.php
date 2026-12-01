<?php
/**
 * STANDALONE build - path constants + autoloader for running the Inventory app on its own (localhost), without the NARA platform.
 *
 * It defines the INVENTORY_* constants the platform's bootstrap-paths.php would define, and points the shared platform
 * entry points (session helper, database, audit logger ...) at the stand-ins in Config/standalone/platform.php.
 * Every entry point (public/index.php and every Controllers/*.php) includes this file first.
 */
define('INVENTORY_ROOT',        dirname(__DIR__));
define('INVENTORY_PUBLIC',      INVENTORY_ROOT . '/public');
define('INVENTORY_CONFIG',      INVENTORY_ROOT . '/Config');
define('INVENTORY_CONTROLLERS', INVENTORY_ROOT . '/Controllers');
define('INVENTORY_HELPERS',     INVENTORY_ROOT . '/Helpers');
define('INVENTORY_MIDDLEWARE',  INVENTORY_ROOT . '/Middleware');
define('INVENTORY_MODELS',      INVENTORY_ROOT . '/Models');
define('INVENTORY_SERVICES',    INVENTORY_ROOT . '/Services');
define('INVENTORY_TEMPLATES',   INVENTORY_ROOT . '/Templates');
define('INVENTORY_VIEWS',       INVENTORY_ROOT . '/Views');
define('INVENTORY_ENTRY_URL',   '/inventory');       // app shell:  /inventory?page=dashboard
define('INVENTORY_SYSTEM_ID',   'inventory');        // $_SESSION['active_system']
define('INVENTORY_STANDALONE',  true);

// shared platform entry points -> local stand-ins
define('VENDOR_AUTOLOAD',     INVENTORY_ROOT . '/vendor/autoload.php');   // not used standalone
define('SESSION_HELPER_FILE', INVENTORY_CONFIG . '/standalone/platform.php');
define('API_SECURITY_FILE',   INVENTORY_CONFIG . '/standalone/platform.php');
define('DATABASE_FILE',       INVENTORY_CONFIG . '/standalone/platform.php');

// Inventory\Config|Controllers|Helpers|Models|Services\*  (no Composer needed)
spl_autoload_register(function (string $class): void {
    $prefix = 'Inventory\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $file = INVENTORY_ROOT . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require_once $file;
});

// Never print PHP errors into pages / JSON replies (they leak paths and break the AJAX answers); they go to the PHP log instead.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once INVENTORY_HELPERS . '/Security.php';   // inventorySecurityLog(), inventoryQueryString(), inventoryRateLimitHit()
require_once SESSION_HELPER_FILE;   // Nara\Core stand-ins + checkSessionTimeout() + apiRateLimit()

date_default_timezone_set(\Inventory\Config\Settings::get('app.timezone', 'Asia/Colombo'));
