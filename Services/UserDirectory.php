<?php
namespace Inventory\Services;

use Nara\Core\IdentityDatabase;

/**
 * receipts.received_by_user_id / usage_transactions.issued_by_user_id / issued_to_user_id store identity_db user ids (no FK, no users table here).
 * This class turns ids into names and offers the "received by / used by" picker, reading identity_db through the
 * platform's IdentityDatabase (identity_app has SELECT on users + system_access).
 */
class UserDirectory
{
    private static function identity(): ?\mysqli
    {
        try { return (new IdentityDatabase())->connect(); }
        catch (\Throwable $e) { error_log('[inventory] identity_db unavailable: ' . $e->getMessage()); return null; }
    }

    /** [id => name] of active users who have access to the inventory system. Empty when identity_db is unavailable. */
    public static function options(\mysqli $conn = null): array
    {
        $id = self::identity();
        if (!$id) return [];
        try {
            $lab = INVENTORY_SYSTEM_ID;
            $st = $id->prepare("SELECT u.user_id AS id, u.fullname AS name FROM users u
                                  JOIN system_access sa ON sa.user_id = u.user_id AND sa.lab_code = ?
                                 WHERE u.status = 'active' AND u.is_deleted = 0 ORDER BY u.fullname");
            $st->bind_param('s', $lab);
            $st->execute();
            return array_column($st->get_result()->fetch_all(MYSQLI_ASSOC), 'name', 'id');
        } catch (\Throwable $e) { error_log('[inventory] user list failed: ' . $e->getMessage()); return []; }
    }

    /** [id => display name] for the given ids; unknown ids become "User #id". */
    public static function names(\mysqli $conn = null, array $ids = []): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($ids, fn($v) => $v !== null && $v !== ''))));
        $out = [];
        foreach ($ids as $uid) $out[$uid] = 'User #' . $uid;
        if (!$ids) return $out;

        if ($id = self::identity()) {
            try {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $st = $id->prepare("SELECT user_id, fullname FROM users WHERE user_id IN ($in)");
                $st->bind_param(str_repeat('i', count($ids)), ...$ids);
                $st->execute();
                foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $out[(int) $r['user_id']] = $r['fullname'];
            } catch (\Throwable $e) { error_log('[inventory] name lookup failed: ' . $e->getMessage()); }
        }
        $meId = (int) ($_SESSION['user_id'] ?? 0);
        if ($meId && isset($out[$meId]) && $out[$meId] === 'User #' . $meId) $out[$meId] = (string) ($_SESSION['fullname'] ?? $out[$meId]);
        return $out;
    }

    /** Honour a submitted user id only if it is a user with inventory access; otherwise use the fallback (current user). */
    public static function resolve(\mysqli $conn = null, $requested = null, int $fallback = 0): int
    {
        $opts = self::options();
        $r = (int) $requested;
        return ($opts && isset($opts[$r])) ? $r : $fallback;
    }
}
