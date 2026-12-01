<?php
namespace Inventory\Services;

use Inventory\Config\Settings;

/**
 * Number / date / state helpers (same role as the LIMS SmartStringHelper).
 * Quantities are handled as integer hundredths ("cents") to avoid float drift.
 */
class StockHelper
{
    public static function parseCents($s): ?int
    {
        $s = trim((string) $s);
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $s)) return null;
        return (int) round(((float) $s) * 100);
    }

    public static function centsToDec(int $c): string { return number_format($c / 100, 2, '.', ''); }
    public static function toCents($dec): int         { return (int) round(((float) $dec) * 100); }

    public static function fmtQty($n): string
    {
        $s = rtrim(rtrim(number_format((float) $n, 2, '.', ','), '0'), '.');
        return $s === '' ? '0' : $s;
    }

    public static function validDate(string $d): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }

    public static function fmtDate(?string $d, ?string $fmt = null): string
    {
        return $d ? date($fmt ?? Settings::get('app.date_format', 'd/m/Y'), strtotime($d)) : '—';
    }

    /**
     * Suggested chemical abbreviation: first letter + the next consonants of the first word, then initials of the
     * other words, then vowels.  Acetone -> ACT, Ethanol -> ETH, Methanol -> MTH.   (Staff can overwrite it.)
     * Keep in step with suggestAbbreviation() in public/assets/js/inventory-common.js.
     */
    public static function suggestAbbreviation(string $name): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (!$words) return '';
        $first = strtoupper($words[0]);
        $out = $first[0];
        $rest = str_split(substr($first, 1));
        foreach ($rest as $ch) { if (strlen($out) >= 3) break; if (strpos('AEIOU', $ch) === false) $out .= $ch; }
        for ($w = 1; $w < count($words) && strlen($out) < 3; $w++) $out .= strtoupper($words[$w][0]);
        foreach ($rest as $ch) { if (strlen($out) >= 3) break; if (strpos('AEIOU', $ch) !== false) $out .= $ch; }
        return strlen($out) >= 2 ? $out : str_pad($out, 2, 'X');
    }

    public static function validAbbreviation(string $a): bool { return (bool) preg_match('/^[A-Z0-9]{2,6}$/', $a); }
    public static function today(): string { return date('Y-m-d'); }

    public static function daysUntil(?string $date): ?int
    {
        if (!$date) return null;
        return (int) floor((strtotime($date) - strtotime(self::today())) / 86400);
    }

    /** none | expired | soon | ok */
    public static function expiryState(?string $date): string
    {
        $d = self::daysUntil($date);
        if ($d === null) return 'none';
        if ($d < 0) return 'expired';
        if ($d <= (int) Settings::get('app.expiry_warning_days', 30)) return 'soon';
        return 'ok';
    }

    /** low (at/below threshold) | out (nothing left) | ok */
    public static function stockState(float $balance, float $threshold): string
    {
        if ($threshold > 0 && $balance <= $threshold) return 'low';
        if ($balance <= 0) return 'out';
        return 'ok';
    }

    /** A chemical row + the display fields every screen needs (so JavaScript only renders). */
    public static function decorateChemical(array $c): array
    {
        $c['balance_fmt']        = self::fmtQty($c['balance']);
        $c['total_received_fmt'] = self::fmtQty($c['total_received']);
        $c['total_used_fmt']     = self::fmtQty($c['total_used']);
        $c['threshold_fmt']      = (float) $c['minimum_stock_threshold'] > 0 ? self::fmtQty($c['minimum_stock_threshold']) : '';
        $c['nearest_expiry_fmt'] = self::fmtDate($c['nearest_expiry']);
        $c['stock_state']        = self::stockState((float) $c['balance'], (float) $c['minimum_stock_threshold']);
        $c['expiry_state']       = self::expiryState($c['nearest_expiry']);
        $c['days_to_expiry']     = self::daysUntil($c['nearest_expiry']);
        return $c;
    }
}
