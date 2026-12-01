<?php
namespace Inventory\Controllers;

require_once dirname(__DIR__) . '/Config/paths.php';
require_once INVENTORY_MIDDLEWARE . '/api-guard.php';
require_once INVENTORY_MODELS . '/QueryHelpers.php';
require_once INVENTORY_MODELS . '/CategoryModel.php';

use Inventory\Models\CategoryModel;

// Controllers/CategoryController.php

inventoryApiGuard();
inventoryApiRequireLevel('manage');

$model  = new CategoryModel();
$action = $_POST['action'] ?? '';

/** @return string[] */
$validate = function (string $name, ?string $desc, int $exceptId) use ($model): array {
    $e = [];
    if ($name === '' || mb_strlen($name) > 100) $e[] = 'Category name is required (max 100 characters).';
    elseif ($model->nameTaken($name, $exceptId)) $e[] = "A category named \"$name\" already exists.";
    if ($desc !== null && mb_strlen($desc) > 255) $e[] = 'Description is too long (max 255 characters).';
    return $e;
};

try {
    switch ($action) {
        // ========== FETCH ALL ==========
        case 'fetchAll':
            $result = $model->getAllCategories([
                'search' => trim($_POST['search'] ?? ''),
                'usage'  => $_POST['usage'] ?? 'all',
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
            $name = trim($_POST['category_name'] ?? '');
            $desc = trim($_POST['description'] ?? '') ?: null;
            if ($errors = $validate($name, $desc, 0)) {
                echo json_encode(['status' => 'error', 'message' => implode(' ', $errors), 'errors' => $errors]);
                break;
            }
            $id = $model->insertCategory($name, $desc);
            echo json_encode(['status' => 'success', 'message' => 'Category added successfully', 'category_id' => $id]);
            try { \Nara\Core\AuditLogger::created('categories', $id, ['category_name' => $name]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        // ========== UPDATE ==========
        case 'update':
            $id   = intval($_POST['category_id'] ?? 0);
            $name = trim($_POST['category_name'] ?? '');
            $desc = trim($_POST['description'] ?? '') ?: null;
            $current = $model->getCategoryById($id);
            if (!$current) { echo json_encode(['status' => 'error', 'message' => 'Category not found']); break; }
            if ($errors = $validate($name, $desc, $id)) {
                echo json_encode(['status' => 'error', 'message' => implode(' ', $errors), 'errors' => $errors]);
                break;
            }
            $model->updateCategory($id, $name, $desc);
            echo json_encode(['status' => 'success', 'message' => 'Category updated successfully']);
            try { \Nara\Core\AuditLogger::updated('categories', $id, ['category_name' => $current['category_name']], ['category_name' => $name]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        // ========== DELETE ==========
        case 'delete':
            $id = intval($_POST['category_id'] ?? 0);
            $current = $model->getCategoryById($id);
            if (!$current) { echo json_encode(['status' => 'error', 'message' => 'Category not found']); break; }
            if ($model->chemicalCount($id) > 0) {
                echo json_encode(['status' => 'warning', 'message' => 'This category is used by chemicals and cannot be deleted.']);
                break;
            }
            $model->deleteCategory($id);
            echo json_encode(['status' => 'success', 'message' => 'Category deleted successfully']);
            try { \Nara\Core\AuditLogger::deleted('categories', $id, ['category_name' => $current['category_name']]); } catch (\Exception $e) { error_log('[Audit] ' . $e->getMessage()); }
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
            break;
    }
} catch (\Exception $e) {
    error_log('CategoryController Error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => inventoryErrorMessage($e)]);
}
