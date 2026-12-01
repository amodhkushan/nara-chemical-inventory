<?php
define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    foreach (['Config', 'Models', 'Services', 'Controllers', 'Middleware', 'Helpers'] as $dir) {
        $file = APP_ROOT . "/$dir/$class.php";
        if (is_file($file)) { require_once $file; return; }
    }
});

require_once APP_ROOT . '/Helpers/functions.php';

date_default_timezone_set(config('app.timezone', 'Asia/Colombo'));
if (config('app.debug')) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else                     { ini_set('display_errors', '0'); }
