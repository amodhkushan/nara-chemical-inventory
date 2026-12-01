<?php
/**
 * Dev router for PHP's built-in server (standalone build, no Apache needed).  Start it with run-local.bat / run-local.sh:
 *
 *   /inventory?page=dashboard         -> public/index.php          (the app shell)
 *   /apps/inventory/<path>            -> <project>/<path>          (assets + Controllers, like the platform serves them)
 *   /public/vendor/*                  -> <project>/public/vendor/* (bundled Bootstrap, icons, Font Awesome, Choices)
 *   /dev-login?role=Admin&name=Nimal  -> fakes the auth-service session (ONLY while INVENTORY_DEV_LOGIN=1)
 */
$root = dirname(__DIR__);
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$types = ['css' => 'text/css', 'js' => 'application/javascript', 'png' => 'image/png', 'svg' => 'image/svg+xml',
          'woff2' => 'font/woff2', 'woff' => 'font/woff', 'ttf' => 'font/ttf', 'ico' => 'image/x-icon'];

header('X-Content-Type-Options: nosniff');

function dev_page(string $html): void { header('Content-Type: text/html; charset=utf-8'); echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;max-width:640px;margin:3rem auto">' . $html; }

if ($path === '/dev-login' && getenv('INVENTORY_DEV_LOGIN') === '1') {
    // The fake sign-in is for this computer only: refuse anything that is not a loopback connection.
    if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
        http_response_code(403);
        dev_page('<h2>Forbidden</h2><p>The development sign-in only works from this computer (localhost).</p>');
        exit;
    }
    require $root . '/Config/paths.php';
    \Nara\Core\SessionManager::start();
    $roles = ['Admin', 'LabManager', 'LabTechnician', 'Scientist', 'Receptionist'];
    $role = $_GET['role'] ?? 'Admin';
    if (!is_string($role) || !in_array($role, $roles, true)) $role = 'Receptionist';   // unknown role -> least privilege
    $name = $_GET['name'] ?? 'Dev ' . $role;
    $name = is_string($name) ? mb_substr(trim(strip_tags($name)), 0, 60) : 'Dev ' . $role;
    $page = $_GET['page'] ?? 'dashboard';
    session_regenerate_id(true);                                                        // new session id at sign-in (no fixation)
    $_SESSION = [
        'logged_in' => true, 'user_id' => max(1, (int) ($_GET['id'] ?? 7)), 'fullname' => $name !== '' ? $name : 'Dev ' . $role,
        'username' => 'dev', 'email' => 'dev@example.test', 'role' => $role,
        'active_system' => 'inventory', 'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '', 'last_activity' => time(),
        'csrf_token' => bin2hex(random_bytes(32)),
    ];
    header('Location: /inventory?page=' . rawurlencode(is_string($page) ? $page : 'dashboard'));
    exit;
}

if ($path === '/' || $path === '/login' || $path === '/system-select') {
    $links = '';
    foreach (['Admin', 'LabManager', 'LabTechnician', 'Scientist', 'Receptionist'] as $r) $links .= "<li><a href=\"/dev-login?role=$r\">Sign in as $r</a></li>";
    dev_page("<h2>Chemical Inventory - local development</h2><p>There is no real login in the standalone build. Pick a role:</p><ul>$links</ul>"
           . "<p style=\"color:#666\">Admin / LabManager: everything. LabTechnician / Scientist: receive + usage. Receptionist: view only.</p>");
    exit;
}
if ($path === '/logout') {
    require $root . '/Config/paths.php';
    \Nara\Core\SessionManager::start();
    $_SESSION = [];
    session_destroy();
    dev_page('<h2>Signed out</h2><p><a href="/">Sign in again</a></p>');
    exit;
}

if ($path === '/inventory') { chdir($root . '/public'); $_SERVER['SCRIPT_NAME'] = '/inventory'; require $root . '/public/index.php'; return true; }

// Only what the browser really needs is served (like the platform does):
//   - Controllers/<Name>Controller.php  (the AJAX endpoints; each one checks login, role and CSRF itself)
//   - public/assets, public/images and public/vendor: static files only (css, js, images, fonts)
// Config, Models, Views, database/*.sql, README, tests ... are NOT reachable, and no other .php file can be run from the URL.
foreach (['/public/vendor/' => '/public/vendor', '/apps/inventory/' => ''] as $prefix => $base) {
    if (strpos($path, $prefix) !== 0) continue;
    $rel  = $base === '' ? substr($path, strlen($prefix)) : substr($path, 1);
    $isController = (bool) preg_match('#^Controllers/[A-Za-z]+Controller\.php$#', $rel);
    $isStatic     = (bool) preg_match('#^public/(assets|images|vendor)/#', $rel) && isset($types[strtolower(pathinfo($rel, PATHINFO_EXTENSION))]);
    if (!$isController && !$isStatic) { http_response_code(403); echo 'Forbidden'; return true; }
    $file = realpath($root . '/' . $rel);
    if ($file && strpos($file, $root . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
        if ($isController) { chdir(dirname($file)); $_SERVER['SCRIPT_NAME'] = $path; require $file; return true; }
        header('Content-Type: ' . $types[strtolower(pathinfo($file, PATHINFO_EXTENSION))]);
        readfile($file);
        return true;
    }
}
http_response_code(404);
echo 'Not found';
