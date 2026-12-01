<?php
namespace Inventory\Services;

/** Same role as the LIMS AppLogger: one place for application log lines. */
class AppLogger
{
    public static function error(string $message, string $context = ''): void   { self::write('ERROR', $message, $context); }
    public static function warning(string $message, string $context = ''): void { self::write('WARNING', $message, $context); }
    public static function info(string $message, string $context = ''): void    { self::write('INFO', $message, $context); }

    private static function write(string $level, string $message, string $context): void
    {
        error_log('[chemical-inventory][' . $level . ']' . ($context !== '' ? '[' . $context . ']' : '') . ' ' . $message);
    }
}
