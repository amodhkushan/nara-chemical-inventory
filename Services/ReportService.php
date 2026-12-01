<?php
namespace Inventory\Services;

use Inventory\Models\ChemicalModel;
use Inventory\Models\ReportModel;

/** The basic reports from the scope document. Each returns ['type','title','columns','rows']. */
class ReportService
{
    public const TYPES = [
        'current-inventory'   => ['Current chemical inventory (A–Z)',  'Every chemical with category, current balance, expiry and status.'],
        'balance-by-chemical' => ['Current balance by chemical',        'Total received, total used and remaining quantity per chemical.'],
        'by-category'         => ['Inventory by category',              'Chemicals grouped by category with current balance.'],
        'receiving-history'   => ['Chemical receiving history',         'Every receipt with batch, pack and package details.'],
        'usage-history'       => ['Chemical usage history',             'Every usage record with batch, user and purpose.'],
        'transactions'        => ['Chemical transaction history',       'Receipts and usage combined in date order.'],
        'by-supplier'         => ['Receipts by supplier',               'Every receipt grouped by supplier, with chemical code, batch, quantity and date.'],
        'code-register'       => ['Chemical code register',             'Every chemical code with chemical, batch, supplier, quantity received and balance left.'],
    ];

    public static function catalogue(): array
    {
        $out = [];
        foreach (self::TYPES as $key => [$title, $desc]) $out[] = ['type' => $key, 'title' => $title, 'description' => $desc];
        return $out;
    }

    public static function build(\mysqli $conn, string $type): ?array
    {
        if (!isset(self::TYPES[$type])) return null;
        [$title] = self::TYPES[$type];
        $fn = 'r_' . str_replace('-', '_', $type);
        [$cols, $rows] = self::$fn($conn);
        return ['type' => $type, 'title' => $title, 'columns' => $cols, 'rows' => $rows];
    }

    private static function status(array $c): string
    {
        $s = [];
        $st = StockHelper::stockState((float) $c['balance'], (float) $c['minimum_stock_threshold']);
        if ($st === 'low') $s[] = 'Low stock'; elseif ($st === 'out') $s[] = 'No stock';
        $ex = StockHelper::expiryState($c['nearest_expiry']);
        if ($ex === 'expired') $s[] = 'Expired'; elseif ($ex === 'soon') $s[] = 'Expiring soon';
        return $s ? implode(', ', $s) : 'OK';
    }

    private static function r_current_inventory(\mysqli $conn): array
    {
        $rows = [];
        foreach ((new ChemicalModel($conn))->getAllChemicals(['sort' => 'name_asc']) as $c) {
            $rows[] = [$c['chemical_name'], $c['category_name'], $c['cas_number'] ?? '', $c['brand_name'] ?? '',
                       StockHelper::fmtQty($c['balance']), $c['unit'] ?? '', StockHelper::fmtDate($c['nearest_expiry']), self::status($c)];
        }
        return [['Chemical', 'Category', 'CAS No.', 'Brand', 'Balance', 'Unit', 'Nearest expiry', 'Status'], $rows];
    }

    private static function r_balance_by_chemical(\mysqli $conn): array
    {
        $rows = [];
        foreach ((new ChemicalModel($conn))->getAllChemicals(['sort' => 'name_asc']) as $c) {
            $rows[] = [$c['chemical_name'], StockHelper::fmtQty($c['total_received']), StockHelper::fmtQty($c['total_used']),
                       StockHelper::fmtQty($c['balance']), $c['unit'] ?? ''];
        }
        return [['Chemical', 'Total received', 'Total used', 'Current balance', 'Unit'], $rows];
    }

    private static function r_by_category(\mysqli $conn): array
    {
        $all = (new ChemicalModel($conn))->getAllChemicals(['sort' => 'name_asc']);
        usort($all, fn($a, $b) => strcasecmp($a['category_name'], $b['category_name']) ?: strcasecmp($a['chemical_name'], $b['chemical_name']));
        $rows = [];
        foreach ($all as $c) $rows[] = [$c['category_name'], $c['chemical_name'], StockHelper::fmtQty($c['balance']), $c['unit'] ?? '', self::status($c)];
        return [['Category', 'Chemical', 'Current balance', 'Unit', 'Status'], $rows];
    }

    private static function r_receiving_history(\mysqli $conn): array
    {
        $data  = (new ReportModel($conn))->receivingHistory();
        $names = UserDirectory::names($conn, array_column($data, 'received_by_user_id'));
        $rows = [];
        foreach ($data as $r) {
            $rows[] = [$r['chemical_code'] ?? '', StockHelper::fmtDate($r['received_date']), $r['chemical_name'], $r['lot_batch_no'], StockHelper::fmtQty($r['unit_pack_size']),
                       $r['number_of_packs'], StockHelper::fmtQty($r['total_received_quantity']), $r['unit'], $r['package_integrity'],
                       StockHelper::fmtDate($r['expiry_date']), $names[(int) $r['received_by_user_id']], $r['reference_code'] ?? '',
                       $r['supplier_name'] ?? '', $r['remarks'] ?? ''];
        }
        return [['Chemical code', 'Date', 'Chemical', 'Lot / batch', 'Pack size', 'Packs', 'Total received', 'Unit', 'Package', 'Expiry', 'Received by', 'Lab ref.', 'Supplier', 'Remarks'], $rows];
    }

    private static function r_by_supplier(\mysqli $conn): array
    {
        $rows = [];
        foreach ((new ReportModel($conn))->bySupplier() as $r) {
            $rows[] = [$r['supplier'], $r['chemical_code'] ?? '', StockHelper::fmtDate($r['received_date']), $r['chemical_name'], $r['lot_batch_no'],
                       StockHelper::fmtQty($r['total_received_quantity']), $r['unit']];
        }
        return [['Supplier', 'Chemical code', 'Date', 'Chemical', 'Lot / batch', 'Quantity', 'Unit'], $rows];
    }

    private static function r_code_register(\mysqli $conn): array
    {
        $rows = [];
        foreach ((new ReportModel($conn))->codeRegister() as $r) {
            $rows[] = [$r['chemical_code'] ?? '', $r['chemical_name'], $r['lot_batch_no'], $r['supplier_name'] ?? '', StockHelper::fmtDate($r['received_date']),
                       StockHelper::fmtDate($r['expiry_date']), StockHelper::fmtQty($r['total_received_quantity']), StockHelper::fmtQty($r['balance']), $r['unit']];
        }
        return [['Chemical code', 'Chemical', 'Lot / batch', 'Supplier', 'Received', 'Expiry', 'Quantity received', 'Balance', 'Unit'], $rows];
    }

    private static function r_usage_history(\mysqli $conn): array
    {
        $data  = (new ReportModel($conn))->usageHistory();
        $names = UserDirectory::names($conn, array_column($data, 'issued_by_user_id'));
        $rows = [];
        foreach ($data as $u) {
            $rows[] = [StockHelper::fmtDate($u['usage_date']), $u['chemical_code'] ?? '', $u['chemical_name'], $u['lot_batch_no'], StockHelper::fmtQty($u['quantity_used']), $u['unit'],
                       $names[(int) $u['issued_by_user_id']], $u['issued_to'] ?? '', $u['reference_code'] ?? '', $u['purpose_remarks'] ?? ''];
        }
        return [['Date of use', 'Chemical code', 'Chemical', 'Lot / batch', 'Quantity used', 'Unit', 'Issued by', 'Issued to', 'Lab ref.', 'Purpose / remarks'], $rows];
    }

    private static function r_transactions(\mysqli $conn): array
    {
        $data  = (new ReportModel($conn))->transactions();
        $names = UserDirectory::names($conn, array_column($data, 'uid'));
        $rows = [];
        foreach ($data as $t) {
            $sign = $t['kind'] === 'Received' ? '+' : '−';
            $rows[] = [$t['chemical_name'], $t['code'] ?? '', StockHelper::fmtDate($t['d']), $t['kind'], $t['lot_batch_no'], $sign . StockHelper::fmtQty($t['qty']), $t['unit'],
                       $names[(int) $t['uid']], $t['issued_to'] ?? '', $t['reference_code'] ?? '', $t['note'] ?? ''];
        }
        return [['Chemical', 'Chemical code', 'Date', 'Type', 'Lot / batch', 'Quantity', 'Unit', 'Received / issued by', 'Issued to', 'Lab ref.', 'Remarks / purpose'], $rows];
    }
}
