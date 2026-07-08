<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

if ($method != 'GET') {
    jsonResponse(['status' => 'error', 'message' => 'Only GET method allowed'], 405);
}

$type = isset($_GET['type']) ? $_GET['type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

switch($type) {
    case 'stock':
        $query = "SELECT i.*, c.category_name 
                  FROM items i 
                  LEFT JOIN categories c ON i.id_categories = c.id_categories 
                  ORDER BY i.item_name";
        $result = $conn->query($query);
        
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $row['status'] = $row['stock'] == 0 ? 'Habis' : ($row['stock'] < 10 ? 'Menipis' : 'Aman');
            $items[] = $row;
        }
        
        jsonResponse([
            'status' => 'success',
            'type' => 'stock',
            'data' => $items
        ]);
        break;
        
    case 'transaction':
        $query = "SELECT t.*, i.item_name, i.unit, s.supplier_name 
                  FROM transactions t 
                  LEFT JOIN items i ON t.id_item = i.id_item 
                  LEFT JOIN supplier s ON t.id_supplier = s.id_supplier 
                  WHERE DATE(t.created_at) BETWEEN ? AND ?
                  ORDER BY t.created_at DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $transactions = [];
        $total_masuk = 0;
        $total_keluar = 0;
        
        while ($row = $result->fetch_assoc()) {
            if ($row['jenis_transaksi'] == 'masuk') {
                $total_masuk += $row['quantity'];
            } else {
                $total_keluar += $row['quantity'];
            }
            $transactions[] = $row;
        }
        
        jsonResponse([
            'status' => 'success',
            'type' => 'transaction',
            'period' => [
                'start' => $start_date,
                'end' => $end_date
            ],
            'summary' => [
                'total_masuk' => $total_masuk,
                'total_keluar' => $total_keluar,
                'total_transactions' => count($transactions)
            ],
            'data' => $transactions
        ]);
        break;
        
    case 'summary':
        $total_items = $conn->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
        $total_categories = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'];
        $total_suppliers = $conn->query("SELECT COUNT(*) as total FROM supplier")->fetch_assoc()['total'];
        
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions WHERE DATE(created_at) BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $total_transactions = $stmt->get_result()->fetch_assoc()['total'];
        
        $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM transactions WHERE jenis_transaksi='masuk' AND DATE(created_at) BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $total_in = $stmt->get_result()->fetch_assoc()['total'] ?: 0;
        
        $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM transactions WHERE jenis_transaksi='keluar' AND DATE(created_at) BETWEEN ? AND ?");
        $stmt->bind_param("ss", $start_date, $end_date);
        $stmt->execute();
        $total_out = $stmt->get_result()->fetch_assoc()['total'] ?: 0;
        
        $low_stock = $conn->query("SELECT COUNT(*) as total FROM items WHERE stock < 10")->fetch_assoc()['total'];
        
        $low_items_query = "SELECT i.*, c.category_name 
                            FROM items i 
                            LEFT JOIN categories c ON i.id_categories = c.id_categories 
                            WHERE i.stock < 10 
                            ORDER BY i.stock ASC 
                            LIMIT 10";
        $low_items_result = $conn->query($low_items_query);
        
        $low_stock_items = [];
        while ($row = $low_items_result->fetch_assoc()) {
            $low_stock_items[] = $row;
        }
        
        jsonResponse([
            'status' => 'success',
            'type' => 'summary',
            'period' => [
                'start' => $start_date,
                'end' => $end_date
            ],
            'summary' => [
                'total_items' => $total_items,
                'total_categories' => $total_categories,
                'total_suppliers' => $total_suppliers,
                'total_transactions' => $total_transactions,
                'total_in' => $total_in,
                'total_out' => $total_out,
                'low_stock_count' => $low_stock
            ],
            'low_stock_items' => $low_stock_items
        ]);
        break;
        
    case 'dashboard':
        $total_items = $conn->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
        $total_categories = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'];
        $total_suppliers = $conn->query("SELECT COUNT(*) as total FROM supplier")->fetch_assoc()['total'];
        $today_transactions = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];
        
        $low_stock_query = "SELECT i.*, c.category_name 
                            FROM items i 
                            LEFT JOIN categories c ON i.id_categories = c.id_categories 
                            WHERE i.stock < 10 
                            ORDER BY i.stock ASC 
                            LIMIT 5";
        $low_stock_result = $conn->query($low_stock_query);
        $low_stock_items = [];
        while ($row = $low_stock_result->fetch_assoc()) {
            $low_stock_items[] = $row;
        }
        
        $recent_trans_query = "SELECT t.*, i.item_name, s.supplier_name 
                               FROM transactions t 
                               LEFT JOIN items i ON t.id_item = i.id_item 
                               LEFT JOIN supplier s ON t.id_supplier = s.id_supplier 
                               ORDER BY t.created_at DESC 
                               LIMIT 5";
        $recent_trans_result = $conn->query($recent_trans_query);
        $recent_transactions = [];
        while ($row = $recent_trans_result->fetch_assoc()) {
            $recent_transactions[] = $row;
        }
        
        jsonResponse([
            'status' => 'success',
            'type' => 'dashboard',
            'statistics' => [
                'total_items' => $total_items,
                'total_categories' => $total_categories,
                'total_suppliers' => $total_suppliers,
                'today_transactions' => $today_transactions
            ],
            'low_stock_items' => $low_stock_items,
            'recent_transactions' => $recent_transactions
        ]);
        break;
        
    default:
        jsonResponse([
            'status' => 'error', 
            'message' => 'Invalid report type. Available types: stock, transaction, summary, dashboard'
        ], 400);
        break;
}
?>