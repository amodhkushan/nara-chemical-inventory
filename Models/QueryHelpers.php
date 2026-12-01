<?php
namespace Inventory\Models;

use Nara\Core\Database;

require_once INVENTORY_CONFIG . '/Database.php';

/**
 * Shared mysqli plumbing for the models (prepared statements only).
 * Every model takes an optional \mysqli so a service can run several models inside ONE transaction,
 * exactly like the LIMS models (new CityModel($conn)).
 */
trait QueryHelpers
{
    /** @var \mysqli */
    protected $conn;

    public function __construct($conn = null)
    {
        if ($conn instanceof \mysqli) {
            $this->conn = $conn;
        } else {
            $db = new Database();
            $this->conn = $db->connect();
        }
    }

    private function types(array $params): string
    {
        $t = '';
        foreach ($params as $p) {
            $t .= is_int($p) || is_bool($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        return $t;
    }

    private function execute(string $sql, array $params): \mysqli_stmt
    {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) throw new \RuntimeException('Prepare failed: ' . $this->conn->error);
        if ($params) {
            $params = array_map(fn($p) => is_bool($p) ? (int) $p : $p, array_values($params));
            $stmt->bind_param($this->types($params), ...$params);
        }
        if (!$stmt->execute()) throw new \RuntimeException('Execute failed: ' . $stmt->error);
        return $stmt;
    }

    /** @return array<int,array<string,mixed>> */
    protected function all(string $sql, array $params = []): array
    {
        $stmt = $this->execute($sql, $params);
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $rows = $this->all($sql, $params);
        return $rows[0] ?? null;
    }

    protected function val(string $sql, array $params = [])
    {
        $row = $this->one($sql, $params);
        return $row === null ? null : array_values($row)[0];
    }

    /** @return int affected rows */
    protected function run(string $sql, array $params = []): int
    {
        $stmt = $this->execute($sql, $params);
        $n = $stmt->affected_rows;
        $stmt->close();
        return $n;
    }

    /** @return int new auto-increment id */
    protected function insert(string $sql, array $params = []): int
    {
        $stmt = $this->execute($sql, $params);
        $id = (int) $this->conn->insert_id;
        $stmt->close();
        return $id;
    }

    /** "?, ?, ?" for an IN (...) list */
    protected function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
