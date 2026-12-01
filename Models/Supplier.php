<?php
class Supplier extends BaseModel
{
    public static function all_(): array { return static::all('SELECT * FROM suppliers ORDER BY supplier_name'); }

    /** For the receive form: active suppliers only. */
    public static function activeOptions(): array
    {
        return static::all('SELECT supplier_id, supplier_name FROM suppliers WHERE is_active = 1 ORDER BY supplier_name');
    }

    public static function allWithCounts(): array
    {
        return static::all(
            'SELECT s.*, COUNT(r.receipt_id) AS receipt_count
               FROM suppliers s LEFT JOIN receipts r ON r.supplier_id = s.supplier_id
              GROUP BY s.supplier_id ORDER BY s.supplier_name');
    }

    public static function find(int $id): ?array { return static::one('SELECT * FROM suppliers WHERE supplier_id = ?', [$id]); }

    public static function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) static::val('SELECT 1 FROM suppliers WHERE supplier_name = ? AND supplier_id <> ?', [$name, $exceptId]);
    }

    public static function receiptCount(int $id): int
    {
        return (int) static::val('SELECT COUNT(*) FROM receipts WHERE supplier_id = ?', [$id]);
    }

    /** $d keys: name, contact, phone, email, address */
    public static function create(array $d): int
    {
        return static::insert(
            'INSERT INTO suppliers (supplier_name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)',
            [$d['name'], $d['contact'], $d['phone'], $d['email'], $d['address']]);
    }

    /** $d keys: name, contact, phone, email, address, active (0|1) */
    public static function update(int $id, array $d): void
    {
        static::run(
            'UPDATE suppliers SET supplier_name = ?, contact_person = ?, phone = ?, email = ?, address = ?, is_active = ?
              WHERE supplier_id = ?',
            [$d['name'], $d['contact'], $d['phone'], $d['email'], $d['address'], $d['active'], $id]);
    }

    public static function delete(int $id): void { static::run('DELETE FROM suppliers WHERE supplier_id = ?', [$id]); }
}
