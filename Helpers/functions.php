<?php
/* ---------- config / urls ---------- */
function config(string $key, $default = null)
{
    static $cfg = null;
    $cfg ??= require APP_ROOT . '/Config/config.php';
    $v = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) return $default;
        $v = $v[$part];
    }
    return $v;
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function base_path(): string
{
    $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return $d === '/' || $d === '.' ? '' : rtrim($d, '/');
}
function url(string $path = ''): string  { return base_path() . '/' . ltrim($path, '/'); }
function asset(string $p): string        { return url('public/assets/' . ltrim($p, '/')); }
function redirect(string $path): void    { header('Location: ' . url($path)); exit; }

/* ---------- flash + old input + CSRF ---------- */
function flash(string $type, string $msg): void { $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg]; }
function flashes(): array { $f = $_SESSION['_flash'] ?? []; unset($_SESSION['_flash']); return $f; }
function remember_input(array $post): void { $_SESSION['_old'] = $post; }
function old(string $key, $default = '')
{
    static $old = null;
    if ($old === null) { $old = $_SESSION['_old'] ?? []; unset($_SESSION['_old']); }
    return $old[$key] ?? $default;
}
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $sessionToken = (string) ($_SESSION['_csrf'] ?? '');
    $postedToken  = (string) ($_POST['_csrf'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {   // empty must never match empty
        http_response_code(419);
        exit('Your session expired or the form token is invalid. Go back, refresh the page and try again.');
    }
}

/* ---------- numbers & dates ---------- */
/** Quantities are handled as integer hundredths ("cents") to avoid float drift. */
function parse_cents($s): ?int
{
    $s = trim((string)$s);
    if (!preg_match('/^\d+(\.\d{1,2})?$/', $s)) return null;
    return (int) round(((float)$s) * 100);
}
function cents_to_dec(int $c): string { return number_format($c / 100, 2, '.', ''); }
function to_cents($dec): int          { return (int) round(((float)$dec) * 100); }
function fmt_qty($n): string
{
    $s = rtrim(rtrim(number_format((float)$n, 2, '.', ','), '0'), '.');
    return $s === '' ? '0' : $s;
}
function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}
function fmt_date(?string $d, string $fmt = 'd M Y'): string { return $d ? date($fmt, strtotime($d)) : '—'; }
function today(): string { return date('Y-m-d'); }

function days_until(?string $date): ?int
{
    if (!$date) return null;
    return (int) floor((strtotime($date) - strtotime(today())) / 86400);
}
/** none | expired | soon | ok */
function expiry_state(?string $date): string
{
    $d = days_until($date);
    if ($d === null) return 'none';
    if ($d < 0) return 'expired';
    if ($d <= (int) config('app.expiry_warning_days', 30)) return 'soon';
    return 'ok';
}
/** low (at/below threshold) | out (nothing left) | ok */
function stock_state(float $balance, float $threshold): string
{
    if ($threshold > 0 && $balance <= $threshold) return 'low';
    if ($balance <= 0) return 'out';
    return 'ok';
}

/* ---------- list-header sort link ---------- */
function sort_link(string $key, string $label, string $current, array $params): string
{
    $next = ($current === $key . '_asc') ? '_desc' : '_asc';
    $params['sort'] = $key . $next;
    $icon = 'fa-sort';
    if ($current === $key . '_asc')  $icon = 'fa-sort-up';
    if ($current === $key . '_desc') $icon = 'fa-sort-down';
    $href = e('?' . http_build_query($params));
    return "<a href=\"$href\" class=\"text-decoration-none text-reset\">" . e($label) . " <i class=\"fas $icon\"></i></a>";
}
