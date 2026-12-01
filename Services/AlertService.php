<?php
namespace Inventory\Services;

use Inventory\Models\AlertModel;

/** Keeps the stock_alerts table in step with live balances / expiry dates. */
class AlertService
{
    public static function syncAll(\mysqli $conn): void
    {
        $alerts = new AlertModel($conn);
        $key = fn(array $a) => $a[0] . '|' . ($a[1] ?? '-') . '|' . $a[2];

        $wanted = [];
        foreach ($alerts->desired() as $d) $wanted[$key($d)] = $d;

        $existing = []; $stale = [];
        foreach ($alerts->open() as $row) {
            $k = $key([(int) $row['chemical_id'], $row['receipt_id'] === null ? null : (int) $row['receipt_id'], $row['alert_type']]);
            if (isset($wanted[$k]) && !isset($existing[$k])) $existing[$k] = true;
            else $stale[] = (int) $row['alert_id'];      // no longer true (or duplicate)
        }
        $alerts->resolve($stale);
        foreach ($wanted as $k => $d) if (!isset($existing[$k])) $alerts->raise($d[0], $d[1], $d[2]);
    }
}
