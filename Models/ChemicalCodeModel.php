<?php
namespace Inventory\Models;

// Models/ChemicalCodeModel.php - counters behind the automatic chemical code

class ChemicalCodeModel
{
    use QueryHelpers;

    /**
     * Take the next sequence number for institution/section/abbreviation. Must run inside the receiving transaction:
     * the row lock taken here is held until commit, so two receipts can never get the same number, and a failed
     * receipt rolls the number back (no gaps).
     */
    public function nextSequence(string $institution, string $section, string $abbreviation): int
    {
        // LAST_INSERT_ID(expr) hands the new counter value back through insert_id on both the INSERT and the UPDATE path
        return $this->insert(
            'INSERT INTO chemical_code_sequences (institution, section, abbreviation, last_seq) VALUES (?, ?, ?, LAST_INSERT_ID(1))
             ON DUPLICATE KEY UPDATE last_seq = LAST_INSERT_ID(last_seq + 1)',
            [$institution, $section, $abbreviation]);
    }

    /** The number the next receipt would get (read-only, for the form preview). */
    public function peekNext(string $institution, string $section, string $abbreviation): int
    {
        $v = $this->val('SELECT last_seq FROM chemical_code_sequences WHERE institution = ? AND section = ? AND abbreviation = ?',
                        [$institution, $section, $abbreviation]);
        return ((int) $v) + 1;
    }
}
