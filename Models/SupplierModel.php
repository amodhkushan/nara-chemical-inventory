<?php
namespace Inventory\Models;

// Models/SupplierModel.php

class SupplierModel
{
    use QueryHelpers;

    /** For the receive form: active suppliers only. */
    public function activeOptions(): array
    {
        return $this->all('SELECT supplier_id, supplier_name FROM suppliers WHERE is_active = 1 ORDER BY supplier_name');
    }

    /**
     * Filters: search (name contains), status (all|active|inactive), sort (name|receipts)
     * @return array{data:array,total:int}
     */
    public function getAllSuppliers(array $filters = []): array
    {
        $sql = 'SELECT s.supplier_id, s.supplier_name, s.contact_person, s.phone, s.email, s.address, s.is_active,
                       COUNT(r.receipt_id) AS receipt_count
                  FROM suppliers s LEFT JOIN receipts r ON r.supplier_id = s.supplier_id';
        $where = []; $params = [];

        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $like = '%' . addcslashes(trim($filters['search']), '%_\\') . '%';
            $where[] = '(s.supplier_name LIKE ? OR s.contact_person LIKE ? OR s.email LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== 'all') {
            $where[]  = 's.is_active = ?';
            $params[] = $filters['status'] === 'active' ? 1 : 0;
        }
        $sql .= $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql .= ' GROUP BY s.supplier_id';
        $sql .= ($filters['sort'] ?? 'name') === 'receipts' ? ' ORDER BY receipt_count DESC, s.supplier_name' : ' ORDER BY s.supplier_name';

        $rows = $this->all($sql, $params);
        foreach ($rows as &$r) { $r['receipt_count'] = (int) $r['receipt_count']; $r['is_active'] = (int) $r['is_active']; }
        return ['data' => $rows, 'total' => count($rows)];
    }

    public function getStatistics(): array
    {
        $r = $this->one('SELECT COUNT(*) AS total, SUM(is_active = 1) AS active, SUM(is_active = 0) AS inactive FROM suppliers');
        return ['total' => (int) $r['total'], 'active' => (int) $r['active'], 'inactive' => (int) $r['inactive']];
    }

    public function getSupplierById(int $id): ?array
    {
        return $this->one('SELECT * FROM suppliers WHERE supplier_id = ?', [$id]);
    }

    public function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) $this->val('SELECT 1 FROM suppliers WHERE supplier_name = ? AND supplier_id <> ?', [$name, $exceptId]);
    }

    public function receiptCount(int $id): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM receipts WHERE supplier_id = ?', [$id]);
    }

    /** $d keys: name, contact, phone, email, address */
    public function insertSupplier(array $d): int
    {
        return $this->insert(
            'INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)',
            [$d['name'], $d['contact'], $d['phone'], $d['email'], $d['address']]);
    }

    /** $d keys: name, contact, phone, email, address, active (0|1) */
    public function updateSupplier(int $id, array $d): bool
    {
        $this->run(
            'UPDATE suppliers SET supplier_name = ?, contact_person = ?, phone = ?, email = ?, address = ?, is_active = ? WHERE supplier_id = ?',
            [$d['name'], $d['contact'], $d['phone'], $d['email'], $d['address'], (int) $d['active'], $id]);
        return true;
    }

    public function toggleStatus(int $id, int $isActive): bool
    {
        $this->run('UPDATE suppliers SET is_active = ? WHERE supplier_id = ?', [$isActive ? 1 : 0, $id]);
        return true;
    }

    public function deleteSupplier(int $id): bool
    {
        return $this->run('DELETE FROM suppliers WHERE supplier_id = ?', [$id]) > 0;
    }
}
