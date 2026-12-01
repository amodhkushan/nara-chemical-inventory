<?php
namespace Inventory\Services;

class Transaction
{
    /**
     * Run $fn inside a transaction. READ COMMITTED so that locking reads always see the latest committed
     * usage rows (prevents two people over-drawing the same batch at the same time).
     */
    public static function run(\mysqli $conn, callable $fn)
    {
        $conn->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $conn->begin_transaction();
        try {
            $result = $fn($conn);
            $conn->commit();
            return $result;
        } catch (\Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }
}
