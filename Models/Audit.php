<?php
class Audit extends BaseModel
{
    public static function log(int $userId, string $action, string $table, int $recordId, string $details = ''): void
    {
        static::run('INSERT INTO audit_logs (user_id, action_type, table_affected, record_id, details) VALUES (?, ?, ?, ?, ?)',
                    [$userId, $action, $table, $recordId, $details]);
    }
    public static function logExport(int $userId, string $reportType, string $format): void
    {
        static::run('INSERT INTO export_logs (user_id, report_type, file_format) VALUES (?, ?, ?)', [$userId, $reportType, $format]);
    }
}
