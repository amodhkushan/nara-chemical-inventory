<?php
namespace Inventory\Models;

class LabReferenceModel
{
    use QueryHelpers;

    public function codes(): array
    {
        return array_column($this->all('SELECT reference_code FROM laboratory_references ORDER BY reference_code'), 'reference_code');
    }

    public function findOrCreate(?string $code): ?int
    {
        $code = trim((string) $code);
        if ($code === '') return null;
        $id = $this->val('SELECT reference_id FROM laboratory_references WHERE reference_code = ?', [$code]);
        return $id !== null ? (int) $id : $this->insert('INSERT INTO laboratory_references (reference_code) VALUES (?)', [$code]);
    }
}
