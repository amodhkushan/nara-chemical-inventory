<?php
namespace Inventory\Controllers;

require_once dirname(__DIR__) . '/Config/paths.php';
require_once INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_CONFIG . '/Database.php';
foreach (['QueryHelpers', 'ChemicalModel', 'ReceiptModel', 'CategoryModel', 'BrandModel', 'UnitModel', 'LabReferenceModel', 'SupplierModel', 'ChemicalCodeModel'] as $m) require_once INVENTORY_MODELS . "/$m.php";
foreach (['StockHelper', 'Transaction', 'AlertService', 'UserDirectory', 'ChemicalCodeService', 'InventoryService'] as $s) require_once INVENTORY_SERVICES . "/$s.php";
require_once INVENTORY_HELPERS . '/ValidationException.php';
require_once INVENTORY_HELPERS . '/Auth.php';

use Nara\Core\Database;
use Inventory\Helpers\ValidationException;
use Inventory\Models\BrandModel;
use Inventory\Models\CategoryModel;
use Inventory\Models\ChemicalModel;
use Inventory\Models\LabReferenceModel;
use Inventory\Models\ReceiptModel;
use Inventory\Models\SupplierModel;
use Inventory\Models\UnitModel;
use Inventory\Services\InventoryService;
use Inventory\Services\StockHelper;
use Inventory\Services\UserDirectory;

// Controllers/ReceiveController.php - receive a chemical / add a batch

inventoryApiGuard();
inventoryApiRequireLevel('write');

$db     = new Database();
$conn   = $db->connect();
$action = $_POST['action'] ?? '';
$me     = \Inventory\Helpers\Auth::user();

try {
    switch ($action) {
        // ========== FORM DATA ==========
        case 'getFormData':
            $chemicals = array_map(fn($c) => [
                'id'      => (int) $c['chemical_id'],
                'name'    => $c['chemical_name'],
                'cas'     => $c['cas_number'],
                'brand'   => $c['brand_name'],
                'conc'    => $c['concentration'],
                'abbr'    => $c['abbreviation'] ?: StockHelper::suggestAbbreviation($c['chemical_name']),
                'unit_id' => $c['unit_id'] ? (int) $c['unit_id'] : null,
                'unit'    => $c['unit'],
                'balance' => StockHelper::fmtQty($c['balance']),
            ], (new ChemicalModel($conn))->forSelect());

            $recent = (new ReceiptModel($conn))->recent(6);
            foreach ($recent as &$r) {
                $r['received_date_fmt'] = StockHelper::fmtDate($r['received_date']);
                $r['quantity_fmt']      = StockHelper::fmtQty($r['total_received_quantity']);
            }
            unset($r);

            echo json_encode(['status' => 'success', 'data' => [
                'chemicals'  => $chemicals,
                'categories' => (new CategoryModel($conn))->listAll(),
                'units'      => (new UnitModel($conn))->listAll(),
                'brands'     => (new BrandModel($conn))->names(),
                'refCodes'   => (new LabReferenceModel($conn))->codes(),
                'suppliers'  => (new SupplierModel($conn))->activeOptions(),
                'integrity'  => InventoryService::INTEGRITY,
                'sections'   => \Inventory\Services\ChemicalCodeService::sections(),
                'defaultSection' => \Inventory\Services\ChemicalCodeService::defaultSection(),
                'institution'    => \Inventory\Services\ChemicalCodeService::institution(),
                'users'      => UserDirectory::options($conn),
                'me'         => ['id' => $me['id'], 'name' => $me['name']],
                'today'      => StockHelper::today(),
                'recent'     => $recent,
            ]]);
            break;

        // ========== NEXT CHEMICAL CODE (preview, not reserved) ==========
        case 'previewCode':
            $preview = InventoryService::previewCode($conn, intval($_POST['existing_chemical_id'] ?? 0), (string) ($_POST['abbreviation'] ?? ''),
                                                     (string) ($_POST['chemical_name'] ?? ''), (string) ($_POST['lab_section'] ?? ''));
            echo json_encode(['status' => 'success', 'data' => $preview]);
            break;

        // ========== SAVE RECEIPT ==========
        case 'save':
            $result = InventoryService::receive($conn, $_POST, $me['id']);
            inventoryAudit($result['audit']);
            echo json_encode([
                'status'      => 'success',
                'message'     => ($result['created'] ? 'Chemical registered and receipt saved.' : 'Receipt saved. The balance has been updated.')
                                 . ' Chemical code: ' . $result['chemical_code'],
                'chemical_code' => $result['chemical_code'],
                'chemical_id' => $result['chemical_id'],
                'receipt_id'  => $result['receipt_id'],
            ]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (ValidationException $e) {
    echo json_encode(['status' => 'error', 'message' => implode(' ', $e->errors), 'errors' => $e->errors]);
} catch (\Exception $e) {
    error_log('ReceiveController Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => inventoryErrorMessage($e)]);
}
