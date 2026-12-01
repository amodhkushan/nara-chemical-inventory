<?php
namespace Inventory\Controllers;

require_once dirname(__DIR__) . '/Config/paths.php';
require_once INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_CONFIG . '/Database.php';
foreach (['QueryHelpers', 'ChemicalModel', 'ReportModel', 'ExportHistoryModel'] as $m) require_once INVENTORY_MODELS . "/$m.php";
foreach (['StockHelper', 'UserDirectory', 'ReportService', 'CsvExporter'] as $s) require_once INVENTORY_SERVICES . "/$s.php";
require_once INVENTORY_HELPERS . '/Auth.php';

use Nara\Core\Database;
use Inventory\Models\ExportHistoryModel;
use Inventory\Services\CsvExporter;
use Inventory\Services\ReportService;

// Controllers/ReportController.php - report catalogue, on-screen report, CSV export

// CSV download is a plain GET link (no JSON body), everything else is a POST action
$isExport = ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'export');

inventoryApiGuard();

$db     = new Database();
$conn   = $db->connect();
$action = $isExport ? 'export' : ($_POST['action'] ?? '');
$type   = $isExport ? ($_GET['type'] ?? '') : ($_POST['type'] ?? '');
$me     = \Inventory\Helpers\Auth::user();

try {
    switch ($action) {
        // ========== CATALOGUE ==========
        case 'getCatalogue':
            echo json_encode(['status' => 'success', 'data' => ReportService::catalogue()]);
            break;

        // ========== ON-SCREEN REPORT ==========
        case 'getReport':
            $report = ReportService::build($conn, $type);
            if (!$report) { echo json_encode(['status' => 'error', 'message' => 'Unknown report']); break; }
            echo json_encode(['status' => 'success', 'data' => $report]);
            break;

        // ========== CSV EXPORT ==========
        case 'export':
            $report = ReportService::build($conn, $type);
            if (!$report) { http_response_code(404); header('Content-Type: application/json'); echo json_encode(['status' => 'error', 'message' => 'Unknown report']); break; }
            (new ExportHistoryModel($conn))->logExport($me['id'], $type, 'CSV');
            try { \Nara\Core\AuditLogger::log('export', 'export_logs', 0, [], ['report' => $type, 'format' => 'CSV']); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            CsvExporter::send($type . '-' . date('Ymd-His') . '.csv', $report['columns'], $report['rows']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (\Exception $e) {
    error_log('ReportController Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => inventoryErrorMessage($e)]);
}
