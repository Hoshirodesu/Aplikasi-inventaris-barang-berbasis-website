<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("SELECT i.*, c.category_name 
                                    FROM items i 
                                    LEFT JOIN categories c ON i.id_categories = c.id_categories 
                                    WHERE i.id_item = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $item = $result->fetch_assoc();
                jsonResponse(['status' => 'success', 'data' => $item]);
            } else {
                jsonResponse(['status' => 'error', 'message' => 'Item not found'], 404);
            }
        } else {
            $query = "SELECT i.*, c.category_name 
                      FROM items i 
                      LEFT JOIN categories c ON i.id_categories = c.id_categories 
                      ORDER BY i.created_at DESC";
            $result = $conn->query($query);
            
            $items = [];
            while ($row = $result->fetch_assoc()) {
                $items[] = $row;
            }
            
            jsonResponse(['status' => 'success', 'data' => $items]);
        }
        break;
        
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['item_name']) || !isset($data['id_categories'])) {
            jsonResponse(['status' => 'error', 'message' => 'Missing required fields'], 400);
        }
        
        $item_name = $data['item_name'];
        $id_categories = $data['id_categories'];
        $stock = isset($data['stock']) ? $data['stock'] : 0;
        $unit = isset($data['unit']) ? $data['unit'] : 'unit';
        
        $stmt = $conn->prepare("INSERT INTO items (item_name, id_categories, stock, unit) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siis", $item_name, $id_categories, $stock, $unit);
        
        if ($stmt->execute()) {
            $new_id = $conn->insert_id;
            jsonResponse([
                'status' => 'success', 
                'message' => 'Item created successfully',
                'id' => $new_id
            ], 201);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Failed to create item'], 500);
        }
        break;
        
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['id_item'])) {
            jsonResponse(['status' => 'error', 'message' => 'Item ID required'], 400);
        }
        
        $id_item = $data['id_item'];
        $item_name = $data['item_name'];
        $id_categories = $data['id_categories'];
        $stock = $data['stock'];
        $unit = $data['unit'];
        
        $stmt = $conn->prepare("UPDATE items SET item_name=?, id_categories=?, stock=?, unit=? WHERE id_item=?");
        $stmt->bind_param("siisi", $item_name, $id_categories, $stock, $unit, $id_item);
        
        if ($stmt->execute()) {
            jsonResponse(['status' => 'success', 'message' => 'Item updated successfully']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Failed to update item'], 500);
        }
        break;
        
    case 'DELETE':
        if (!isset($_GET['id'])) {
            jsonResponse(['status' => 'error', 'message' => 'Item ID required'], 400);
        }
        
        $id = intval($_GET['id']);
        $stmt = $conn->prepare("DELETE FROM items WHERE id_item=?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            jsonResponse(['status' => 'success', 'message' => 'Item deleted successfully']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Failed to delete item'], 500);
        }
        break;
        
    default:
        jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
        break;
}
?>