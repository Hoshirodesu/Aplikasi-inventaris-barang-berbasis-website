<?php
$db = new Database();
$conn = $db->getConnection();

$total_items = $conn->query("SELECT COUNT(*) as total FROM items")->fetch_assoc()['total'];
$total_categories = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'];
$total_suppliers = $conn->query("SELECT COUNT(*) as total FROM supplier")->fetch_assoc()['total'];
$total_transactions = $conn->query("SELECT COUNT(*) as total FROM transactions WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];

$low_stock_query = "SELECT i.*, c.category_name 
                    FROM items i 
                    LEFT JOIN categories c ON i.id_categories = c.id_categories 
                    WHERE i.stock < 10 
                    ORDER BY i.stock ASC 
                    LIMIT 5";
$low_stock = $conn->query($low_stock_query);

$recent_trans_query = "SELECT t.*, i.item_name, s.supplier_name 
                       FROM transactions t 
                       LEFT JOIN items i ON t.id_item = i.id_item 
                       LEFT JOIN supplier s ON t.id_supplier = s.id_supplier 
                       ORDER BY t.created_at DESC 
                       LIMIT 5";
$recent_trans = $conn->query($recent_trans_query);
?>

<h2 class="mb-4">Dashboard</h2>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Total Barang</h6>
                        <h2 class="mb-0"><?php echo $total_items; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-box" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Kategori</h6>
                        <h2 class="mb-0"><?php echo $total_categories; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-tags" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Supplier</h6>
                        <h2 class="mb-0"><?php echo $total_suppliers; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-truck" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title">Transaksi Hari Ini</h6>
                        <h2 class="mb-0"><?php echo $total_transactions; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-arrow-left-right" style="font-size: 3rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <i class="bi bi-exclamation-triangle"></i> Stok Menipis
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $low_stock->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $item['item_name']; ?></td>
                                <td><?php echo $item['category_name']; ?></td>
                                <td><span class="badge bg-danger"><?php echo $item['stock']; ?> <?php echo $item['unit']; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-info text-white">
                <i class="bi bi-clock-history"></i> Transaksi Terbaru
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jenis</th>
                                <th>Qty</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($trans = $recent_trans->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $trans['item_name']; ?></td>
                                <td>
                                    <span class="badge <?php echo $trans['jenis_transaksi'] == 'masuk' ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo strtoupper($trans['jenis_transaksi']); ?>
                                    </span>
                                </td>
                                <td><?php echo $trans['quantity']; ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>