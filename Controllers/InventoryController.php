<?php
namespace Inventory\Controllers;

require_once dirname(__DIR__) . '/Config/paths.php';
require_once INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_CONFIG . '/Database.php';
foreach (['QueryHelpers', 'ChemicalModel', 'ReceiptModel', 'UsageModel', 'CategoryModel', 'BrandModel'] as $m) require_once INVENTORY_MODELS . "/$m.php";
foreach (['StockHelper', 'Transaction', 'AlertService', 'UserDirectory', 'InventoryService'] as $s) require_once INVENTORY_SERVICES . "/$s.php";
require_once INVENTORY_HELPERS . '/ValidationException.php';
require_once INVENTORY_HELPERS . '/Auth.php';

use Nara\Core\Database;
use Inventory\Helpers\ValidationException;
use Inventory\Models\BrandModel;
use Inventory\Models\CategoryModel;
use Inventory\Models\ChemicalModel;
use Inventory\Models\ReceiptModel;
use Inventory\Models\UsageModel;
use Inventory\Services\AlertService;
use Inventory\Services\InventoryService;
use Inventory\Services\StockHelper;
use Inventory\Services\UserDirectory;

// Controllers/InventoryController.php - dashboard list, chemical details, edit

inventoryApiGuard();

$db     = new Database();
$conn   = $db->connect();
$model  = new ChemicalModel($conn);
$action = $_POST['action'] ?? '';
$me     = \Inventory\Helpers\Auth::user();

try {
    switch ($action) {
        // ========== FETCH ALL (dashboard table) ==========
        case 'fetchAll':
            AlertService::syncAll($conn);
            $rows = $model->getAllChemicals([
                'search'   => trim($_POST['search'] ?? ''),
                'category' => $_POST['category'] ?? '',
                'stock'    => $_POST['stock'] ?? '',
                'expiry'   => $_POST['expiry'] ?? '',
                'sort'     => $_POST['sort'] ?? 'name_asc',
            ]);
            $rows = array_map([StockHelper::class, 'decorateChemical'], $rows);
            echo json_encode(['status' => 'success', 'data' => $rows, 'total' => count($rows)]);
            break;

        // ========== STATISTICS (KPI cards) ==========
        case 'getStatistics':
            echo json_encode(['status' => 'success', 'data' => $model->getStatistics()]);
            break;

        // ========== FILTER LISTS ==========
        case 'getFilters':
            echo json_encode(['status' => 'success', 'data' => ['categories' => (new CategoryModel($conn))->listAll()]]);
            break;

        // ========== DETAILS (chemical + batches + receipts + usage) ==========
        case 'getDetails':
            $id   = intval($_POST['chemical_id'] ?? 0);
            $chem = $model->getChemicalById($id);
            if (!$chem) { echo json_encode(['status' => 'error', 'message' => 'Chemical not found']); break; }

            $receipts = (new ReceiptModel($conn))->forChemical($id);
            $usage    = (new UsageModel($conn))->forChemical($id);
            $names    = UserDirectory::names($conn, array_merge(array_column($receipts, 'received_by_user_id'), array_column($usage, 'issued_by_user_id')));

            foreach ($receipts as &$r) {
                $r['received_date_fmt'] = StockHelper::fmtDate($r['received_date']);
                $r['expiry_fmt']        = StockHelper::fmtDate($r['expiry_date']);
                $r['expiry_state']      = StockHelper::expiryState($r['expiry_date']);
                $r['days_to_expiry']    = StockHelper::daysUntil($r['expiry_date']);
                $r['pack_fmt']          = StockHelper::fmtQty($r['unit_pack_size']) . ' ' . $r['unit'] . ' × ' . $r['number_of_packs'];
                $r['received_fmt']      = StockHelper::fmtQty($r['total_received_quantity']);
                $r['used_fmt']          = StockHelper::fmtQty($r['total_used']);
                $r['balance_fmt']       = StockHelper::fmtQty($r['balance']);
                $r['is_empty']          = (float) $r['balance'] <= 0;
                $r['received_by']       = $names[(int) $r['received_by_user_id']] ?? '';
            }
            unset($r);
            foreach ($usage as &$u) {
                $u['usage_date_fmt'] = StockHelper::fmtDate($u['usage_date']);
                $u['quantity_fmt']   = StockHelper::fmtQty($u['quantity_used']);
                $u['issued_by']      = $names[(int) $u['issued_by_user_id']] ?? '';
                $u['issued_to']      = $u['issued_to'] ?? '';
            }
            unset($u);

            echo json_encode(['status' => 'success', 'data' => [
                'chemical' => StockHelper::decorateChemical($chem),
                'receipts' => $receipts,
                'usage'    => $usage,
            ]]);
            break;

        // ========== EDIT FORM DATA (manage) ==========
        case 'getEditData':
            inventoryApiRequireLevel('manage');
            $id   = intval($_POST['chemical_id'] ?? 0);
            $chem = $model->getChemicalById($id);
            if (!$chem) { echo json_encode(['status' => 'error', 'message' => 'Chemical not found']); break; }
            echo json_encode(['status' => 'success', 'data' => [
                'chemical'   => StockHelper::decorateChemical($chem),
                'categories' => (new CategoryModel($conn))->listAll(),
                'brands'     => (new BrandModel($conn))->names(),
            ]]);
            break;

        // ========== UPDATE (manage) ==========
        case 'update':
            inventoryApiRequireLevel('manage');
            $id   = intval($_POST['chemical_id'] ?? 0);
            $chem = $model->getChemicalById($id);
            if (!$chem) { echo json_encode(['status' => 'error', 'message' => 'Chemical not found']); break; }
            $result = InventoryService::updateChemical($conn, $id, $_POST, $me['id']);
            inventoryAudit($result['audit']);
            echo json_encode(['status' => 'success', 'message' => 'Chemical updated successfully', 'chemical_id' => $id]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (ValidationException $e) {
    echo json_encode(['status' => 'error', 'message' => implode(' ', $e->errors), 'errors' => $e->errors]);
} catch (\Exception $e) {
    error_log('InventoryController Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => inventoryErrorMessage($e)]);
}
