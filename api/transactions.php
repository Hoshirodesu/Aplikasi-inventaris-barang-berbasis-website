<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        $where = "1=1";
        $params = [];
        $types = "";
        
        if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
            $where .= " AND DATE(t.created_at) BETWEEN ? AND ?";
            $params[] = $_GET['start_date'];
            $params[] = $_GET['end_date'];
            $types .= "ss";
        }
        
        if (isset($_GET['jenis'])) {
            $where .= " AND t.jenis_transaksi = ?";
            $params[] = $_GET['jenis'];
            $types .= "s";
        }
        
        $query = "SELECT t.*, i.item_name, i.unit, s.supplier_name 
                  FROM transactions t 
                  LEFT JOIN items i ON t.id_item = i.id_item 
                  LEFT JOIN supplier s ON t.id_supplier = s.id_supplier 
                  WHERE $where
                  ORDER BY t.created_at DESC";
        
        if (!empty($params)) {
            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $conn->query($query);
        }
        
        $transactions = [];
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
        }
        
        jsonResponse(['status' => 'success', 'data' => $transactions]);
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['id_item']) || !isset($data['jenis_transaksi']) || !isset($data['quantity'])) {
            jsonResponse(['status' => 'error', 'message' => 'Missing required fields'], 400);
        }
        
        $id_item = $data['id_item'];
        $id_supplier = isset($data['id_supplier']) ? $data['id_supplier'] : null;
        $jenis_transaksi = $data['jenis_transaksi'];
        $quantity = $data['quantity'];
        
        if (!in_array($jenis_transaksi, ['masuk', 'keluar'])) {
            jsonResponse(['status' => 'error', 'message' => 'Invalid transaction type'], 400);
        }
        
        $check = $conn->prepare("SELECT stock FROM items WHERE id_item = ?");
        $check->bind_param("i", $id_item);
        $check->execute();
        $item_result = $check->get_result();
        
        if ($item_result->num_rows == 0) {
            jsonResponse(['status' => 'error', 'message' => 'Item not found'], 404);
        }
        
        $current_stock = $item_result->fetch_assoc()['stock'];
        
        if ($jenis_transaksi == 'keluar' && $current_stock < $quantity) {
            jsonResponse(['status' => 'error', 'message' => 'Insufficient stock'], 400);
        }
        
        $conn->begin_transaction();
        
        try {
            $stmt = $conn->prepare("INSERT INTO transactions (id_item, id_supplier, jenis_transaksi, quantity) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iisi", $id_item, $id_supplier, $jenis_transaksi, $quantity);
            $stmt->execute();
            $transaction_id = $conn->insert_id;
            
            if ($jenis_transaksi == 'masuk') {
                $update = $conn->prepare("UPDATE items SET stock = stock + ? WHERE id_item = ?");
            } else {
                $update = $conn->prepare("UPDATE items SET stock = stock - ? WHERE id_item = ?");
            }
            $update->bind_param("ii", $quantity, $id_item);
            $update->execute();
            
            $conn->commit();
            
            jsonResponse([
                'status' => 'success', 
                'message' => 'Transaction created successfully',
                'id' => $transaction_id
            ], 201);
        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => 'Failed to create transaction: ' . $e->getMessage()], 500);
        }
        break;
        
    case 'DELETE':
        if (!isset($_GET['id'])) {
            jsonResponse(['status' => 'error', 'message' => 'Transaction ID required'], 400);
        }
        
        $id = intval($_GET['id']);
        
        $get_trans = $conn->prepare("SELECT * FROM transactions WHERE id_transaction = ?");
        $get_trans->bind_param("i", $id);
        $get_trans->execute();
        $trans_result = $get_trans->get_result();
        
        if ($trans_result->num_rows == 0) {
            jsonResponse(['status' => 'error', 'message' => 'Transaction not found'], 404);
        }
        
        $trans_data = $trans_result->fetch_assoc();
        
        $conn->begin_transaction();
        
        try {
            if ($trans_data['jenis_transaksi'] == 'masuk') {
                $update = $conn->prepare("UPDATE items SET stock = stock - ? WHERE id_item = ?");
            } else {
                $update = $conn->prepare("UPDATE items SET stock = stock + ? WHERE id_item = ?");
            }
            $update->bind_param("ii", $trans_data['quantity'], $trans_data['id_item']);
            $update->execute();
            
            $delete = $conn->prepare("DELETE FROM transactions WHERE id_transaction = ?");
            $delete->bind_param("i", $id);
            $delete->execute();
            
            $conn->commit();
            
            jsonResponse(['status' => 'success', 'message' => 'Transaction deleted successfully']);
        } catch (Exception $e) {
            $conn->rollback();
            jsonResponse(['status' => 'error', 'message' => 'Failed to delete transaction: ' . $e->getMessage()], 500);
        }
        break;
        
    default:
        jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
        break;
}
?>