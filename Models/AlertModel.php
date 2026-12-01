<?php
namespace Inventory\Models;

use Inventory\Config\Settings;

class AlertModel
{
    use QueryHelpers;

    public function open(): array
    {
        return $this->all('SELECT alert_id, chemical_id, receipt_id, alert_type FROM stock_alerts WHERE is_resolved = 0');
    }

    public function raise(int $chemId, ?int $receiptId, string $type): void
    {
        $this->run('INSERT INTO stock_alerts (chemical_id, receipt_id, alert_type) VALUES (?, ?, ?)', [$chemId, $receiptId, $type]);
    }

    public function resolve(array $ids): void
    {
        if (!$ids) return;
        $this->run('UPDATE stock_alerts SET is_resolved = 1 WHERE alert_id IN (' . $this->placeholders($ids) . ')', array_map('intval', array_values($ids)));
    }

    /** What should be alerting right now, straight from live balances. */
    public function desired(): array
    {
        $soon = date('Y-m-d', strtotime('+' . (int) Settings::get('app.expiry_warning_days', 30) . ' days'));
        $today = date('Y-m-d');
        $out = [];
        foreach ($this->all(
            'SELECT c.chemical_id FROM chemicals c JOIN v_chemical_balance vb ON vb.chemical_id = c.chemical_id
              WHERE c.minimum_stock_threshold > 0 AND vb.balance <= c.minimum_stock_threshold') as $r) {
            $out[] = [(int) $r['chemical_id'], null, 'Low Stock'];
        }
        foreach ($this->all(
            'SELECT chemical_id, receipt_id, expiry_date FROM v_receipt_balance
              WHERE balance > 0 AND expiry_date IS NOT NULL AND expiry_date <= ?', [$soon]) as $r) {
            $out[] = [(int) $r['chemical_id'], (int) $r['receipt_id'], $r['expiry_date'] < $today ? 'Expired' : 'Expiring Soon'];
        }
        return $out;
    }
}
