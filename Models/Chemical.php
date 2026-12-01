<?php
class Chemical extends BaseModel
{
    private const SORTS = [
        'name_asc'     => 'c.chemical_name ASC',
        'name_desc'    => 'c.chemical_name DESC',
        'balance_asc'  => 'vb.balance ASC, c.chemical_name ASC',
        'balance_desc' => 'vb.balance DESC, c.chemical_name ASC',
    ];

    private static function baseSelect(): string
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

    /** Inventory list. $f keys: q, category, stock, expiry, sort */
    public static function search(array $f): array
    {
        $where = []; $p = [];

        if (($f['q'] ?? '') !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(c.chemical_name LIKE ? OR c.cas_number LIKE ? OR br.brand_name LIKE ?
                         OR EXISTS (SELECT 1 FROM receipts rr WHERE rr.chemical_id = c.chemical_id AND rr.lot_batch_no LIKE ?))';
            array_push($p, $like, $like, $like, $like);
        }
        if (!empty($f['category'])) { $where[] = 'c.category_id = ?'; $p[] = (int)$f['category']; }

        switch ($f['stock'] ?? '') {
            case 'in_stock': $where[] = 'vb.balance > 0'; break;
            case 'out':      $where[] = 'vb.balance <= 0'; break;
            case 'low':      $where[] = 'c.minimum_stock_threshold > 0 AND vb.balance <= c.minimum_stock_threshold'; break;
        }

        $today = today();
        $soon  = date('Y-m-d', strtotime('+' . (int)config('app.expiry_warning_days', 30) . ' days'));
        switch ($f['expiry'] ?? '') {
            case 'expired': $where[] = 'vb.nearest_expiry < ?'; $p[] = $today; break;
            case 'soon':    $where[] = 'vb.nearest_expiry >= ? AND vb.nearest_expiry <= ?'; array_push($p, $today, $soon); break;
            case 'ok':      $where[] = 'vb.nearest_expiry > ?'; $p[] = $soon; break;
            case 'none':    $where[] = 'vb.nearest_expiry IS NULL'; break;
        }

        $sql = static::baseSelect() . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY ' . (self::SORTS[$f['sort'] ?? ''] ?? self::SORTS['name_asc']);
        return static::all($sql, $p);
    }

    public static function kpis(): array
    {
        $soon = date('Y-m-d', strtotime('+' . (int)config('app.expiry_warning_days', 30) . ' days'));
        $r = static::one(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN c.minimum_stock_threshold > 0 AND vb.balance <= c.minimum_stock_threshold THEN 1 ELSE 0 END) AS low,
                    SUM(CASE WHEN vb.nearest_expiry IS NOT NULL AND vb.nearest_expiry <= ? THEN 1 ELSE 0 END) AS expiring
               FROM chemicals c JOIN v_chemical_balance vb ON vb.chemical_id = c.chemical_id', [$soon]);
        return ['total' => (int)$r['total'], 'low' => (int)$r['low'], 'expiring' => (int)$r['expiring'],
                'categories' => (int) static::val('SELECT COUNT(*) FROM categories')];
    }

    public static function find(int $id): ?array
    {
        return static::one(static::baseSelect() . ' WHERE c.chemical_id = ?', [$id]);
    }

    /** For dropdowns: every chemical with its tracked unit and balance. */
    public static function forSelect(): array
    {
        return static::all(static::baseSelect() . ' ORDER BY c.chemical_name');
    }

    public static function findDuplicate(string $name, ?int $brandId, string $concentration, int $exceptId = 0): ?array
    {
        return static::one(
            'SELECT chemical_id, chemical_name FROM chemicals
              WHERE chemical_name = ? AND COALESCE(brand_id, 0) = ? AND COALESCE(concentration, \'\') = ? AND chemical_id <> ? LIMIT 1',
            [$name, $brandId ?? 0, $concentration, $exceptId]);
    }

    public static function create(array $d): int
    {
        return static::insert(
            'INSERT INTO chemicals (chemical_name, category_id, cas_number, concentration, brand_id, minimum_stock_threshold, general_remarks)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$d['name'], $d['category_id'], $d['cas'], $d['concentration'], $d['brand_id'], $d['threshold'], $d['remarks']]);
    }

    public static function update(int $id, array $d): void
    {
        static::run(
            'UPDATE chemicals SET chemical_name = ?, category_id = ?, cas_number = ?, concentration = ?, brand_id = ?,
                    minimum_stock_threshold = ?, general_remarks = ? WHERE chemical_id = ?',
            [$d['name'], $d['category_id'], $d['cas'], $d['concentration'], $d['brand_id'], $d['threshold'], $d['remarks'], $id]);
    }
    Public static function delete(int $id): void
    {
        static::run('DELETE FROM chemicals WHERE chemical_id = ?', [$id]);
    }
}
