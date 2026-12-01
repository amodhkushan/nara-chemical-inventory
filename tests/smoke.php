<?php
/**
 * Business-rule smoke test (services + models). Run against a THROW-AWAY database only, from the project root:
 *
 *   mysql -u root -e "CREATE DATABASE chemical_inventory_test"
 *   sed 's/chemical_inventory/chemical_inventory_test/g' database/chemical_inventory.sql | mysql -u root
 *   APP_ENV=development CHEMICAL_INVENTORY_DB_NAME=chemical_inventory_test CHEMICAL_INVENTORY_DB_USER=root php apps/inventory/tests/smoke.php
 *
 * It refuses to run unless the database it is REALLY connected to ends in _test.
 */
require __DIR__ . '/../Config/paths.php';
require INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_CONFIG . '/Database.php';
foreach (['QueryHelpers', 'ChemicalModel', 'ReceiptModel', 'UsageModel', 'CategoryModel', 'BrandModel', 'UnitModel', 'LabReferenceModel',
          'SupplierModel', 'AlertModel', 'ReportModel', 'ExportHistoryModel', 'ChemicalCodeModel'] as $m) require_once INVENTORY_MODELS . "/$m.php";
foreach (['StockHelper', 'Transaction', 'AlertService', 'UserDirectory', 'ChemicalCodeService', 'InventoryService', 'UsageService', 'ReportService'] as $s) require_once INVENTORY_SERVICES . "/$s.php";
require_once INVENTORY_HELPERS . '/ValidationException.php';

use Inventory\Config\Settings;
use Inventory\Helpers\ValidationException;
use Inventory\Models\{AlertModel, CategoryModel, ChemicalModel, ReceiptModel, SupplierModel, UnitModel, UsageModel};
use Inventory\Services\{AlertService, ChemicalCodeService, InventoryService, ReportService, StockHelper, Transaction, UsageService};
use Nara\Core\Database;

$_SESSION = ['user_id' => 1, 'fullname' => 'Smoke Test', 'active_system' => INVENTORY_SYSTEM_ID];

$conn = (new Database())->connect();
$db = $conn->query('SELECT DATABASE()')->fetch_row()[0] ?? '';
if (!str_ends_with((string) $db, '_test')) { fwrite(STDERR, "Refusing to run against '$db' - use a database whose name ends in _test.\n"); exit(2); }
$chemicals = new ChemicalModel($conn); $receipts = new ReceiptModel($conn); $usage = new UsageModel($conn);
$suppliers = new SupplierModel($conn); $alerts = new AlertModel($conn);

$pass = 0; $fail = 0;
function check(string $label, $cond): void { global $pass, $fail; $cond ? $pass++ : $fail++; echo ($cond ? '  PASS ' : '  FAIL ') . $label . "\n"; }
function rejects(string $label, callable $fn): void
{
    try { $fn(); check($label, false); } catch (ValidationException $e) { check($label . '  [' . $e->errors[0] . ']', true); }
}
function balance(int $id): float { global $chemicals; return (float) $chemicals->getChemicalById($id)['balance']; }
function today(): string { return StockHelper::today(); }
/** receive/usage with the now-required fields filled in unless a test overrides them */
function rcv(array $in, int $u = 1): array { global $conn, $defaultSupplier; return InventoryService::receive($conn, $in + ['supplier_id' => (string) $defaultSupplier], $u); }
function usg(array $in, int $u = 1): array { global $conn; return UsageService::record($conn, $in + ['issued_to' => 'Analyst B'], $u); }
function seqOf(string $code): int { return (int) substr($code, strrpos($code, '/') + 1); }

$U = 1;
$cat = (new CategoryModel($conn))->listAll()[0]['category_id'];
$unitL = null; $unitmL = null;
foreach ((new UnitModel($conn))->listAll() as $u) { if ($u['abbreviation'] === 'L') $unitL = (int) $u['unit_id']; if ($u['abbreviation'] === 'mL') $unitmL = (int) $u['unit_id']; }
$sfx = substr(uniqid(), -5);
$defaultSupplier = $suppliers->insertSupplier(['name' => "Approved Supplier $sfx", 'contact' => null, 'phone' => null, 'email' => null, 'address' => null]);

echo "Scope lifecycle (Acetone)\n";
$r = rcv([
    'chemical_name' => "Acetone $sfx", 'category_id' => $cat, 'brand_name' => 'Merck', 'minimum_stock_threshold' => '5',
    'lot_batch_no' => 'ACE-001', 'received_date' => today(), 'unit_pack_size' => '2.5', 'number_of_packs' => '4', 'unit_id' => $unitL,
    'expiry_date' => date('Y-m-d', strtotime('+200 days')), 'reference_code' => 'LAB-001',
], $U);
$id = $r['chemical_id'];
check('10 L received (2.5 L x 4 packs)', balance($id) == 10.0);
usg(['chemical_id' => $id, 'quantity_used' => '1', 'usage_date' => today()], $U);
usg(['chemical_id' => $id, 'quantity_used' => '1.5', 'usage_date' => today()], $U);
check('balance is 7.5 L after using 1 L + 1.5 L', balance($id) == 7.5);
check('receipt + 2 usage rows retained', count($receipts->forChemical($id)) === 1 && count($usage->forChemical($id)) === 2);
check('7.5 <= threshold 5 is false -> not low', StockHelper::stockState(7.5, 5) === 'ok');

echo "Validation rules\n";
rejects('duplicate lot for same chemical', fn() => rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'ACE-001',
    'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], $U));
rejects('different unit for same chemical', fn() => rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'X-1',
    'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitmL], $U));
rejects('duplicate master record', fn() => rcv(['chemical_name' => "Acetone $sfx", 'category_id' => $cat, 'brand_name' => 'Merck',
    'lot_batch_no' => 'Z-1', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], $U));
rejects('future received date', fn() => rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'F-1',
    'received_date' => date('Y-m-d', strtotime('+2 days')), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], $U));
rejects('over-draw (8 L from 7.5 L)', fn() => usg(['chemical_id' => $id, 'quantity_used' => '8', 'usage_date' => today()], $U));
rejects('zero quantity', fn() => usg(['chemical_id' => $id, 'quantity_used' => '0', 'usage_date' => today()], $U));
check('balance untouched by rejected requests', balance($id) == 7.5);

echo "Multi-batch, FEFO and expired stock\n";
rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'ACE-002', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '2',
    'unit_id' => $unitL, 'expiry_date' => date('Y-m-d', strtotime('+60 days'))], $U);   // expires sooner than ACE-001
rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'ACE-OLD', 'received_date' => date('Y-m-d', strtotime('-400 days')), 'unit_pack_size' => '3', 'number_of_packs' => '1',
    'unit_id' => $unitL, 'expiry_date' => date('Y-m-d', strtotime('-5 days'))], $U);   // already expired
check('total across 3 batches = 12.5 L', balance($id) == 12.5);
$d = usg(['chemical_id' => $id, 'quantity_used' => '3', 'usage_date' => today()], $U)['draws'];
check('auto-draw takes ACE-002 (2 L) first, then ACE-001 (1 L)', count($d) === 2 && $d[0]['lot'] === 'ACE-002' && $d[0]['cents'] === 200 && $d[1]['lot'] === 'ACE-001' && $d[1]['cents'] === 100);
check('expired batch ACE-OLD untouched by auto-draw', abs(balance($id) - 9.5) < 0.001);
rejects('auto-draw refuses to dip into expired batch (7 L > 6.5 L in-date)', fn() => usg(['chemical_id' => $id, 'quantity_used' => '7', 'usage_date' => today()], $U));
$old = null; foreach ($receipts->forChemical($id) as $b) if ($b['lot_batch_no'] === 'ACE-OLD') $old = $b;
usg(['chemical_id' => $id, 'receipt_id' => $old['receipt_id'], 'quantity_used' => '3', 'usage_date' => today()], $U);
check('explicit selection can still use the expired batch', abs(balance($id) - 6.5) < 0.001);
check('nearest expiry ignores emptied batches (ACE-002 and ACE-OLD are empty -> ACE-001 +200d)', $chemicals->getChemicalById($id)['nearest_expiry'] === date('Y-m-d', strtotime('+200 days')));

echo "Alerts\n";
AlertService::syncAll($conn);
$open = array_filter($alerts->open(), fn($a) => (int) $a['chemical_id'] === $id);
$types = array_column($open, 'alert_type');
check('no Expiring Soon/Expired alert while nothing with stock is within 30 days', !array_intersect(['Expiring Soon', 'Expired'], $types));
usg(['chemical_id' => $id, 'quantity_used' => '2', 'usage_date' => today()], $U);   // 4.5 <= threshold 5
$types = array_column(array_filter($alerts->open(), fn($a) => (int) $a['chemical_id'] === $id), 'alert_type');
check('Low Stock raised at 4.5 L (threshold 5)', in_array('Low Stock', $types, true));
rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'ACE-003', 'received_date' => today(), 'unit_pack_size' => '5', 'number_of_packs' => '1', 'unit_id' => $unitL], $U);
$types = array_column(array_filter($alerts->open(), fn($a) => (int) $a['chemical_id'] === $id), 'alert_type');
check('Low Stock resolved after receiving more', !in_array('Low Stock', $types, true));

echo "Search & reports\n";
check('search by lot number finds the chemical', in_array($id, array_column($chemicals->getAllChemicals(['search' => 'ACE-003']), 'chemical_id')));
check('search by name', in_array($id, array_column($chemicals->getAllChemicals(['search' => "Acetone $sfx"]), 'chemical_id')));
$names = array_column($chemicals->getAllChemicals(['sort' => 'name_asc']), 'chemical_name');
$sorted = $names; usort($sorted, 'strcasecmp');
check('default order is A-Z', $names === $sorted);
foreach (array_keys(ReportService::TYPES) as $t) { $rep = ReportService::build($conn, $t); check("report '$t' builds (" . count($rep['rows']) . ' rows)', is_array($rep) && count($rep['columns']) > 0); }

echo "Audit hand-off (services return entries, the controller logs them after commit)\n";
$res = rcv(['existing_chemical_id' => $id, 'lot_batch_no' => 'ACE-004', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], $U);
check('receive() returns an audit entry', count($res['audit']) === 1 && $res['audit'][0][0] === 'RECEIVE');

// clean up what this run created
$conn->query("DELETE FROM chemicals WHERE chemical_id = $id");

echo "Suppliers (approved supplier list, required on every receipt)\n";
$supId = $suppliers->insertSupplier(['name' => "Test Supplier $sfx", 'contact' => null, 'phone' => null, 'email' => null, 'address' => null]);
check('supplier name is detected as taken', $suppliers->nameTaken("Test Supplier $sfx"));

$sc = rcv([                       // own chemical: the Acetone record is already cleaned up above
    'chemical_name' => "Ethanol $sfx", 'category_id' => $cat, 'brand_name' => 'Merck',
    'lot_batch_no' => 'SUP-001', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '2',
    'unit_id' => $unitL, 'supplier_id' => (string) $supId,
], $U);
$sid = $sc['chemical_id'];
check('receipt stores its supplier', $suppliers->receiptCount($supId) === 1);
$supRow = $receipts->forChemical($sid)[0] ?? null;
check('receipt history shows supplier name', $supRow && $supRow['supplier_name'] === "Test Supplier $sfx");

rejects('supplier is REQUIRED on a receipt', fn() => InventoryService::receive($conn, ['existing_chemical_id' => $sid, 'lot_batch_no' => 'SUP-NONE',
    'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL], $U));
rejects('unknown supplier id on receipt', fn() => rcv(['existing_chemical_id' => $sid, 'lot_batch_no' => 'SUP-X',
    'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL, 'supplier_id' => '999999999'], $U));

$suppliers->updateSupplier($supId, ['name' => "Test Supplier $sfx", 'contact' => null, 'phone' => null, 'email' => null, 'address' => null, 'active' => 0]);
rejects('inactive (not approved) supplier cannot be used', fn() => rcv(['existing_chemical_id' => $sid, 'lot_batch_no' => 'SUP-002',
    'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL, 'supplier_id' => (string) $supId], $U));
$rows = ReportService::build($conn, 'by-supplier')['rows'];
check('by-supplier report lists the supplier with its chemical code', (bool) array_filter($rows, fn($r) => $r[0] === "Test Supplier $sfx" && preg_match('#^NARA/ACL/ETH/\d{2,}$#', $r[1])));

echo "Automatic chemical codes  NARA/ACL/<abbreviation>/<sequence>\n";
check('abbreviation is suggested from the name (Acetone -> ACT, Ethanol -> ETH, Methanol -> MTH)',
    StockHelper::suggestAbbreviation('Acetone') === 'ACT' && StockHelper::suggestAbbreviation('Ethanol') === 'ETH' && StockHelper::suggestAbbreviation('Methanol') === 'MTH');
$c1 = $sc['chemical_code'];
check("first receipt got a code in the standard format ($c1)", (bool) preg_match('#^NARA/ACL/ETH/\d{2,}$#', $c1));
$c2 = rcv(['existing_chemical_id' => $sid, 'lot_batch_no' => 'COD-2', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL])['chemical_code'];
$c3 = rcv(['existing_chemical_id' => $sid, 'lot_batch_no' => 'COD-3', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL])['chemical_code'];
check("every new batch increments the sequence ($c1 -> $c2 -> $c3)", seqOf($c2) === seqOf($c1) + 1 && seqOf($c3) === seqOf($c2) + 1);
check('code is stored on the receipt and unique', (int) $conn->query("SELECT COUNT(*) FROM receipts WHERE chemical_code IN ('$c1','$c2','$c3')")->fetch_row()[0] === 3);

$prev = InventoryService::previewCode($conn, $sid, '', '', '');
$c4 = rcv(['existing_chemical_id' => $sid, 'lot_batch_no' => 'COD-4', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL])['chemical_code'];
check("preview shows the code the next receipt really gets ({$prev['code']})", $prev['code'] === $c4);
check('preview does not reserve a number', InventoryService::previewCode($conn, $sid, '', '', '')['code'] === ChemicalCodeService::format('ACL', 'ETH', seqOf($c4) + 1));

$other = rcv(['chemical_name' => "Methanol $sfx", 'category_id' => $cat, 'lot_batch_no' => 'MET-1', 'received_date' => today(), 'unit_pack_size' => '2.5', 'number_of_packs' => '1', 'unit_id' => $unitL]);
check('a different chemical has its own counter (MTH)', (bool) preg_match('#^NARA/ACL/MTH/\d{2,}$#', $other['chemical_code']));
$typed = rcv(['chemical_name' => "Hydrochloric Acid $sfx", 'abbreviation' => 'hcl', 'category_id' => $cat, 'lot_batch_no' => 'HCL-1', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL]);
check('abbreviation typed by staff is used (upper-cased)', (bool) preg_match('#^NARA/ACL/HCL/\d{2,}$#', $typed['chemical_code']));
check('abbreviation is saved on the chemical', $chemicals->getChemicalById($typed['chemical_id'])['abbreviation'] === 'HCL');
rejects('abbreviation too short', fn() => rcv(['chemical_name' => "Zinc $sfx", 'abbreviation' => 'Z', 'category_id' => $cat, 'lot_batch_no' => 'Z-1', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL]));
rejects('abbreviation with symbols', fn() => rcv(['chemical_name' => "Zinc $sfx", 'abbreviation' => 'ZN/1', 'category_id' => $cat, 'lot_batch_no' => 'Z-1', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL]));
rejects('unknown laboratory / section', fn() => rcv(['existing_chemical_id' => $sid, 'lot_batch_no' => 'SEC-1', 'lab_section' => 'XYZ', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL]));

// a receipt that fails after taking its number must give the number back (no gaps)
$before = ChemicalCodeService::preview($conn, 'ACL', 'ETH');
try { Transaction::run($conn, function () use ($conn) { ChemicalCodeService::generate($conn, 'ACL', 'ETH'); throw new RuntimeException('simulated failure'); }); } catch (RuntimeException $e) {}
check('a rolled-back receipt does not burn a sequence number', ChemicalCodeService::preview($conn, 'ACL', 'ETH') === $before);

// older chemicals without an abbreviation get one on their next receipt
$legacy = $chemicals->insertChemical(['name' => "Legacy Reagent $sfx", 'abbreviation' => null, 'category_id' => $cat, 'cas' => null, 'concentration' => null, 'brand_id' => null, 'threshold' => '0.00', 'remarks' => null]);
$lg = rcv(['existing_chemical_id' => $legacy, 'lot_batch_no' => 'LEG-1', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL]);
check('chemical with no abbreviation gets one (LGC) + a code on its next receipt', $chemicals->getChemicalById($legacy)['abbreviation'] === 'LGC' && str_starts_with($lg['chemical_code'], 'NARA/ACL/LGC/'));

check('search finds a chemical by its chemical code', in_array($sid, array_column($chemicals->getAllChemicals(['search' => $c2]), 'chemical_id')));
$open = array_filter($receipts->openBatches(), fn($b) => $b['chemical_code'] === $c2);
check('open batches expose the chemical code', count($open) === 1);

echo "Volume / weight units and totals\n";
$types = array_column($unitsAll = (new UnitModel($conn))->listAll(), 'unit_type', 'abbreviation');
check('units are typed: L, mL = Volume; kg, g, mg = Weight', $types['L'] === 'Volume' && $types['mL'] === 'Volume' && $types['kg'] === 'Weight' && $types['g'] === 'Weight' && $types['mg'] === 'Weight');
$unitKg = null; foreach ($unitsAll as $u) if ($u['abbreviation'] === 'kg') $unitKg = (int) $u['unit_id'];
$w = rcv(['chemical_name' => "Sodium Chloride $sfx", 'category_id' => $cat, 'lot_batch_no' => 'W-1', 'received_date' => today(), 'unit_pack_size' => '0.25', 'number_of_packs' => '6', 'unit_id' => $unitKg]);
check('weight: 0.25 kg x 6 packs = 1.5 kg total received and balance', abs(balance($w['chemical_id']) - 1.5) < 0.0001 && $chemicals->getChemicalById($w['chemical_id'])['unit'] === 'kg');
rejects('a kg chemical cannot be received in litres', fn() => rcv(['existing_chemical_id' => $w['chemical_id'], 'lot_batch_no' => 'W-2', 'received_date' => today(), 'unit_pack_size' => '1', 'number_of_packs' => '1', 'unit_id' => $unitL]));
check('dates use the configured format (14/10/2026)', StockHelper::fmtDate('2026-10-14') === '14/10/2026');

echo "Usage / issue record: Issued By + Issued To\n";
$iu = usg(['chemical_id' => $sid, 'quantity_used' => '1', 'usage_date' => today(), 'issued_to' => 'Analyst B', 'purpose_remarks' => 'Post-harvest sample analysis'], 5);
$row = $conn->query("SELECT issued_by_user_id, issued_to, issued_to_user_id, purpose_remarks FROM usage_transactions ORDER BY usage_id DESC LIMIT 1")->fetch_assoc();
check('Issued By defaults to the user recording it, Issued To + purpose are stored', (int) $row['issued_by_user_id'] === 5 && $row['issued_to'] === 'Analyst B' && $row['issued_to_user_id'] === null && $row['purpose_remarks'] === 'Post-harvest sample analysis');
check('usage result carries the chemical code of the batch it came from', preg_match('#^NARA/ACL/ETH/\d{2,}$#', (string) $iu['draws'][0]['code']) === 1);
rejects('Issued To is required', fn() => UsageService::record($conn, ['chemical_id' => $sid, 'quantity_used' => '1', 'usage_date' => today()], $U));
rejects('Issued To is required (blank)', fn() => UsageService::record($conn, ['chemical_id' => $sid, 'quantity_used' => '1', 'usage_date' => today(), 'issued_to' => '   '], $U));
rejects('Issued To too long', fn() => usg(['chemical_id' => $sid, 'quantity_used' => '1', 'usage_date' => today(), 'issued_to' => str_repeat('x', 151)]));
$pick = usg(['chemical_id' => $sid, 'quantity_used' => '0.5', 'usage_date' => today(), 'receipt_id' => $receipts->forChemical($sid)[0]['receipt_id']], $U);   // explicit batch
check('usage can target one specific batch by its code', $pick['draws'][0]['code'] === $receipts->forChemical($sid)[0]['chemical_code']);
$ur = ReportService::build($conn, 'usage-history');
check('usage report has Chemical code, Issued by, Issued to, Purpose columns', array_intersect(['Chemical code', 'Issued by', 'Issued to', 'Purpose / remarks'], $ur['columns']) === ['Chemical code', 'Issued by', 'Issued to', 'Purpose / remarks'] );
$reg = ReportService::build($conn, 'code-register');
check('chemical code register lists every code with balance', count($reg['rows']) >= 8 && in_array($c2, array_column($reg['rows'], 0), true));
$tr = ReportService::build($conn, 'transactions');
check('transaction report shows Issued rows with the receiver', (bool) array_filter($tr['rows'], fn($r) => $r[3] === 'Issued' && $r[8] === 'Analyst B'));

foreach ([$sid, $other['chemical_id'], $typed['chemical_id'], $legacy, $w['chemical_id']] as $cid) $conn->query("DELETE FROM chemicals WHERE chemical_id = $cid");
check('supplier with no receipts left can be deleted', $suppliers->receiptCount($supId) === 0);
$suppliers->deleteSupplier($supId);
check('supplier removed', $suppliers->getSupplierById($supId) === null);
$conn->query("DELETE FROM suppliers WHERE supplier_id = $defaultSupplier");

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
