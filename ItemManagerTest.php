<?php
// ItemManagerTest.php

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

// Pastikan file target di-load
require_once 'ItemManager.php'; 

class ItemManagerTest extends TestCase {

    public function testAddItemSuccess() {
        // 1. Mocking mysqli_stmt (Statement)
        $stmtMock = $this->createMock(\mysqli_stmt::class);
        $stmtMock->method('bind_param')->willReturn(true);
        $stmtMock->method('execute')->willReturn(true); // Simulasikan sukses simpan

        // 2. Mocking mysqli (Koneksi Database)
        $dbMock = $this->createMock(\mysqli::class);
        $dbMock->method('prepare')
               ->with($this->stringContains('INSERT INTO items'))
               ->willReturn($stmtMock);

        // 3. Inject mock ke Class yang diuji
        $itemManager = new ItemManager($dbMock);

        // 4. Eksekusi method
        $result = $itemManager->addItem('Laptop ASUS', 1, 10, 'pcs');

        // 5. Assert (Pastikan hasilnya true)
        $this->assertTrue($result);
    }

    public function testDeleteItemSuccess() {
        // 1. Mocking mysqli_stmt
        $stmtMock = $this->createMock(\mysqli_stmt::class);
        $stmtMock->method('bind_param')->with('i', 5)->willReturn(true);
        $stmtMock->method('execute')->willReturn(true);

        // 2. Mocking mysqli
        $dbMock = $this->createMock(\mysqli::class);
        $dbMock->method('prepare')
               ->with($this->stringContains('DELETE FROM items'))
               ->willReturn($stmtMock);

        $itemManager = new ItemManager($dbMock);

        // 3. Eksekusi & Assert hapus ID nomor 5
        $result = $itemManager->deleteItem(5);
        $this->assertTrue($result);
    }

    public function testAddItemFailure() {
        // Simulasikan jika query gagal karena error database
        $stmtMock = $this->createMock(\mysqli_stmt::class);
        $stmtMock->method('bind_param')->willReturn(true);
        $stmtMock->method('execute')->willReturn(false); // Simulasikan GAGAL

        $dbMock = $this->createMock(\mysqli::class);
        $dbMock->method('prepare')->willReturn($stmtMock);

        $itemManager = new ItemManager($dbMock);

        $result = $itemManager->addItem('Error Item', 2, 0, 'unit');
        
        // Harus mengembalikan false
        $this->assertFalse($result);
    }
}