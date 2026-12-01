<?php
class Unit extends BaseModel
{
    public static function all_(): array { return static::all('SELECT * FROM measurement_units ORDER BY unit_name'); }
    public static function find(int $id): ?array { return static::one('SELECT * FROM measurement_units WHERE unit_id = ?', [$id]); }
}
