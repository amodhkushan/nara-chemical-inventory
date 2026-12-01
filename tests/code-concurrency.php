<?php
/**
 * Chemical codes must stay unique and gap-free when several people receive the same chemical at the same moment.
 * Spawns N PHP worker processes (each with its own DB connection), every one receiving M batches of ONE chemical,
 * then checks that the codes are exactly /01 ... /(N*M) with no duplicates and no gaps.
 *
 * Same safety rule as smoke.php: run only against a database whose name ends in _test (see smoke.php header).
 *   php apps/inventory/tests/code-concurrency.php [workers=6] [receipts-each=5]
 */
require __DIR__ . '/../Config/paths.php';
require INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_CONFIG . '/Database.php';
foreach (['QueryHelpers', 'ChemicalModel', 'ReceiptModel', 'CategoryModel', 'BrandModel', 'UnitModel', 'LabReferenceModel', 'SupplierModel', 'AlertModel', 'ChemicalCodeModel'] as $m) require_once INVENTORY_MODELS . "/$m.php";
foreach (['StockHelper', 'Transaction', 'AlertService', 'UserDirectory', 'ChemicalCodeService', 'InventoryService'] as $s) require_once INVENTORY_SERVICES . "/$s.php";
require_once INVENTORY_HELPERS . '/ValidationException.php';

use Inventory\Models\{CategoryModel, SupplierModel, UnitModel};
use Inventory\Services\InventoryService;
use Nara\Core\Database;

$_SESSION = ['user_id' => 1, 'fullname' => 'Concurrency Test', 'active_system' => INVENTORY_SYSTEM_ID];
$conn = (new Database())->connect();
$db = $conn->query('SELECT DATABASE()')->fetch_row()[0] ?? '';
if (!str_ends_with((string) $db, '_test')) { fwrite(STDERR, "Refusing to run against '$db' - use a database whose name ends in _test.\n"); exit(2); }

$unitL = null;
foreach ((new UnitModel($conn))->listAll() as $u) if ($u['abbreviation'] === 'L') $unitL = (int) $u['unit_id'];

// ---- worker mode: php code-concurrency.php worker <chemical_id> <supplier_id> <count> <tag>
if (($argv[1] ?? '') === 'worker') {
    [, , $chemId, $supId, $count, $tag] = $argv;
    for ($i = 1; $i <= (int) $count; $i++) {
        try {
            InventoryService::receive($conn, ['existing_chemical_id' => $chemId, 'supplier_id' => $supId, 'lot_batch_no' => "W$tag-$i",
                'received_date' => date('Y-m-d'), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], 1);
        } catch (Throwable $e) { fwrite(STDERR, "worker $tag: " . $e->getMessage() . "\n"); exit(1); }
    }
    exit(0);
}

// ---- parent
$workers = (int) ($argv[1] ?? 6); $each = (int) ($argv[2] ?? 5);
$sfx = substr(md5(uniqid('', true)), 0, 5);
$sup = (new SupplierModel($conn))->insertSupplier(['name' => "Concurrency Supplier $sfx", 'contact' => null, 'phone' => null, 'email' => null, 'address' => null]);
$abbr = 'Z' . strtoupper(substr($sfx, 0, 4));
$first = InventoryService::receive($conn, ['chemical_name' => "Concurrent{$sfx}", 'abbreviation' => $abbr, 'category_id' => (new CategoryModel($conn))->listAll()[0]['category_id'],
    'supplier_id' => $sup, 'lot_batch_no' => 'SEED', 'received_date' => date('Y-m-d'), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], 1);
$chemId = $first['chemical_id'];

$procs = [];
for ($w = 1; $w <= $workers; $w++) {
    $procs[] = proc_open([PHP_BINARY, __FILE__, 'worker', $chemId, $sup, $each, (string) $w], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $pipesAll[] = $pipes;
}
$bad = 0;
foreach ($procs as $i => $p) { $err = stream_get_contents($pipesAll[$i][2]); if (proc_close($p) !== 0) { $bad++; echo "worker " . ($i + 1) . " failed: $err\n"; } }

$codes = array_column($conn->query("SELECT chemical_code FROM receipts WHERE chemical_id = $chemId ORDER BY receipt_id")->fetch_all(MYSQLI_ASSOC), 'chemical_code');
$seqs = array_map(fn($c) => (int) substr($c, strrpos($c, '/') + 1), $codes);
sort($seqs);
$expected = range(1, 1 + $workers * $each);
$ok = !$bad && count($codes) === count($expected) && count(array_unique($codes)) === count($codes) && $seqs === $expected;
echo ($ok ? "PASS" : "FAIL") . "  $workers parallel workers x $each receipts: " . count($codes) . " codes, " . count(array_unique($codes)) . " unique, sequence "
   . ($seqs === $expected ? "contiguous 1.." . count($expected) : "has gaps/duplicates") . " (e.g. {$codes[0]} .. " . end($codes) . ")\n";

$conn->query("DELETE FROM chemicals WHERE chemical_id = $chemId");
$conn->query("DELETE FROM suppliers WHERE supplier_id = $sup");
exit($ok ? 0 : 1);
