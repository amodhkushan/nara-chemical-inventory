<?php
namespace Inventory\Models;

/** Same role as the LIMS PrintHistoryModel: remembers who exported what. */
class ExportHistoryModel
{
    use QueryHelpers;

    public function logExport(int $userId, string $reportType, string $format): void
    {
        $this->run('INSERT INTO export_logs (user_id, report_type, file_format) VALUES (?, ?, ?)', [$userId, $reportType, $format]);
    }
}
