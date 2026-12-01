<?php
namespace Inventory\Models;

// Models/ReceiptModel.php

class ReceiptModel
{
    use QueryHelpers;

    public function forChemical(int $chemId): array
    {
        return $this->all(
            'SELECT r.*, mu.abbreviation AS unit, lr.reference_code, sp.supplier_name, vb.total_used, vb.balance
               FROM receipts r
               JOIN v_receipt_balance vb  ON vb.receipt_id = r.receipt_id
               JOIN measurement_units mu  ON mu.unit_id = r.unit_id
          LEFT JOIN laboratory_references lr ON lr.reference_id = r.reference_id
          LEFT JOIN suppliers sp ON sp.supplier_id = r.supplier_id
              WHERE r.chemical_id = ?
              ORDER BY r.received_date DESC, r.receipt_id DESC', [$chemId]);
    }

    public function recent(int $limit = 6): array
    {
        $limit = max(1, (int) $limit);
        return $this->all(
            "SELECT r.receipt_id, r.chemical_code, r.chemical_id, r.lot_batch_no, r.received_date, r.total_received_quantity,
                    c.chemical_name, mu.abbreviation AS unit
               FROM receipts r JOIN chemicals c ON c.chemical_id = r.chemical_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
              ORDER BY r.received_date DESC, r.receipt_id DESC LIMIT $limit");
    }

    /** Batches that still hold stock, for every chemical (used by the usage form). */
    public function openBatches(): array
    {
        return $this->all(
            'SELECT vb.receipt_id, vb.chemical_code, vb.chemical_id, vb.lot_batch_no, vb.expiry_date, vb.balance
               FROM v_receipt_balance vb WHERE vb.balance > 0
              ORDER BY vb.expiry_date IS NULL, vb.expiry_date, vb.received_date, vb.receipt_id');
    }

    public function lotExists(int $chemId, string $lot): bool
    {
        return (bool) $this->val('SELECT 1 FROM receipts WHERE chemical_id = ? AND lot_batch_no = ?', [$chemId, $lot]);
    }

    public function insertReceipt(array $d): int
    {
        return $this->insert(
            'INSERT INTO receipts (chemical_code, chemical_id, received_date, lot_batch_no, package_integrity, unit_pack_size, number_of_packs,
                                   total_received_quantity, unit_id, received_by_user_id, reference_id, supplier_id, expiry_date, remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['chemical_code'], $d['chemical_id'], $d['received_date'], $d['lot'], $d['integrity'], $d['pack_size'], $d['packs'],
             $d['total'], $d['unit_id'], $d['user_id'], $d['reference_id'], $d['supplier_id'] ?? null, $d['expiry'], $d['remarks']]);
    }

    /**
     * Lock every batch of a chemical (FOR UPDATE) and return live balances, First-Expired-First-Out.
     * Must be called inside a transaction.
     */
    public function lockBatches(int $chemId): array
    {
        return $this->all(
            'SELECT r.receipt_id, r.chemical_code, r.lot_batch_no, r.expiry_date, r.received_date, r.unit_id,
                    r.total_received_quantity - COALESCE((SELECT SUM(u.quantity_used) FROM usage_transactions u
                                                           WHERE u.receipt_id = r.receipt_id), 0) AS balance
               FROM receipts r WHERE r.chemical_id = ?
              ORDER BY r.expiry_date IS NULL, r.expiry_date, r.received_date, r.receipt_id
                FOR UPDATE', [$chemId]);
    }
}
