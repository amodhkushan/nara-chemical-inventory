<?php
namespace Inventory\Models;

class UnitModel
{
    use QueryHelpers;

    /** Volume units first (L, mL), then weight (kg, g, mg) - the order they were defined in. */
    public function listAll(): array { return $this->all('SELECT * FROM measurement_units ORDER BY unit_type, unit_id'); }
    public function find(int $id): ?array { return $this->one('SELECT * FROM measurement_units WHERE unit_id = ?', [$id]); }
}
