<?php
namespace Inventory\Services;

use Inventory\Helpers\ValidationException;
use Inventory\Models\ChemicalModel;
use Inventory\Models\LabReferenceModel;
use Inventory\Models\ReceiptModel;
use Inventory\Models\UsageModel;

/** Issue/usage rules. Stock is drawn batch-by-batch, never below zero, and never from an expired batch automatically. */
class UsageService
{
    /**
     * @return array{draws:array<int,array{receipt_id:int,lot:string,code:?string,cents:int,unit:string}>,audit:array}
     */
    public static function record(\mysqli $conn, array $in, int $userId): array
    {
        $errors = [];
        $chemId = (int) ($in['chemical_id'] ?? 0);
        $chem   = (new ChemicalModel($conn))->getChemicalById($chemId);
        if (!$chem) $errors[] = 'Choose a chemical.';
        elseif (!$chem['unit_id']) $errors[] = 'This chemical has no stock recorded yet. Receive it first.';

        $qty = StockHelper::parseCents($in['quantity_used'] ?? '');
        if ($qty === null || $qty <= 0) $errors[] = 'Quantity used must be a positive number (max 2 decimals).';

        $date = trim($in['usage_date'] ?? '');
        if (!StockHelper::validDate($date))        $errors[] = 'Enter a valid date of use.';
        elseif ($date > StockHelper::today())      $errors[] = 'Date of use cannot be in the future.';

        $ref = trim($in['reference_code'] ?? '');
        if (mb_strlen($ref) > 50) $errors[] = 'Laboratory reference is too long (max 50 characters).';

        // Issued To: the researcher/analyst receiving the chemical - a system user (picked) or a name typed in
        $issuedToName = trim($in['issued_to'] ?? '');
        $issuedToUid  = (int) ($in['issued_to_user_id'] ?? 0) ?: null;
        if ($issuedToUid) {
            $people = UserDirectory::options($conn);
            if (isset($people[$issuedToUid])) $issuedToName = $people[$issuedToUid];      // directory name is authoritative
            else                              $issuedToUid = null;
        }
        if ($issuedToName === '' || mb_strlen($issuedToName) > 150) $errors[] = 'Issued To is required - who is receiving the chemical (max 150 characters).';

        if ($errors) throw new ValidationException($errors);

        $receiptId = (int) ($in['receipt_id'] ?? 0);
        $issuedBy  = UserDirectory::resolve($conn, $in['issued_by_user_id'] ?? null, $userId);   // staff member releasing / authorising
        $purpose   = trim($in['purpose_remarks'] ?? '') ?: null;

        return Transaction::run($conn, function () use ($conn, $chemId, $chem, $qty, $date, $ref, $receiptId, $issuedBy, $issuedToName, $issuedToUid, $purpose) {
            $batches = (new ReceiptModel($conn))->lockBatches($chemId);   // locked + live balances, FEFO order
            $draw = [];

            if ($receiptId) {                            // user picked a specific batch
                $b = null;
                foreach ($batches as $row) if ((int) $row['receipt_id'] === $receiptId) $b = $row;
                if (!$b) throw new ValidationException(['That batch does not belong to this chemical.']);
                $avail = StockHelper::toCents($b['balance']);
                if ($qty > $avail) {
                    throw new ValidationException(["Batch {$b['lot_batch_no']} only has " . StockHelper::fmtQty($avail / 100) . " {$chem['unit']} left."]);
                }
                $draw[] = [(int) $b['receipt_id'], $b['lot_batch_no'], $qty, $b['chemical_code']];
            } else {                                     // automatic: earliest-expiring non-expired batch first
                $left = $qty; $total = 0;
                foreach ($batches as $row) {
                    $avail = StockHelper::toCents($row['balance']);
                    if ($avail <= 0) continue;
                    if ($row['expiry_date'] && $row['expiry_date'] < StockHelper::today()) continue;
                    $total += $avail;
                    if ($left <= 0) continue;
                    $take = min($left, $avail);
                    $draw[] = [(int) $row['receipt_id'], $row['lot_batch_no'], $take, $row['chemical_code']];
                    $left -= $take;
                }
                if ($left > 0) {
                    throw new ValidationException([
                        'Not enough in-date stock. Available (excluding expired batches): ' . StockHelper::fmtQty($total / 100) . " {$chem['unit']}. "
                        . 'If you need to use an expired batch, select that batch explicitly.']);
                }
            }

            $refId = (new LabReferenceModel($conn))->findOrCreate($ref);
            $usage = new UsageModel($conn);
            $out = []; $audit = [];
            foreach ($draw as [$rid, $lot, $cents, $code]) {
                $uid = $usage->insertUsage(['receipt_id' => $rid, 'quantity' => StockHelper::centsToDec($cents), 'date' => $date,
                                            'issued_by' => $issuedBy, 'issued_to' => $issuedToName, 'issued_to_user_id' => $issuedToUid,
                                            'reference_id' => $refId, 'purpose' => $purpose]);
                $audit[] = ['USE', 'usage_transactions', $uid,
                    'Issued ' . StockHelper::fmtQty($cents / 100) . " {$chem['unit']} of {$chem['chemical_name']} (lot $lot" . ($code ? ", code $code" : '') . ") to $issuedToName"];
                $out[] = ['receipt_id' => $rid, 'lot' => $lot, 'code' => $code, 'cents' => $cents, 'unit' => $chem['unit']];
            }
            AlertService::syncAll($conn);
            return ['draws' => $out, 'audit' => $audit];
        });
    }
}
