<?php
/**
 * STAND-INS for the shared NARA platform, so the Inventory app can run on its own on localhost.
 *
 * Only the platform surface this app actually uses is implemented, with the same names and arguments as
 * packages/core-auth in the platform repository. Inside the platform the real classes are used instead
 * (use the platform drop-in package, not this build).
 */

namespace Nara\Core {

    class SessionManager
    {
        public static function start(): void
        {
            if (session_status() === PHP_SESSION_ACTIVE) return;
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            // only accept session ids the server issued, and only from the cookie (never from the URL)
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_trans_sid', '0');
            session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
            session_start();
        }
    }

    class SecurityHeaders
    {
        private static ?string $nonce = null;

        public static function nonce(): string
        {
            return self::$nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        }

        public static function send(): void
        {
            if (headers_sent()) return;
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Content-Type-Options: nosniff');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
            // Scripts: same-origin files + the page's own nonce'd inline scripts only (the app has no inline handlers, eval or
            // third-party hosts). Styles keep 'unsafe-inline' because the pages use style="" attributes.
            header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-" . self::nonce() . "'; "
                 . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; "
                 . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                header('Strict-Transport-Security: max-age=31536000');
            }
        }
    }

    class Systems
    {
        private const ALL = ['inventory' => ['name' => 'Chemical Inventory'], 'lims' => ['name' => 'Microbiology LIMS']];

        public static function authBaseUrl(): string { return ''; }
        public static function loginUrl(): string    { return '/login'; }
        public static function get(string $id): ?array { return self::ALL[$id] ?? null; }
        public static function entryUrl(string $id): string { return '/' . ltrim($id, '/'); }
    }

    class ClientSecurity
    {
        /** Only a change that involves a PUBLIC address is suspicious (private bridge/proxy hops are tolerated). */
        public static function isSuspiciousIpChange(?string $old, ?string $new): bool
        {
            if ($old === $new) return false;
            $isPublic = fn(?string $ip) => $ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
            return $isPublic($old) || $isPublic($new);
        }
    }

    /** The inventory database from Config/config.php ('db'). */
    class Database
    {
        private static ?\mysqli $conn = null;

        public function connect()
        {
            if (self::$conn instanceof \mysqli) return self::$conn;
            $c = \Inventory\Config\Settings::get('db');
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $m = new \mysqli($c['host'], $c['username'], $c['password'], $c['database'], (int) $c['port']);
            $m->set_charset('utf8mb4');
            return self::$conn = $m;
        }
    }

    /** No central user directory standalone: UserDirectory falls back to the signed-in user (names typed by hand). */
    class IdentityDatabase
    {
        public function connect()
        {
            throw new \RuntimeException('identity_db is not available in the standalone build');
        }
    }

    /** Standalone audit trail: the audit_logs table of this database (the platform writes to identity_db.audit_log). */
    class AuditLogger
    {
        public static function created(string $entityType, $id, ?array $new = null): void { self::write('create', $entityType, $id, null, $new); }
        public static function updated(string $entityType, $id, ?array $old = null, ?array $new = null): void { self::write('update', $entityType, $id, $old, $new); }
        public static function deleted(string $entityType, $id, ?array $old = null): void { self::write('delete', $entityType, $id, $old, null); }
        public static function log(string $action, string $entityType, $id, ?array $old = null, ?array $new = null): void { self::write($action, $entityType, $id, $old, $new); }

        private static function write(string $action, string $table, $id, ?array $old, ?array $new): void
        {
            $conn = (new Database())->connect();
            $uid  = (int) ($_SESSION['user_id'] ?? 0);
            $rid  = (int) $id;
            $json = json_encode(['old' => $old, 'new' => $new], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $st = $conn->prepare('INSERT INTO audit_logs (user_id, action_type, table_affected, record_id, details) VALUES (?, ?, ?, ?, ?)');
            $st->bind_param('issis', $uid, $action, $table, $rid, $json);
            $st->execute();
        }
    }
}

namespace {

    /** Idle timeout (30 min). $isAjax = true answers with JSON (same shape as the platform) instead of redirecting. */
    function checkSessionTimeout(bool $isAjax = false): void
    {
        $limit = 1800;
        if (session_status() === PHP_SESSION_NONE) \Nara\Core\SessionManager::start();
        if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $limit) {
            $_SESSION = [];
            session_destroy();
            if ($isAjax) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Your session has expired. Please sign in again.', 'timeout' => true]);
                exit;
            }
            header('Location: ' . \Nara\Core\Systems::loginUrl() . '?timeout=1');
            exit;
        }
    }

    /**
     * Rate limit per signed-in user + IP (stand-in for the platform's apiRateLimit()).
     * Answers 429 JSON in the same shape as the other API errors.
     */
    function apiRateLimit(int $max = 60, int $windowSeconds = 60): void
    {
        $key = ($_SESSION['user_id'] ?? '0') . '|' . ($_SERVER['REMOTE_ADDR'] ?? '');
        if (inventoryRateLimitHit($key, $max, $windowSeconds)) return;

        inventorySecurityLog('rate_limited', ['max' => $max, 'window' => $windowSeconds]);
        while (ob_get_level() > 0) ob_end_clean();
        http_response_code(429);
        header('Retry-After: ' . $windowSeconds);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'success' => false, 'code' => 'rate_limited',
                          'message' => 'Too many requests. Please wait a moment and try again.']);
        exit;
    }
}
