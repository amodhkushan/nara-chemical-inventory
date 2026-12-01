<?php
namespace Inventory\Models;

class UsageModel
{
    use QueryHelpers;

    public function forChemical(int $chemId): array
    {
        return $this->all(
            'SELECT u.*, r.lot_batch_no, r.chemical_code, mu.abbreviation AS unit, lr.reference_code
               FROM usage_transactions u
               JOIN receipts r ON r.receipt_id = u.receipt_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
          LEFT JOIN laboratory_references lr ON lr.reference_id = u.reference_id
              WHERE r.chemical_id = ?
              ORDER BY u.usage_date DESC, u.usage_id DESC', [$chemId]);
    }

    public function recent(int $limit = 8): array
    {
        $limit = max(1, (int) $limit);
        return $this->all(
            "SELECT u.*, r.lot_batch_no, r.chemical_code, c.chemical_name, mu.abbreviation AS unit, lr.reference_code
               FROM usage_transactions u
               JOIN receipts r ON r.receipt_id = u.receipt_id
               JOIN chemicals c ON c.chemical_id = r.chemical_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
          LEFT JOIN laboratory_references lr ON lr.reference_id = u.reference_id
              ORDER BY u.usage_date DESC, u.usage_id DESC LIMIT $limit");
    }

    public function insertUsage(array $d): int
    {
        return $this->insert(
            'INSERT INTO usage_transactions (receipt_id, quantity_used, usage_date, issued_by_user_id, issued_to, issued_to_user_id, reference_id, purpose_remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['receipt_id'], $d['quantity'], $d['date'], $d['issued_by'], $d['issued_to'], $d['issued_to_user_id'], $d['reference_id'], $d['purpose']]);
    }
}
