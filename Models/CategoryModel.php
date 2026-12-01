<?php
namespace Inventory\Models;

// Models/CategoryModel.php

class CategoryModel
{
    use QueryHelpers;

    /** For dropdowns: every category, A-Z. */
    public function listAll(): array
    {
        return $this->all('SELECT category_id, category_name, description FROM categories ORDER BY category_name');
    }

    /**
     * Categories with the number of chemicals in each.
     * Filters: search (name starts with), usage (all|used|empty)
     * @return array{data:array,total:int}
     */
    public function getAllCategories(array $filters = []): array
    {
        $sql = 'SELECT c.category_id, c.category_name, c.description, COUNT(ch.chemical_id) AS chem_count
                  FROM categories c LEFT JOIN chemicals ch ON ch.category_id = c.category_id';
        $where = []; $params = [];

        if (isset($filters['search']) && trim($filters['search']) !== '') {
            $where[]  = 'LOWER(c.category_name) LIKE LOWER(?)';
            $params[] = addcslashes(trim($filters['search']), '%_\\') . '%';
        }
        $sql .= $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql .= ' GROUP BY c.category_id';

        switch ($filters['usage'] ?? 'all') {
            case 'used':  $sql .= ' HAVING chem_count > 0'; break;
            case 'empty': $sql .= ' HAVING chem_count = 0'; break;
        }

        switch ($filters['sort'] ?? 'name') {
            case 'chemicals': $sql .= ' ORDER BY chem_count DESC, c.category_name ASC'; break;
            default:          $sql .= ' ORDER BY c.category_name ASC';
        }

        $rows = $this->all($sql, $params);
        foreach ($rows as &$r) $r['chem_count'] = (int) $r['chem_count'];
        return ['data' => $rows, 'total' => count($rows)];
    }

    public function getStatistics(): array
    {
        $r = $this->one(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN x.n > 0 THEN 1 ELSE 0 END) AS in_use,
                    SUM(CASE WHEN x.n = 0 THEN 1 ELSE 0 END) AS empty_cats
               FROM (SELECT c.category_id, COUNT(ch.chemical_id) AS n
                       FROM categories c LEFT JOIN chemicals ch ON ch.category_id = c.category_id
                   GROUP BY c.category_id) x');
        return ['total' => (int) $r['total'], 'in_use' => (int) $r['in_use'], 'empty' => (int) $r['empty_cats']];
    }

    public function getCategoryById(int $id): ?array
    {
        return $this->one('SELECT * FROM categories WHERE category_id = ?', [$id]);
    }

    public function nameTaken(string $name, int $exceptId = 0): bool
    {
        return (bool) $this->val('SELECT 1 FROM categories WHERE category_name = ? AND category_id <> ?', [$name, $exceptId]);
    }

    public function insertCategory(string $name, ?string $description): int
    {
        return $this->insert('INSERT INTO categories (category_name, description) VALUES (?, ?)', [$name, $description]);
    }

    public function updateCategory(int $id, string $name, ?string $description): bool
    {
        $this->run('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?', [$name, $description, $id]);
        return true;
    }

    public function chemicalCount(int $id): int
    {
        return (int) $this->val('SELECT COUNT(*) FROM chemicals WHERE category_id = ?', [$id]);
    }

    public function deleteCategory(int $id): bool
    {
        return $this->run('DELETE FROM categories WHERE category_id = ?', [$id]) > 0;
    }
}
