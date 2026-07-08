<?php
// ItemManagerIntegrationTest.php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../ItemManager.php';

class ItemManagerIntegrationTest extends TestCase {
    private $db;
    private $itemManager;

    protected function setUp(): void {
        try {
            $this->db = new \mysqli('localhost', 'root', '', 'inventarisbarang');
        } catch (\mysqli_sql_exception $e) {
            $this->markTestSkipped('Database connection failed: ' . $e->getMessage());
            return;
        }
        
        if ($this->db->connect_error) {
            $this->markTestSkipped('Database connection failed: ' . $this->db->connect_error);
            return;
        }
        
        $this->db->begin_transaction();
        
        $this->itemManager = new ItemManager($this->db);
    }

    protected function tearDown(): void {
        if ($this->db && !$this->db->connect_error) {
            $this->db->rollback();
            $this->db->close();
        }
    }

    public function testIntegrationAddUpdateDelete() {
        // 1. Uji Penambahan Barang
        $addResult = $this->itemManager->addItem('Integration Test Laptop', 1, 5, 'unit');
        $this->assertTrue($addResult, "Gagal menambah barang ke database.");

        // Ambil ID dari barang yang baru ditambahkan
        $insertId = $this->db->insert_id;
        $this->assertGreaterThan(0, $insertId, "ID barang tidak valid.");

        // Verifikasi barang benar-benar ada di database
        $stmt = $this->db->prepare("SELECT item_name FROM items WHERE id_item = ?");
        $stmt->bind_param("i", $insertId);
        $stmt->execute();
        $result = $stmt->get_result();
        $this->assertEquals(1, $result->num_rows, "Barang tidak ditemukan di database setelah di-insert.");
        $row = $result->fetch_assoc();
        $this->assertEquals('Integration Test Laptop', $row['item_name']);

        // 2. Uji Update Barang
        $updateResult = $this->itemManager->updateItem($insertId, 'Updated Integration Test Laptop', 2, 10, 'pcs');
        $this->assertTrue($updateResult, "Gagal mengubah barang di database.");

        // Verifikasi update di database
        $stmt = $this->db->prepare("SELECT item_name, stock FROM items WHERE id_item = ?");
        $stmt->bind_param("i", $insertId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $this->assertEquals('Updated Integration Test Laptop', $row['item_name']);
        $this->assertEquals(10, $row['stock']);

        // 3. Uji Hapus Barang
        $deleteResult = $this->itemManager->deleteItem($insertId);
        $this->assertTrue($deleteResult, "Gagal menghapus barang dari database.");

        // Verifikasi barang sudah terhapus
        $stmt = $this->db->prepare("SELECT item_name FROM items WHERE id_item = ?");
        $stmt->bind_param("i", $insertId);
        $stmt->execute();
        $result = $stmt->get_result();
        $this->assertEquals(0, $result->num_rows, "Barang masih ada di database setelah dihapus.");
    }
}
