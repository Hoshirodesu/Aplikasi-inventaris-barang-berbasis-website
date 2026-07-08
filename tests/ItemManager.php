<?php

class ItemManager {
    private $conn;

    // Memasukkan koneksi database lewat constructor
    public function __construct($connection) {
        $this->conn = $connection;
    }

    public function addItem($name, $categoryId, $stock, $unit) {
        $stmt = $this->conn->prepare("INSERT INTO items (item_name, id_categories, stock, unit) VALUES (?, ?, ?, ?)");
        if (!$stmt) return false;
        
        $stmt->bind_param("siis", $name, $categoryId, $stock, $unit);
        return $stmt->execute();
    }

    public function updateItem($id, $name, $categoryId, $stock, $unit) {
        $stmt = $this->conn->prepare("UPDATE items SET item_name=?, id_categories=?, stock=?, unit=? WHERE id_item=?");
        if (!$stmt) return false;

        $stmt->bind_param("siisi", $name, $categoryId, $stock, $unit, $id); 
        return $stmt->execute();
    }

    public function deleteItem($id) {
        $stmt = $this->conn->prepare("DELETE FROM items WHERE id_item=?");
        if (!$stmt) return false;

        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}