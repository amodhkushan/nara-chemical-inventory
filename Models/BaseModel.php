<?php
abstract class BaseModel
{
    protected static function db(): PDO { return Database::pdo(); }

    protected static function all(string $sql, array $p = []): array
    {
        $s = self::db()->prepare($sql); $s->execute($p); return $s->fetchAll();
    }
    protected static function one(string $sql, array $p = []): ?array
    {
        $s = self::db()->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r ?: null;
    }
    protected static function val(string $sql, array $p = [])
    {
        $s = self::db()->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); return $v === false ? null : $v;
    }
    protected static function run(string $sql, array $p = []): int
    {
        $s = self::db()->prepare($sql); $s->execute($p); return $s->rowCount();
    }
    protected static function insert(string $sql, array $p = []): int
    {
        self::run($sql, $p); return (int) self::db()->lastInsertId();
    }
}
