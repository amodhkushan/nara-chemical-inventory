<?php
namespace Inventory\Config;

/** Dot-notation access to Config/config.php:  Settings::get('app.expiry_warning_days', 30) */
class Settings
{
    private static ?array $cfg = null;

    public static function get(string $key, $default = null)
    {
        self::$cfg ??= require __DIR__ . '/config.php';
        $v = self::$cfg;
        foreach (explode('.', $key) as $part) {
            if (!is_array($v) || !array_key_exists($part, $v)) return $default;
            $v = $v[$part];
        }
        return $v;
    }
}
