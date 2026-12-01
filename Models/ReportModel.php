<?php
namespace Inventory\Models;

/** Read-only queries behind the reports (kept out of the service, like the other LIMS report models). */
class ReportModel
{
    use QueryHelpers;

    public function receivingHistory(): array
    {
        return $this->all(
            'SELECT r.*, c.chemical_name, mu.abbreviation AS unit, lr.reference_code, sp.supplier_name
               FROM receipts r JOIN chemicals c ON c.chemical_id = r.chemical_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
          LEFT JOIN laboratory_references lr ON lr.reference_id = r.reference_id
          LEFT JOIN suppliers sp ON sp.supplier_id = r.supplier_id
              ORDER BY r.received_date DESC, r.receipt_id DESC');
    }

    public function usageHistory(): array
    {
        return $this->all(
            'SELECT u.*, r.lot_batch_no, r.chemical_code, c.chemical_name, mu.abbreviation AS unit, lr.reference_code
               FROM usage_transactions u JOIN receipts r ON r.receipt_id = u.receipt_id
               JOIN chemicals c ON c.chemical_id = r.chemical_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
          LEFT JOIN laboratory_references lr ON lr.reference_id = u.reference_id
              ORDER BY u.usage_date DESC, u.usage_id DESC');
    }

    public function bySupplier(): array
    {
        return $this->all(
            'SELECT COALESCE(sp.supplier_name, \'(Not specified)\') AS supplier, r.chemical_code, r.received_date, c.chemical_name,
                    r.lot_batch_no, r.total_received_quantity, mu.abbreviation AS unit
               FROM receipts r JOIN chemicals c ON c.chemical_id = r.chemical_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
          LEFT JOIN suppliers sp ON sp.supplier_id = r.supplier_id
              ORDER BY supplier, r.received_date DESC, r.receipt_id DESC');
    }

    public function transactions(): array
    {
        return $this->all(
            "SELECT * FROM (
                SELECT r.received_date AS d, r.receipt_id AS seq, 'Received' AS kind, c.chemical_name, r.lot_batch_no, r.chemical_code AS code,
                       r.total_received_quantity AS qty, mu.abbreviation AS unit, r.received_by_user_id AS uid, NULL AS issued_to,
                       lr.reference_code, r.remarks AS note
                  FROM receipts r JOIN chemicals c ON c.chemical_id = r.chemical_id
                  JOIN measurement_units mu ON mu.unit_id = r.unit_id
             LEFT JOIN laboratory_references lr ON lr.reference_id = r.reference_id
                UNION ALL
                SELECT u.usage_date, u.usage_id, 'Issued', c.chemical_name, r.lot_batch_no, r.chemical_code,
                       u.quantity_used, mu.abbreviation, u.issued_by_user_id, u.issued_to,
                       lr.reference_code, u.purpose_remarks
                  FROM usage_transactions u JOIN receipts r ON r.receipt_id = u.receipt_id
                  JOIN chemicals c ON c.chemical_id = r.chemical_id
                  JOIN measurement_units mu ON mu.unit_id = r.unit_id
             LEFT JOIN laboratory_references lr ON lr.reference_id = u.reference_id
             ) t ORDER BY chemical_name, d, kind = 'Issued', seq");
    }

    /** One row per chemical code: the register staff use to find a container/shipment from its short code. */
    public function codeRegister(): array
    {
        return $this->all(
            'SELECT r.chemical_code, c.chemical_name, r.lot_batch_no, sp.supplier_name, r.received_date, r.expiry_date,
                    r.total_received_quantity, vb.balance, mu.abbreviation AS unit
               FROM receipts r JOIN chemicals c ON c.chemical_id = r.chemical_id
               JOIN v_receipt_balance vb ON vb.receipt_id = r.receipt_id
               JOIN measurement_units mu ON mu.unit_id = r.unit_id
          LEFT JOIN suppliers sp ON sp.supplier_id = r.supplier_id
              ORDER BY r.chemical_code IS NULL, r.chemical_code, r.receipt_id');
    }
}
