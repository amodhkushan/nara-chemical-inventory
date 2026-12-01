<?php
namespace Inventory\Controllers;

require_once dirname(__DIR__) . '/Config/paths.php';
require_once INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_MODELS . '/QueryHelpers.php';
require_once INVENTORY_MODELS . '/SupplierModel.php';

use Inventory\Models\SupplierModel;

// Controllers/SupplierController.php

inventoryApiGuard();
inventoryApiRequireLevel('manage');

$model  = new SupplierModel();
$action = $_POST['action'] ?? '';

$input = function (): array {
    $clean = fn(string $k) => trim($_POST[$k] ?? '') ?: null;
    return [
        'name'    => trim($_POST['supplier_name'] ?? ''),
        'contact' => $clean('contact_person'),
        'phone'   => $clean('phone'),
        'email'   => $clean('email'),
        'address' => $clean('address'),
        'active'  => (($_POST['is_active'] ?? '1') === '0') ? 0 : 1,
    ];
};

/** @return string[] */
$validate = function (array $d, int $exceptId) use ($model): array {
    $e = [];
    if ($d['name'] === '' || mb_strlen($d['name']) > 150) $e[] = 'Supplier name is required (max 150 characters).';
    elseif ($model->nameTaken($d['name'], $exceptId))      $e[] = "A supplier named \"{$d['name']}\" already exists.";
    if ($d['contact'] && mb_strlen($d['contact']) > 100)  $e[] = 'Contact person is too long (max 100 characters).';
    if ($d['phone'] && (mb_strlen($d['phone']) > 30 || !preg_match('/^[0-9+\-\s().]+$/', $d['phone']))) {
        $e[] = 'Phone may contain digits, spaces and + - ( ) . only (max 30 characters).';
    }
    if ($d['email'] && (mb_strlen($d['email']) > 150 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL))) {
        $e[] = 'Enter a valid email address (max 150 characters).';
    }
    if ($d['address'] && mb_strlen($d['address']) > 500)  $e[] = 'Address is too long (max 500 characters).';
    return $e;
};

try {
    switch ($action) {
        // ========== FETCH ALL ==========
        case 'fetchAll':
            $result = $model->getAllSuppliers([
                'search' => trim($_POST['search'] ?? ''),
                'status' => $_POST['status'] ?? 'all',
                'sort'   => $_POST['sort'] ?? 'name',
            ]);
            echo json_encode(['status' => 'success', 'data' => $result['data'], 'total' => $result['total']]);
            break;

        // ========== STATISTICS ==========
        case 'getStatistics':
            echo json_encode(['status' => 'success', 'data' => $model->getStatistics()]);
            break;

        // ========== INSERT ==========
        case 'insert':
            $d = $input();
            if ($errors = $validate($d, 0)) {
                echo json_encode(['status' => 'error', 'message' => implode(' ', $errors), 'errors' => $errors]);
                break;
            }
            $id = $model->insertSupplier($d);
            echo json_encode(['status' => 'success', 'message' => 'Supplier added successfully', 'supplier_id' => $id]);
            try { \Nara\Core\AuditLogger::created('suppliers', $id, ['supplier_name' => $d['name']]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        // ========== UPDATE ==========
        case 'update':
            $id = intval($_POST['supplier_id'] ?? 0);
            $current = $model->getSupplierById($id);
            if (!$current) { echo json_encode(['status' => 'error', 'message' => 'Supplier not found']); break; }
            $d = $input();
            if ($errors = $validate($d, $id)) {
                echo json_encode(['status' => 'error', 'message' => implode(' ', $errors), 'errors' => $errors]);
                break;
            }
            $model->updateSupplier($id, $d);
            echo json_encode(['status' => 'success', 'message' => 'Supplier updated successfully']);
            try { \Nara\Core\AuditLogger::updated('suppliers', $id, ['supplier_name' => $current['supplier_name']], ['supplier_name' => $d['name']]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        // ========== TOGGLE STATUS ==========
        case 'toggleStatus':
            $id = intval($_POST['supplier_id'] ?? 0);
            $isActive = intval($_POST['is_active'] ?? 1);
            if (!$model->getSupplierById($id)) { echo json_encode(['status' => 'error', 'message' => 'Supplier not found']); break; }
            $model->toggleStatus($id, $isActive);
            echo json_encode(['status' => 'success', 'message' => $isActive ? 'Supplier activated' : 'Supplier deactivated']);
            try { \Nara\Core\AuditLogger::log('toggle', 'suppliers', $id, [], ['is_active' => $isActive]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        // ========== DELETE ==========
        case 'delete':
            $id = intval($_POST['supplier_id'] ?? 0);
            $current = $model->getSupplierById($id);
            if (!$current) { echo json_encode(['status' => 'error', 'message' => 'Supplier not found']); break; }
            if ($model->receiptCount($id) > 0) {
                echo json_encode(['status' => 'warning', 'message' => 'This supplier has receipts. Mark it inactive instead of deleting it.']);
                break;
            }
            $model->deleteSupplier($id);
            echo json_encode(['status' => 'success', 'message' => 'Supplier deleted successfully']);
            try { \Nara\Core\AuditLogger::deleted('suppliers', $id, ['supplier_name' => $current['supplier_name']]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (\Exception $e) {
    error_log('SupplierController Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => inventoryErrorMessage($e)]);
}
