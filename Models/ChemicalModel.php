<?php
namespace Inventory\Models;

use Inventory\Config\Settings;

// Models/ChemicalModel.php

class ChemicalModel
{
    use QueryHelpers;

    private const SORTS = [
        'name_asc'     => 'c.chemical_name ASC',
        'name_desc'    => 'c.chemical_name DESC',
        'balance_asc'  => 'vb.balance ASC, c.chemical_name ASC',
        'balance_desc' => 'vb.balance DESC, c.chemical_name ASC',
    ];

    private function baseSelect(): string
    {
        return 'SELECT c.*, cat.category_name, br.brand_name,
                       vb.balance, vb.total_received, vb.total_used, vb.nearest_expiry, vb.unit_id,
                       mu.abbreviation AS unit
                  FROM chemicals c
                  JOIN categories cat        ON cat.category_id = c.category_id
             LEFT JOIN brands br             ON br.brand_id = c.brand_id
                  JOIN v_chemical_balance vb ON vb.chemical_id = c.chemical_id
             LEFT JOIN measurement_units mu  ON mu.unit_id = vb.unit_id';
    }

    /** Inventory list. $f keys: search, category, stock, expiry, sort */
    public function getAllChemicals(array $f = []): array
    {
        $where = []; $p = [];

        if (($f['search'] ?? '') !== '') {
            $like = '%' . addcslashes($f['search'], '%_\\') . '%';
            $where[] = '(c.chemical_name LIKE ? OR c.cas_number LIKE ? OR br.brand_name LIKE ? OR c.abbreviation LIKE ?
                         OR EXISTS (SELECT 1 FROM receipts rr WHERE rr.chemical_id = c.chemical_id
                                       AND (rr.lot_batch_no LIKE ? OR rr.chemical_code LIKE ?)))';
            array_push($p, $like, $like, $like, $like, $like, $like);
        }
        if (!empty($f['category'])) { $where[] = 'c.category_id = ?'; $p[] = (int) $f['category']; }

        switch ($f['stock'] ?? '') {
            case 'in_stock': $where[] = 'vb.balance > 0'; break;
            case 'out':      $where[] = 'vb.balance <= 0'; break;
            case 'low':      $where[] = 'c.minimum_stock_threshold > 0 AND vb.balance <= c.minimum_stock_threshold'; break;
        }

        $today = date('Y-m-d');
        $soon  = date('Y-m-d', strtotime('+' . (int) Settings::get('app.expiry_warning_days', 30) . ' days'));
        switch ($f['expiry'] ?? '') {
            case 'expired': $where[] = 'vb.nearest_expiry < ?'; $p[] = $today; break;
            case 'soon':    $where[] = 'vb.nearest_expiry >= ? AND vb.nearest_expiry <= ?'; array_push($p, $today, $soon); break;
            case 'ok':      $where[] = 'vb.nearest_expiry > ?'; $p[] = $soon; break;
            case 'none':    $where[] = 'vb.nearest_expiry IS NULL'; break;
        }

        $sql = $this->baseSelect() . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY ' . (self::SORTS[$f['sort'] ?? ''] ?? self::SORTS['name_asc']);
        return $this->all($sql, $p);
    }

    public function getStatistics(): array
    {
        $soon = date('Y-m-d', strtotime('+' . (int) Settings::get('app.expiry_warning_days', 30) . ' days'));
        $r = $this->one(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN c.minimum_stock_threshold > 0 AND vb.balance <= c.minimum_stock_threshold THEN 1 ELSE 0 END) AS low,
                    SUM(CASE WHEN vb.nearest_expiry IS NOT NULL AND vb.nearest_expiry <= ? THEN 1 ELSE 0 END) AS expiring
               FROM chemicals c JOIN v_chemical_balance vb ON vb.chemical_id = c.chemical_id', [$soon]);
        return ['total' => (int) $r['total'], 'low' => (int) $r['low'], 'expiring' => (int) $r['expiring'],
                'categories' => (int) $this->val('SELECT COUNT(*) FROM categories')];
    }

    public function getChemicalById(int $id): ?array
    {
        return $this->one($this->baseSelect() . ' WHERE c.chemical_id = ?', [$id]);
    }

    /** For dropdowns: every chemical with its tracked unit and balance. */
    public function forSelect(): array
    {
        return $this->all($this->baseSelect() . ' ORDER BY c.chemical_name');
    }

    public function findDuplicate(string $name, ?int $brandId, string $concentration, int $exceptId = 0): ?array
    {
        return $this->one(
            'SELECT chemical_id, chemical_name FROM chemicals
              WHERE chemical_name = ? AND COALESCE(brand_id, 0) = ? AND COALESCE(concentration, \'\') = ? AND chemical_id <> ? LIMIT 1',
            [$name, $brandId ?? 0, $concentration, $exceptId]);
    }

    public function insertChemical(array $d): int
    {
        return $this->insert(
            'INSERT INTO chemicals (chemical_name, abbreviation, category_id, cas_number, concentration, brand_id, minimum_stock_threshold, general_remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$d['name'], $d['abbreviation'], $d['category_id'], $d['cas'], $d['concentration'], $d['brand_id'], $d['threshold'], $d['remarks']]);
    }

    public function updateChemical(int $id, array $d): bool
    {
        $this->run(
            'UPDATE chemicals SET chemical_name = ?, abbreviation = ?, category_id = ?, cas_number = ?, concentration = ?, brand_id = ?,
                    minimum_stock_threshold = ?, general_remarks = ? WHERE chemical_id = ?',
            [$d['name'], $d['abbreviation'], $d['category_id'], $d['cas'], $d['concentration'], $d['brand_id'], $d['threshold'], $d['remarks'], $id]);
        return true;
    }

    /** Older chemicals have no abbreviation until their next receipt (or an edit) gives them one. */
    public function setAbbreviation(int $id, string $abbreviation): void
    {
        $this->run('UPDATE chemicals SET abbreviation = ? WHERE chemical_id = ?', [$abbreviation, $id]);
    }
}
