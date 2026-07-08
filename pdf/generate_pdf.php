<?php
require_once '../config/database.php';
checkLogin();

require('fpdf186/fpdf.php');

$db = new Database();
$conn = $db->getConnection();

$type = isset($_GET['type']) ? $_GET['type'] : 'stock';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'SISTEM MANAJEMEN INVENTARIS', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, 'Laporan Inventaris Barang', 0, 1, 'C');
        $this->Ln(5);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10);

if ($type == 'stock') {
    // Stock Report
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'LAPORAN STOK BARANG', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(0, 5, 'Tanggal Cetak: ' . date('d/m/Y H:i'), 0, 1, 'C');
    $pdf->Ln(5);
    
    // Table Header
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(200, 220, 255);
    $pdf->Cell(10, 7, 'No', 1, 0, 'C', true);
    $pdf->Cell(60, 7, 'Nama Barang', 1, 0, 'C', true);
    $pdf->Cell(50, 7, 'Kategori', 1, 0, 'C', true);
    $pdf->Cell(30, 7, 'Stok', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Status', 1, 1, 'C', true);
    
    // Table Content
    $pdf->SetFont('Arial', '', 9);
    $query = "SELECT i.*, c.category_name 
              FROM items i 
              LEFT JOIN categories c ON i.id_categories = c.id_categories 
              ORDER BY i.item_name";
    $items = $conn->query($query);
    
    $no = 1;
    while ($item = $items->fetch_assoc()) {
        $status = $item['stock'] == 0 ? 'Habis' : ($item['stock'] < 10 ? 'Menipis' : 'Aman');
        
        $pdf->Cell(10, 6, $no++, 1, 0, 'C');
        $pdf->Cell(60, 6, $item['item_name'], 1);
        $pdf->Cell(50, 6, $item['category_name'], 1);
        $pdf->Cell(30, 6, $item['stock'] . ' ' . $item['unit'], 1, 0, 'C');
        $pdf->Cell(40, 6, $status, 1, 1, 'C');
    }
    
} elseif ($type == 'transaction') {
    // Transaction Report
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'LAPORAN TRANSAKSI', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(0, 5, 'Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)), 0, 1, 'C');
    $pdf->Cell(0, 5, 'Tanggal Cetak: ' . date('d/m/Y H:i'), 0, 1, 'C');
    $pdf->Ln(5);
    
    // Table Header
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetFillColor(200, 220, 255);
    $pdf->Cell(10, 7, 'No', 1, 0, 'C', true);
    $pdf->Cell(30, 7, 'Tanggal', 1, 0, 'C', true);
    $pdf->Cell(50, 7, 'Barang', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Supplier', 1, 0, 'C', true);
    $pdf->Cell(30, 7, 'Jenis', 1, 0, 'C', true);
    $pdf->Cell(30, 7, 'Qty', 1, 1, 'C', true);
    
    // Table Content
    $pdf->SetFont('Arial', '', 8);
    $query = "SELECT t.*, i.item_name, s.supplier_name 
              FROM transactions t 
              LEFT JOIN items i ON t.id_item = i.id_item 
              LEFT JOIN supplier s ON t.id_supplier = s.id_supplier 
              WHERE DATE(t.created_at) BETWEEN ? AND ?
              ORDER BY t.created_at DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $transactions = $stmt->get_result();
    
    $no = 1;
    $total_masuk = 0;
    $total_keluar = 0;
    
    while ($trans = $transactions->fetch_assoc()) {
        if ($trans['jenis_transaksi'] == 'masuk') {
            $total_masuk += $trans['quantity'];
        } else {
            $total_keluar += $trans['quantity'];
        }
        
        $pdf->Cell(10, 6, $no++, 1, 0, 'C');
        $pdf->Cell(30, 6, date('d/m/Y', strtotime($trans['created_at'])), 1, 0, 'C');
        $pdf->Cell(50, 6, $trans['item_name'], 1);
        $pdf->Cell(40, 6, $trans['supplier_name'] ?: '-', 1);
        $pdf->Cell(30, 6, strtoupper($trans['jenis_transaksi']), 1, 0, 'C');
        $pdf->Cell(30, 6, $trans['quantity'], 1, 1, 'C');
    }
    
    // Summary
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->Cell(130, 7, 'TOTAL BARANG MASUK', 1, 0, 'R');
    $pdf->Cell(60, 7, $total_masuk, 1, 1, 'C');
    $pdf->Cell(130, 7, 'TOTAL BARANG KELUAR', 1, 0, 'R');
    $pdf->Cell(60, 7, $total_keluar, 1, 1, 'C');
    
} elseif ($type == 'summary') {
    // Summary Report
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'LAPORAN RINGKASAN', 0, 1, 'C');
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(0, 5, 'Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)), 0, 1, 'C');
    $pdf->Cell(0, 5, 'Tanggal Cetak: ' . date('d/m/Y H:i'), 0, 1, 'C');
    $pdf->Ln(10);
    
    // Get statistics
    $total_items = $conn->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
    
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM transactions WHERE jenis_transaksi='masuk' AND DATE(created_at) BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $total_in = $stmt->get_result()->fetch_assoc()['total'] ?: 0;
    
    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM transactions WHERE jenis_transaksi='keluar' AND DATE(created_at) BETWEEN ? AND ?");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    $total_out = $stmt->get_result()->fetch_assoc()['total'] ?: 0;
    
    $low_stock = $conn->query("SELECT COUNT(*) as total FROM items WHERE stock < 10")->fetch_assoc()['total'];
    
    // Display summary
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(95, 10, 'Total Barang Terdaftar', 1, 0);
    $pdf->Cell(95, 10, $total_items . ' item', 1, 1, 'C');
    
    $pdf->Cell(95, 10, 'Total Barang Masuk', 1, 0);
    $pdf->Cell(95, 10, $total_in, 1, 1, 'C');
    
    $pdf->Cell(95, 10, 'Total Barang Keluar', 1, 0);
    $pdf->Cell(95, 10, $total_out, 1, 1, 'C');
    
    $pdf->Cell(95, 10, 'Barang dengan Stok Menipis', 1, 0);
    $pdf->Cell(95, 10, $low_stock . ' item', 1, 1, 'C');
    
    $pdf->Ln(10);
    
    // Top 5 items with lowest stock
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Barang dengan Stok Terendah', 0, 1);
    
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(200, 220, 255);
    $pdf->Cell(10, 7, 'No', 1, 0, 'C', true);
    $pdf->Cell(100, 7, 'Nama Barang', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Stok', 1, 0, 'C', true);
    $pdf->Cell(40, 7, 'Status', 1, 1, 'C', true);
    
    $pdf->SetFont('Arial', '', 9);
    $low_items = $conn->query("SELECT * FROM items ORDER BY stock ASC LIMIT 5");
    $no = 1;
    while ($item = $low_items->fetch_assoc()) {
        $status = $item['stock'] == 0 ? 'Habis' : ($item['stock'] < 10 ? 'Menipis' : 'Aman');
        $pdf->Cell(10, 6, $no++, 1, 0, 'C');
        $pdf->Cell(100, 6, $item['item_name'], 1);
        $pdf->Cell(40, 6, $item['stock'] . ' ' . $item['unit'], 1, 0, 'C');
        $pdf->Cell(40, 6, $status, 1, 1, 'C');
    }
}

$filename = 'Laporan_' . $type . '_' . date('Ymd_His') . '.pdf';
$pdf->Output('D', $filename);
?>