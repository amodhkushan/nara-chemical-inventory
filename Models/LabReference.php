<?php
class LabReference extends BaseModel
{
    public static function codes(): array { return array_column(static::all('SELECT reference_code FROM laboratory_references ORDER BY reference_code'), 'reference_code'); }

    public static function findOrCreate(?string $code): ?int
    {
        $code = trim((string)$code);
        if ($code === '') return null;
        $id = static::val('SELECT reference_id FROM laboratory_references WHERE reference_code = ?', [$code]);
        return $id !== null ? (int)$id : static::insert('INSERT INTO laboratory_references (reference_code) VALUES (?)', [$code]);
    }
}
