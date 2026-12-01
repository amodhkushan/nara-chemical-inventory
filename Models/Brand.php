<?php
class Brand extends BaseModel
{
    public static function names(): array { return array_column(static::all('SELECT brand_name FROM brands ORDER BY brand_name'), 'brand_name'); }

    public static function findId(?string $name): ?int
    {
        $name = trim((string)$name);
        if ($name === '') return null;
        $id = static::val('SELECT brand_id FROM brands WHERE brand_name = ?', [$name]);
        return $id === null ? null : (int)$id;
    }
    public static function findOrCreate(?string $name): ?int
    {
        $name = trim((string)$name);
        if ($name === '') return null;
        return static::findId($name) ?? static::insert('INSERT INTO brands (brand_name) VALUES (?)', [$name]);
    }
}
