<?php
namespace Inventory\Services;

use Inventory\Helpers\ValidationException;
use Inventory\Models\BrandModel;
use Inventory\Models\CategoryModel;
use Inventory\Models\ChemicalModel;
use Inventory\Models\LabReferenceModel;
use Inventory\Models\ReceiptModel;
use Inventory\Models\SupplierModel;
use Inventory\Models\UnitModel;

/**
 * Receiving + master-record rules. All writes happen in one transaction on the connection passed in.
 * Methods return an 'audit' list; the controller writes it to Nara\Core\AuditLogger AFTER the commit (as the LIMS does).
 */
class InventoryService
{
    public const INTEGRITY = ['Good', 'Damaged', 'Seal broken', 'Leaking'];

    /**
     * Validate the master-record fields (shared by "receive new chemical" and "edit chemical").
     * Returns the cleaned array; pushes messages into $errors.
     */
    public static function validateMaster(\mysqli $conn, array $in, array &$errors, int $exceptId = 0): array
    {
        $name  = trim($in['chemical_name'] ?? '');
        $abbr  = strtoupper(trim($in['abbreviation'] ?? ''));
        $catId = (int) ($in['category_id'] ?? 0);
        $cas   = trim($in['cas_number'] ?? '');
        $brand = trim($in['brand_name'] ?? '');
        $conc  = trim($in['concentration'] ?? '');
        $rem   = trim($in['general_remarks'] ?? '');
        $thrIn = trim((string) ($in['minimum_stock_threshold'] ?? ''));

        if ($name === '' || mb_strlen($name) > 150)               $errors[] = 'Chemical name is required (max 150 characters).';
        if (!$catId || !(new CategoryModel($conn))->getCategoryById($catId)) $errors[] = 'Choose a category.';
        if ($abbr === '' && $name !== '') $abbr = StockHelper::suggestAbbreviation($name);      // blank -> auto-suggest
        if (!StockHelper::validAbbreviation($abbr))               $errors[] = 'Chemical abbreviation must be 2-6 letters or digits (e.g. ACT for Acetone).';
        if (mb_strlen($cas) > 50)                                 $errors[] = 'CAS number is too long (max 50 characters).';
        if (mb_strlen($conc) > 50)                                $errors[] = 'Concentration is too long (max 50 characters).';
        if (mb_strlen($brand) > 100)                              $errors[] = 'Brand is too long (max 100 characters).';

        $threshold = 0;
        if ($thrIn !== '') {
            $threshold = StockHelper::parseCents($thrIn);
            if ($threshold === null) { $errors[] = 'Minimum stock level must be a number with at most 2 decimals.'; $threshold = 0; }
        }

        if ($name !== '' && !$errors) {
            $dup = (new ChemicalModel($conn))->findDuplicate($name, (new BrandModel($conn))->findId($brand), $conc, $exceptId);
            if ($dup) $errors[] = "\"{$dup['chemical_name']}\" with this brand and concentration already exists. Select it from the list instead of creating a duplicate.";
        }

        return ['name' => $name, 'abbreviation' => $abbr, 'category_id' => $catId, 'cas' => $cas ?: null, 'brand' => $brand,
                'concentration' => $conc ?: null, 'threshold' => StockHelper::centsToDec($threshold), 'remarks' => $rem ?: null];
    }

    /**
     * Record a receipt, creating the chemical master record first if needed.
     * @return array{chemical_id:int,receipt_id:int,chemical_code:string,created:bool,audit:array}
     */
    public static function receive(\mysqli $conn, array $in, int $userId): array
    {
        $chemicals = new ChemicalModel($conn);
        $errors = [];
        $chemId = (int) ($in['existing_chemical_id'] ?? 0);
        $chem = null; $master = [];

        if ($chemId) {
            $chem = $chemicals->getChemicalById($chemId);
            if (!$chem) $errors[] = 'The selected chemical no longer exists.';
        } else {
            $master = self::validateMaster($conn, $in, $errors);
        }

        $lot = trim($in['lot_batch_no'] ?? '');
        if ($lot === '' || mb_strlen($lot) > 100) $errors[] = 'Lot / batch number is required (max 100 characters).';

        $unitId = (int) ($in['unit_id'] ?? 0);
        $unit   = (new UnitModel($conn))->find($unitId);
        if (!$unit) $errors[] = 'Choose a unit.';
        elseif ($chem && $chem['unit_id'] && (int) $chem['unit_id'] !== $unitId) {
            $errors[] = "{$chem['chemical_name']} is already tracked in {$chem['unit']}. Receive it in the same unit so the balance stays accurate.";
        }

        $packCents = StockHelper::parseCents($in['unit_pack_size'] ?? '');
        if ($packCents === null || $packCents <= 0) $errors[] = 'Unit pack size must be a positive number (max 2 decimals).';
        $packs = filter_var($in['number_of_packs'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($packs === false) $errors[] = 'Number of packs must be a whole number of at least 1.';

        $totalCents = ($packCents && $packs) ? $packCents * $packs : 0;
        if ($totalCents > 9999999999) $errors[] = 'Total quantity is too large.';

        $date = trim($in['received_date'] ?? '');
        if (!StockHelper::validDate($date))        $errors[] = 'Enter a valid received date.';
        elseif ($date > StockHelper::today())      $errors[] = 'Received date cannot be in the future.';

        $expiry = trim($in['expiry_date'] ?? '');
        if ($expiry !== '') {
            if (!StockHelper::validDate($expiry)) $errors[] = 'Enter a valid expiry date or leave it blank.';
            elseif (StockHelper::validDate($date) && $expiry < $date) $errors[] = 'Expiry date cannot be before the received date.';
        }

        $integrity = trim($in['package_integrity'] ?? 'Good');
        if (!in_array($integrity, self::INTEGRITY, true)) $errors[] = 'Choose a valid package integrity.';

        $ref = trim($in['reference_code'] ?? '');
        if (mb_strlen($ref) > 50) $errors[] = 'Laboratory reference is too long (max 50 characters).';

        // every receipt is linked to the approved supplier list (active suppliers of the Supplier master)
        $supplierId = (int) ($in['supplier_id'] ?? 0) ?: null;
        if (!$supplierId) {
            $errors[] = 'Choose a supplier from the approved supplier list.';
        } else {
            $sup = (new SupplierModel($conn))->getSupplierById($supplierId);
            if (!$sup)                    $errors[] = 'Choose a valid supplier.';
            elseif (!$sup['is_active'])   $errors[] = "Supplier \"{$sup['supplier_name']}\" is not approved (inactive).";
        }

        // laboratory / section part of the chemical code
        $section = strtoupper(trim($in['lab_section'] ?? '')) ?: ChemicalCodeService::defaultSection();
        if (!isset(ChemicalCodeService::sections()[$section])) $errors[] = 'Choose a valid laboratory / section.';

        // abbreviation part of the code: the new master record's, or the existing chemical's (older ones get one now)
        $abbreviation = $chem ? ($chem['abbreviation'] ?: StockHelper::suggestAbbreviation($chem['chemical_name'])) : ($master['abbreviation'] ?? '');

        if ($chemId && $lot !== '' && (new ReceiptModel($conn))->lotExists($chemId, $lot)) {
            $errors[] = "Batch \"$lot\" has already been received for this chemical.";
        }
        if ($errors) throw new ValidationException($errors);

        $receivedBy = UserDirectory::resolve($conn, $in['received_by_user_id'] ?? null, $userId);
        $created = !$chemId;

        try {
            return Transaction::run($conn, function () use ($conn, $chemId, $master, $receivedBy, $lot, $unitId, $packCents, $packs,
                                                           $totalCents, $date, $expiry, $integrity, $ref, $in, $unit, $supplierId, $created, $section, $abbreviation, $chem) {
                $audit = [];
                if (!$chemId) {
                    $master['brand_id'] = (new BrandModel($conn))->findOrCreate($master['brand']);
                    $chemId = (new ChemicalModel($conn))->insertChemical($master);
                    $audit[] = ['CREATE', 'chemicals', $chemId, "Created chemical {$master['name']}"];
                } elseif ($chem && !$chem['abbreviation']) {
                    (new ChemicalModel($conn))->setAbbreviation($chemId, $abbreviation);   // older chemical: give it its code prefix
                }
                $code = ChemicalCodeService::generate($conn, $section, $abbreviation);     // takes the next sequence number (locked until commit)
                $rid = (new ReceiptModel($conn))->insertReceipt([
                    'chemical_code' => $code, 'chemical_id' => $chemId, 'received_date' => $date, 'lot' => $lot, 'integrity' => $integrity,
                    'pack_size' => StockHelper::centsToDec($packCents), 'packs' => $packs, 'total' => StockHelper::centsToDec($totalCents),
                    'unit_id' => $unitId, 'user_id' => $receivedBy, 'reference_id' => (new LabReferenceModel($conn))->findOrCreate($ref),
                    'supplier_id' => $supplierId, 'expiry' => $expiry ?: null, 'remarks' => trim($in['remarks'] ?? '') ?: null,
                ]);
                $audit[] = ['RECEIVE', 'receipts', $rid,
                    'Received ' . StockHelper::fmtQty($totalCents / 100) . " {$unit['abbreviation']} (lot $lot, code $code) for chemical #$chemId"];
                AlertService::syncAll($conn);
                return ['chemical_id' => $chemId, 'receipt_id' => $rid, 'chemical_code' => $code, 'created' => $created, 'audit' => $audit];
            });
        } catch (\mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) throw new ValidationException(["Batch \"$lot\" has already been received for this chemical."]);
            throw $e;
        }
    }

    /** @return array{audit:array} */
    public static function updateChemical(\mysqli $conn, int $id, array $in, int $userId): array
    {
        $errors = [];
        $d = self::validateMaster($conn, $in, $errors, $id);
        if ($errors) throw new ValidationException($errors);

        return Transaction::run($conn, function () use ($conn, $id, $d) {
            $d['brand_id'] = (new BrandModel($conn))->findOrCreate($d['brand']);
            (new ChemicalModel($conn))->updateChemical($id, $d);
            AlertService::syncAll($conn);
            return ['audit' => [['UPDATE', 'chemicals', $id, "Edited chemical {$d['name']}"]]];
        });
    }

    /**
     * Next chemical code for the receive form (not reserved). Returns ['code' => ?string, 'abbreviation' => ?string].
     * Uses the existing chemical's abbreviation, or the one typed for a new chemical.
     */
    public static function previewCode(\mysqli $conn, int $existingChemicalId, string $abbreviation, string $nameHint, string $section): array
    {
        $section = strtoupper(trim($section)) ?: ChemicalCodeService::defaultSection();
        if (!isset(ChemicalCodeService::sections()[$section])) return ['code' => null, 'abbreviation' => null];

        if ($existingChemicalId) {
            $chem = (new ChemicalModel($conn))->getChemicalById($existingChemicalId);
            if (!$chem) return ['code' => null, 'abbreviation' => null];
            $abbr = $chem['abbreviation'] ?: StockHelper::suggestAbbreviation($chem['chemical_name']);
        } else {
            $abbr = strtoupper(trim($abbreviation)) ?: StockHelper::suggestAbbreviation($nameHint);
        }
        if (!StockHelper::validAbbreviation($abbr)) return ['code' => null, 'abbreviation' => $abbr ?: null];
        return ['code' => ChemicalCodeService::preview($conn, $section, $abbr), 'abbreviation' => $abbr];
    }
}
