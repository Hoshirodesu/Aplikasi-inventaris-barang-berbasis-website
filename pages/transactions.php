<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $id_item = $_POST['id_item'];
    $id_supplier = (!empty($_POST['id_supplier'])) ? $_POST['id_supplier'] : null;
    $jenis_transaksi = $_POST['jenis_transaksi'];
    $quantity = $_POST['quantity'];
    
    $conn->begin_transaction();
    
    try {
        $stmt = $conn->prepare("INSERT INTO transactions (id_item, id_supplier, jenis_transaksi, quantity) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisi", $id_item, $id_supplier, $jenis_transaksi, $quantity);
        $stmt->execute();

        if ($jenis_transaksi == 'keluar') {
        $cek = $conn->prepare("SELECT stock FROM items WHERE id_item = ?");
        $cek->bind_param("i", $id_item);
        $cek->execute();
        $stok = $cek->get_result()->fetch_assoc()['stock'];

        if ($stok < $quantity) {
            throw new Exception("Stok tidak mencukupi!");
        }
    }
       
        if ($jenis_transaksi == 'masuk') {
            $update = $conn->prepare("UPDATE items SET stock = stock + ? WHERE id_item = ?");
        } else {
            $update = $conn->prepare("UPDATE items SET stock = stock - ? WHERE id_item = ?");
        }
        $update->bind_param("ii", $quantity, $id_item);
        $update->execute();
        
        $conn->commit();
        $success = "Transaksi berhasil dicatat!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal mencatat transaksi: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_transaction']) && $_SESSION['role'] == 'admin') {
    $id_transaction = $_POST['id_transaction'];
    
    $get_trans = $conn->prepare("SELECT * FROM transactions WHERE id_transaction = ?");
    $get_trans->bind_param("i", $id_transaction);
    $get_trans->execute();
    $trans_data = $get_trans->get_result()->fetch_assoc();
    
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
        $delete->bind_param("i", $id_transaction);
        $delete->execute();
        
        $conn->commit();
        $success = "Transaksi berhasil dihapus!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Gagal menghapus transaksi: " . $e->getMessage();
    }
}

$query = "SELECT t.*, i.item_name, s.supplier_name 
          FROM transactions t 
          LEFT JOIN items i ON t.id_item = i.id_item 
          LEFT JOIN supplier s ON t.id_supplier = s.id_supplier 
          ORDER BY t.created_at DESC";
$transactions = $conn->query($query);

$items = $conn->query("SELECT * FROM items ORDER BY item_name");

$suppliers = $conn->query("SELECT * FROM supplier ORDER BY supplier_name");
?>

<h2 class="mb-4">Transaksi Barang</h2>

<?php if (isset($success)): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-arrow-left-right"></i> Riwayat Transaksi</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addTransactionModal">
            <i class="bi bi-plus-circle"></i> Catat Transaksi
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Supplier</th>
                        <th>Jenis</th>
                        <th>Quantity</th>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                        <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($trans = $transactions->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $trans['id_transaction']; ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($trans['created_at'])); ?></td>
                        <td><?php echo $trans['item_name']; ?></td>
                        <td><?php echo $trans['supplier_name'] ?: '-'; ?></td>
                        <td>
                            <span class="badge <?php echo $trans['jenis_transaksi'] == 'masuk' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                <i class="bi bi-arrow-<?php echo $trans['jenis_transaksi'] == 'masuk' ? 'down' : 'up'; ?>-circle"></i>
                                <?php echo strtoupper($trans['jenis_transaksi']); ?>
                            </span>
                        </td>
                        <td><?php echo $trans['quantity']; ?></td>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                        <td>
                            <button class="btn btn-sm btn-danger" onclick="deleteTransaction(<?php echo $trans['id_transaction']; ?>)">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addTransactionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Catat Transaksi Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Jenis Transaksi</label>
                        <select name="jenis_transaksi" class="form-select" id="jenis_transaksi" required onchange="toggleSupplier()">
                            <option value="">Pilih Jenis</option>
                            <option value="masuk">Barang Masuk</option>
                            <option value="keluar">Barang Keluar</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Barang</label>
                        <select name="id_item" class="form-select" required>
                            <option value="">Pilih Barang</option>
                            <?php 
                            $items->data_seek(0);
                            while ($item = $items->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $item['id_item']; ?>">
                                    <?php echo $item['item_name']; ?> (Stok: <?php echo $item['stock']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3" id="supplier_field" style="display: none;">
                        <label class="form-label">Supplier</label>
                        <select name="id_supplier" class="form-select">
                            <option value="">Pilih Supplier</option>
                            <?php 
                            $suppliers->data_seek(0);
                            while ($sup = $suppliers->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $sup['id_supplier']; ?>">
                                    <?php echo $sup['supplier_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" name="quantity" class="form-control" min="1" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_transaction" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="id_transaction" id="delete_id_transaction">
    <input type="hidden" name="delete_transaction" value="1">
</form>

<script>
function toggleSupplier() {
    var jenis = document.getElementById('jenis_transaksi').value;
    var supplierField = document.getElementById('supplier_field');
    
    if (jenis == 'masuk') {
        supplierField.style.display = 'block';
    } else {
        supplierField.style.display = 'none';
    }
}

function deleteTransaction(id) {
    if (confirm('Apakah Anda yakin ingin menghapus transaksi ini? Stok akan dikembalikan.')) {
        document.getElementById('delete_id_transaction').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>