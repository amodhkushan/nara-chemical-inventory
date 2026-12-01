<?php
namespace Inventory\Models;

class BrandModel
{
    use QueryHelpers;

    public function names(): array
    {
        return array_column($this->all('SELECT brand_name FROM brands ORDER BY brand_name'), 'brand_name');
    }

    public function findId(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') return null;
        $id = $this->val('SELECT brand_id FROM brands WHERE brand_name = ?', [$name]);
        return $id === null ? null : (int) $id;
    }

    public function findOrCreate(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') return null;
        return $this->findId($name) ?? $this->insert('INSERT INTO brands (brand_name) VALUES (?)', [$name]);
    }
}
