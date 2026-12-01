<?php
namespace Inventory\Controllers;

require_once dirname(__DIR__) . '/Config/paths.php';
require_once INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_CONFIG . '/Database.php';
foreach (['QueryHelpers', 'ChemicalModel', 'ReceiptModel', 'UsageModel', 'LabReferenceModel'] as $m) require_once INVENTORY_MODELS . "/$m.php";
foreach (['StockHelper', 'Transaction', 'AlertService', 'UserDirectory', 'UsageService'] as $s) require_once INVENTORY_SERVICES . "/$s.php";
require_once INVENTORY_HELPERS . '/ValidationException.php';
require_once INVENTORY_HELPERS . '/Auth.php';

use Nara\Core\Database;
use Inventory\Helpers\ValidationException;
use Inventory\Models\ChemicalModel;
use Inventory\Models\LabReferenceModel;
use Inventory\Models\ReceiptModel;
use Inventory\Models\UsageModel;
use Inventory\Services\StockHelper;
use Inventory\Services\UsageService;
use Inventory\Services\UserDirectory;

// Controllers/UsageController.php - record chemical usage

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
            // stock map for the live balance preview: chemical id -> unit, balance, open batches
            $stock = [];
            foreach ((new ChemicalModel($conn))->forSelect() as $c) {
                $stock[$c['chemical_id']] = ['id' => (int) $c['chemical_id'], 'name' => $c['chemical_name'], 'unit' => $c['unit'],
                                             'balance' => (float) $c['balance'], 'batches' => []];
            }
            foreach ((new ReceiptModel($conn))->openBatches() as $b) {
                if (isset($stock[$b['chemical_id']])) {
                    $stock[$b['chemical_id']]['batches'][] = ['id' => (int) $b['receipt_id'], 'code' => $b['chemical_code'], 'lot' => $b['lot_batch_no'],
                                                              'balance' => (float) $b['balance'], 'expiry' => $b['expiry_date']];
                }
            }

            $recent = (new UsageModel($conn))->recent(8);
            $names  = UserDirectory::names($conn, array_column($recent, 'issued_by_user_id'));
            foreach ($recent as &$u) {
                $u['usage_date_fmt'] = StockHelper::fmtDate($u['usage_date']);
                $u['quantity_fmt']   = StockHelper::fmtQty($u['quantity_used']);
                $u['issued_by']      = $names[(int) $u['issued_by_user_id']] ?? '';
                $u['issued_to']      = $u['issued_to'] ?? '';
            }
            unset($u);

            echo json_encode(['status' => 'success', 'data' => [
                'stock'    => array_values($stock),
                'refCodes' => (new LabReferenceModel($conn))->codes(),
                'users'    => UserDirectory::options($conn),
                'me'       => ['id' => $me['id'], 'name' => $me['name']],
                'today'    => StockHelper::today(),
                'recent'   => $recent,
            ]]);
            break;

        // ========== QUICK-ISSUE DIALOG (chemical details page) ==========
        case 'getIssueContext':
            echo json_encode(['status' => 'success', 'data' => [
                'refCodes' => (new LabReferenceModel($conn))->codes(),
                'users'    => UserDirectory::options($conn),
                'me'       => ['id' => $me['id'], 'name' => $me['name']],
                'today'    => StockHelper::today(),
            ]]);
            break;

        // ========== SAVE USAGE ==========
        case 'save':
            $result = UsageService::record($conn, $_POST, $me['id']);
            inventoryAudit($result['audit']);

            $parts = array_map(fn($d) => StockHelper::fmtQty($d['cents'] / 100) . " {$d['unit']} from " . ($d['code'] ? "{$d['code']} (batch {$d['lot']})" : "batch {$d['lot']}"), $result['draws']);
            echo json_encode(['status' => 'success', 'message' => 'Usage recorded: ' . implode(', ', $parts) . '.', 'draws' => $result['draws']]);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (ValidationException $e) {
    echo json_encode(['status' => 'error', 'message' => implode(' ', $e->errors), 'errors' => $e->errors]);
} catch (\Exception $e) {
    error_log('UsageController Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => inventoryErrorMessage($e)]);
}
