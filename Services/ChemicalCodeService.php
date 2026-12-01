<?php
namespace Inventory\Services;

use Inventory\Config\Settings;
use Inventory\Models\ChemicalCodeModel;

/**
 * Automatic chemical code:  [institution] / [section] / [chemical abbreviation] / [sequence]   ->  NARA/ACL/ACT/01
 * One code per receipt (new chemical or new batch), so staff can name a container or shipment with a short, unique code.
 */
class ChemicalCodeService
{
    public static function institution(): string     { return strtoupper((string) Settings::get('coding.institution', 'NARA')); }
    public static function sections(): array         { return (array) Settings::get('coding.sections', ['ACL' => 'Analytical Chemistry Lab']); }
    public static function defaultSection(): string  { return strtoupper((string) Settings::get('coding.default_section', 'ACL')); }

    public static function format(string $section, string $abbreviation, int $sequence): string
    {
        $digits = max(1, (int) Settings::get('coding.sequence_digits', 2));
        return implode('/', [self::institution(), $section, $abbreviation, str_pad((string) $sequence, $digits, '0', STR_PAD_LEFT)]);
    }

    /** Take the next number and return the code. Call inside the receiving transaction. */
    public static function generate(\mysqli $conn, string $section, string $abbreviation): string
    {
        $seq = (new ChemicalCodeModel($conn))->nextSequence(self::institution(), $section, $abbreviation);
        return self::format($section, $abbreviation, $seq);
    }

    /** The code the next receipt would receive (does not reserve it). */
    public static function preview(\mysqli $conn, string $section, string $abbreviation): string
    {
        $seq = (new ChemicalCodeModel($conn))->peekNext(self::institution(), $section, $abbreviation);
        return self::format($section, $abbreviation, $seq);
    }
}
