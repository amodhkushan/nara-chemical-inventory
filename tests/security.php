<?php
/**
 * Security checks - no database needed:      php tests/security.php
 * Covers the rate limiter, the query-string helper, the .htaccess rules and (through PHP's built-in server) that the
 * dev router only serves what it should.
 */
require dirname(__DIR__) . '/Config/paths.php';

$pass = $fail = 0;
function check(string $name, bool $ok): void { global $pass, $fail; $ok ? $pass++ : $fail++; echo ($ok ? '  PASS ' : '  FAIL ') . $name . PHP_EOL; }

echo "Rate limiter\n";
$dir = sys_get_temp_dir() . '/inventory-ratelimit-test-' . bin2hex(random_bytes(4));
check('first 3 hits allowed',        inventoryRateLimitHit('u1', 3, 60, $dir) && inventoryRateLimitHit('u1', 3, 60, $dir) && inventoryRateLimitHit('u1', 3, 60, $dir));
check('4th hit blocked',             !inventoryRateLimitHit('u1', 3, 60, $dir));
check('another user is unaffected',  inventoryRateLimitHit('u2', 3, 60, $dir));
inventoryRateLimitHit('w', 1, 1, $dir); $blocked = !inventoryRateLimitHit('w', 1, 1, $dir); sleep(2);
check('blocked, then allowed again after the window', $blocked && inventoryRateLimitHit('w', 1, 1, $dir));
check('fails open when the folder is unusable', inventoryRateLimitHit('x', 1, 60, '/proc/definitely/not/writable'));
array_map('unlink', glob($dir . '/*.json') ?: []); @rmdir($dir);

echo "Query-string helper\n";
$_GET = ['page' => ['x'], 'ok' => 'receive', 'long' => str_repeat('a', 500)];
check('array value -> default (no TypeError later)', inventoryQueryString('page', 'dashboard') === 'dashboard');
check('plain value passes through',                  inventoryQueryString('ok', 'dashboard') === 'receive');
check('missing key -> default',                      inventoryQueryString('nope', 'dashboard') === 'dashboard');
check('over-long value is cut to 64',                strlen(inventoryQueryString('long')) === 64);

echo ".htaccess\n";
$ht = (string) @file_get_contents(dirname(__DIR__) . '/.htaccess');
check('directory listing off',                 strpos($ht, 'Options -Indexes') !== false);
foreach (['Config', 'Models', 'Views', 'Middleware', 'Services', 'Helpers', 'database', 'tests'] as $d) check("blocks $d/", strpos($ht, $d) !== false);
check('denies .sql / .md / .env / .log',       (bool) preg_match('/FilesMatch[^\n]*env[^\n]*sql[^\n]*md|FilesMatch[^\n]*sql/', $ht));

echo "Dev router (built-in server)\n";
$port = random_int(20000, 40000);
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", dirname(__DIR__) . '/tests/router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, dirname(__DIR__));
for ($i = 0; $i < 30 && !@fsockopen('127.0.0.1', $port); $i++) usleep(100000);
function status(string $path, string $method = 'GET'): int {
    global $port;
    @file_get_contents("http://127.0.0.1:$port$path", false, stream_context_create(['http' => ['method' => $method, 'ignore_errors' => true, 'content' => $method === 'POST' ? 'action=fetchAll' : '', 'header' => 'Content-Type: application/x-www-form-urlencoded']]));
    return (int) (explode(' ', $http_response_header[0] ?? 'HTTP/1.1 0')[1] ?? 0);
}
check('Config/config.php is not served',        status('/apps/inventory/Config/config.php') === 403);
check('database/*.sql is not served',           status('/apps/inventory/database/local_setup.sql') === 403);
check('README.md is not served',                status('/apps/inventory/README.md') === 403);
check('Views/*.php cannot be run from the URL', status('/apps/inventory/Views/sidebar.php') === 403);
check('tests/*.php cannot be run from the URL', status('/apps/inventory/tests/smoke.php') === 403);
check('path traversal is refused',              in_array(status('/apps/inventory/public/assets/../../Config/config.php'), [403, 404], true));
check('CSS assets are still served',            status('/apps/inventory/public/assets/css/inventory.css') === 200);
check('vendor assets are still served',         status('/public/vendor/bootstrap/bootstrap.min.css') === 200);
check('API without a session -> 401',           status('/apps/inventory/Controllers/InventoryController.php', 'POST') === 401);
check('dev sign-in is off unless INVENTORY_DEV_LOGIN=1', status('/dev-login?role=Admin') !== 302);
proc_terminate($proc);

echo PHP_EOL . "$pass passed, $fail failed" . PHP_EOL;
exit($fail ? 1 : 0);
