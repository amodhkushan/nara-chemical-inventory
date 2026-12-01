<?php
/**
 * Small security helpers shared by the app shell (public/index.php), the API guard and the middleware.
 * Plain functions (no namespace), loaded once from Config/paths.php.
 */

/** One line per security-relevant event in the PHP error log:  [inventory-security] csrf_failed {"user_id":7,...} */
if (!function_exists('inventorySecurityLog')) {
    function inventorySecurityLog(string $event, array $context = []): void
    {
        $context = array_merge([
            'user_id' => $_SESSION['user_id'] ?? null,
            'role'    => $_SESSION['role'] ?? null,
            'ip'      => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'uri'     => strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?'),
        ], $context);
        // keep the log line a single line, whatever the (client-controlled) values contain
        $json = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        error_log('[inventory-security] ' . $event . ' ' . str_replace(["\r", "\n"], ' ', (string) $json));
    }
}

/**
 * A query-string value as a plain string. ?page[]=x (an array) or an over-long value can no longer reach
 * array keys / htmlspecialchars() and raise a TypeError; the default is used instead.
 */
if (!function_exists('inventoryQueryString')) {
    function inventoryQueryString(string $key, string $default = '', int $maxLength = 64): string
    {
        $v = $_GET[$key] ?? null;
        if (!is_string($v) || $v === '') return $default;
        return substr($v, 0, $maxLength);
    }
}

/**
 * Sliding-window rate limit. Returns true while the caller is under the limit (and records the hit),
 * false once $max hits were made in the last $windowSeconds. Counters live in small files in the system temp
 * folder, keyed by user + IP. If the folder cannot be used the limiter fails OPEN, so it can never lock people out.
 */
if (!function_exists('inventoryRateLimitHit')) {
    function inventoryRateLimitHit(string $key, int $max, int $windowSeconds, ?string $dir = null): bool
    {
        $dir = $dir ?? (sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'inventory-ratelimit');
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return true;

        $fp = @fopen($dir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json', 'c+');
        if (!$fp) return true;
        flock($fp, LOCK_EX);

        $now  = time();
        $hits = json_decode((string) stream_get_contents($fp), true);
        $hits = is_array($hits) ? array_values(array_filter($hits, fn($t) => is_int($t) && $t > $now - $windowSeconds)) : [];

        $allowed = count($hits) < $max;
        if ($allowed) $hits[] = $now;

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($hits));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        // tidy up counters nobody has touched for a while (1 request in 200)
        if (random_int(1, 200) === 1) {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $f) {
                if (@filemtime($f) < $now - max(3600, $windowSeconds * 2)) @unlink($f);
            }
        }
        return $allowed;
    }
}
