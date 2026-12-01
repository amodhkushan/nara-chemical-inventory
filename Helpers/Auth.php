<?php
namespace Inventory\Helpers;

use Inventory\Config\Settings;

/**
 * Reads the signed-in user from the shared auth-service session (same flat keys the LIMS uses:
 * user_id, fullname, username, email, role, logged_in) and answers the two permission-level questions.
 */
class Auth
{
    /** @return array{id:int,name:string,username:string,email:string,role:string,initials:string}|null */
    public static function user(): ?array
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['logged_in'] ?? false) !== true) return null;
        $name = (string) ($_SESSION['fullname'] ?? ('User #' . (int) $_SESSION['user_id']));
        return [
            'id'       => (int) $_SESSION['user_id'],
            'name'     => $name,
            'username' => (string) ($_SESSION['username'] ?? ''),
            'email'    => (string) ($_SESSION['email'] ?? ''),
            'role'     => (string) ($_SESSION['role'] ?? ''),
            'initials' => self::initials($name),
        ];
    }

    /** $level: 'write' | 'manage' */
    public static function can(string $level): bool
    {
        $u = self::user();
        if (!$u) return false;
        $allowed = array_map('strtolower', Settings::get("roles.$level", []));
        return in_array(strtolower($u['role']), $allowed, true);
    }

    private static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $i = '';
        foreach (array_slice($parts, 0, 2) as $p) $i .= mb_strtoupper(mb_substr($p, 0, 1));
        return $i ?: '?';
    }
}
