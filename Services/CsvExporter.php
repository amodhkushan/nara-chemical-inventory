<?php
namespace Inventory\Services;

class CsvExporter
{
    /** Streams a CSV download (UTF-8 with BOM so Excel opens it correctly). */
    public static function send(string $filename, array $columns, array $rows): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $columns);
        foreach ($rows as $r) fputcsv($out, array_map([self::class, 'safe'], $r));
        fclose($out);
    }

    /** Neutralise spreadsheet formula injection in text cells. */
    private static function safe($v)
    {
        if (is_string($v) && $v !== '' && !is_numeric($v) && strpbrk($v[0], "=+-@\t\r") !== false) return "'" . $v;
        return $v;
    }
}
