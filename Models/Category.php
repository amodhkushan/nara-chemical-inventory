<?php
class Category extends BaseModel
{
    public static function all_(): array { return static::all('SELECT * FROM categories ORDER BY category_name'); }

    public static function allWithCounts(): array
    {
        return static::all(
            'SELECT c.*, COUNT(ch.chemical_id) AS chem_count
               FROM categories c LEFT JOIN chemicals ch ON ch.category_id = c.category_id
              GROUP BY c.category_id ORDER BY c.category_name');
    }
    public static function find(int $id): ?array { return static::one('SELECT * FROM categories WHERE category_id = ?', [$id]); }
    public static function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) static::val('SELECT 1 FROM categories WHERE category_name = ? AND category_id <> ?', [$name, $exceptId]);
    }
    public static function create(string $name, ?string $desc): int
    {
        return static::insert('INSERT INTO categories (category_name, description) VALUES (?, ?)', [$name, $desc]);
    }
    public static function update(int $id, string $name, ?string $desc): void
    {
        static::run('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?', [$name, $desc, $id]);
    }
    public static function delete(int $id): void { static::run('DELETE FROM categories WHERE category_id = ?', [$id]); }
    public static function chemicalCount(int $id): int
    {
        return (int) static::val('SELECT COUNT(*) FROM chemicals WHERE category_id = ?', [$id]);
    }
}
