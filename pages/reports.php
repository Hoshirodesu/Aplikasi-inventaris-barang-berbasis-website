<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');
?>

<h2 class="mb-4">Laporan</h2>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-filter"></i> Filter Laporan
            </div>
            <div class="card-body">
                <form method="GET">
                    <input type="hidden" name="page" value="reports">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Jenis Laporan</label>
                            <select name="report_type" class="form-select" required>
                                <option value="">Pilih Jenis Laporan</option>
                                <option value="stock" <?php echo $report_type == 'stock' ? 'selected' : ''; ?>>Laporan Stok Barang</option>
                                <option value="transaction" <?php echo $report_type == 'transaction' ? 'selected' : ''; ?>>Laporan Transaksi</option>
                                <option value="summary" <?php echo $report_type == 'summary' ? 'selected' : ''; ?>>Laporan Summary</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Akhir</label>
                            <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search"></i> Tampilkan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($report_type == 'stock'): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Laporan Stok Barang</h5>
        <a href="pdf/generate_pdf.php?type=stock&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn btn-danger" target="_blank">
            <i class="bi bi-file-pdf"></i> Download PDF
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $query = "SELECT i.*, c.category_name 
                              FROM items i 
                              LEFT JOIN categories c ON i.id_categories = c.id_categories 
                              ORDER BY i.item_name";
                    $items = $conn->query($query);
                    while ($item = $items->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?php echo $item['id_item']; ?></td>
                        <td><?php echo $item['item_name']; ?></td>
                        <td><?php echo $item['category_name']; ?></td>
                        <td><?php echo $item['stock']; ?></td>
                        <td><?php echo $item['unit']; ?></td>
                        <td>
                            <?php if ($item['stock'] == 0): ?>
                                <span class="badge bg-danger">Habis</span>
                            <?php elseif ($item['stock'] < 10): ?>
                                <span class="badge bg-warning text-dark">Menipis</span>
                            <?php else: ?>
                                <span class="badge bg-success">Aman</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php elseif ($report_type == 'transaction'): ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-arrow-left-right"></i> Laporan Transaksi</h5>
        <a href="pdf/generate_pdf.php?type=transaction&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn btn-danger" target="_blank">
            <i class="bi bi-file-pdf"></i> Download PDF
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Supplier</th>
                        <th>Jenis</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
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
                    
                    $total_masuk = 0;
                    $total_keluar = 0;
                    
                    while ($trans = $transactions->fetch_assoc()):
                        if ($trans['jenis_transaksi'] == 'masuk') {
                            $total_masuk += $trans['quantity'];
                        } else {
                            $total_keluar += $trans['quantity'];
                        }
                    ?>
                    <tr>
                        <td><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
                        <td><?php echo $trans['item_name']; ?></td>
                        <td><?php echo $trans['supplier_name'] ?: '-'; ?></td>
                        <td>
                            <span class="badge <?php echo $trans['jenis_transaksi'] == 'masuk' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                <?php echo strtoupper($trans['jenis_transaksi']); ?>
                            </span>
                        </td>
                        <td><?php echo $trans['quantity']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr class="table-info">
                        <td colspan="3"><strong>Total</strong></td>
                        <td><span class="badge bg-success">MASUK</span></td>
                        <td><strong><?php echo $total_masuk; ?></strong></td>
                    </tr>
                    <tr class="table-warning">
                        <td colspan="3"><strong>Total</strong></td>
                        <td><span class="badge bg-warning text-dark">KELUAR</span></td>
                        <td><strong><?php echo $total_keluar; ?></strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php elseif ($report_type == 'summary'): ?>
<div class="row">
    <div class="col-md-12 mb-3">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center bg-info text-white">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Ringkasan Laporan</h5>
                <a href="pdf/generate_pdf.php?type=summary&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="btn btn-light" target="_blank">
                    <i class="bi bi-file-pdf"></i> Download PDF
                </a>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <?php
                    $total_items = $conn->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
                    
                    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM transactions WHERE DATE(created_at) BETWEEN ? AND ?");
                    $stmt->bind_param("ss", $start_date, $end_date);
                    $stmt->execute();
                    $total_trans = $stmt->get_result()->fetch_assoc()['total'];
                    
                    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM transactions WHERE jenis_transaksi='masuk' AND DATE(created_at) BETWEEN ? AND ?");
                    $stmt->bind_param("ss", $start_date, $end_date);
                    $stmt->execute();
                    $total_in = $stmt->get_result()->fetch_assoc()['total'] ?: 0;
                    
                    $stmt = $conn->prepare("SELECT SUM(quantity) as total FROM transactions WHERE jenis_transaksi='keluar' AND DATE(created_at) BETWEEN ? AND ?");
                    $stmt->bind_param("ss", $start_date, $end_date);
                    $stmt->execute();
                    $total_out = $stmt->get_result()->fetch_assoc()['total'] ?: 0;
                    
                    $low_stock = $conn->query("SELECT COUNT(*) as total FROM items WHERE stock < 10")->fetch_assoc()['total'];
                    ?>
                    
                    <div class="col-md-3">
                        <h4 class="text-primary"><?php echo $total_items; ?></h4>
                        <p>Total Barang</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-success"><?php echo $total_in; ?></h4>
                        <p>Barang Masuk</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-warning"><?php echo $total_out; ?></h4>
                        <p>Barang Keluar</p>
                    </div>
                    <div class="col-md-3">
                        <h4 class="text-danger"><?php echo $low_stock; ?></h4>
                        <p>Stok Menipis</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i> Silakan pilih jenis laporan dan periode yang ingin ditampilkan.
</div>
<?php endif; ?>