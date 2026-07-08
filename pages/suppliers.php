<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_supplier']) && $_SESSION['role'] == 'admin') {
        $supplier_name = $_POST['supplier_name'];
        $no_tlp = $_POST['no_tlp'];
        $alamat = $_POST['alamat'];
        
        $stmt = $conn->prepare("INSERT INTO supplier (supplier_name, no_tlp, alamat) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $supplier_name, $no_tlp, $alamat);
        
        if ($stmt->execute()) {
            $success = "Supplier berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan supplier!";
        }
    }
    
    if (isset($_POST['update_supplier']) && $_SESSION['role'] == 'admin') {
        $id_supplier = $_POST['id_supplier'];
        $supplier_name = $_POST['supplier_name'];
        $no_tlp = $_POST['no_tlp'];
        $alamat = $_POST['alamat'];
        
        $stmt = $conn->prepare("UPDATE supplier SET supplier_name=?, no_tlp=?, alamat=? WHERE id_supplier=?");
        $stmt->bind_param("sssi", $supplier_name, $no_tlp, $alamat, $id_supplier);
        
        if ($stmt->execute()) {
            $success = "Supplier berhasil diupdate!";
        } else {
            $error = "Gagal mengupdate supplier!";
        }
    }
    
    if (isset($_POST['delete_supplier']) && $_SESSION['role'] == 'admin') {
        $id_supplier = $_POST['id_supplier'];
        $stmt = $conn->prepare("DELETE FROM supplier WHERE id_supplier=?");
        $stmt->bind_param("i", $id_supplier);
        
        if ($stmt->execute()) {
            $success = "Supplier berhasil dihapus!";
        } else {
            $error = "Gagal menghapus supplier!";
        }
    }
}

$query = "SELECT s.*, COUNT(t.id_transaction) as transaction_count 
          FROM supplier s 
          LEFT JOIN transactions t ON s.id_supplier = t.id_supplier 
          GROUP BY s.id_supplier 
          ORDER BY s.supplier_name";
$suppliers = $conn->query($query);
?>

<h2 class="mb-4">Data Supplier</h2>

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
        <h5 class="mb-0"><i class="bi bi-truck"></i> Daftar Supplier</h5>
        <?php if ($_SESSION['role'] == 'admin'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
            <i class="bi bi-plus-circle"></i> Tambah Supplier
        </button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Supplier</th>
                        <th>No. Telepon</th>
                        <th>Alamat</th>
                        <th>Total Transaksi</th>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                        <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sup = $suppliers->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $sup['id_supplier']; ?></td>
                        <td><?php echo $sup['supplier_name']; ?></td>
                        <td><?php echo $sup['no_tlp']; ?></td>
                        <td><?php echo $sup['alamat']; ?></td>
                        <td><span class="badge bg-info"><?php echo $sup['transaction_count']; ?></span></td>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editSupplier(<?php echo htmlspecialchars(json_encode($sup)); ?>)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteSupplier(<?php echo $sup['id_supplier']; ?>, '<?php echo $sup['supplier_name']; ?>')">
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

<div class="modal fade" id="addSupplierModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Supplier Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Supplier</label>
                        <input type="text" name="supplier_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_tlp" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_supplier" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editSupplierModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Supplier</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_supplier" id="edit_id_supplier">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Supplier</label>
                        <input type="text" name="supplier_name" id="edit_supplier_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. Telepon</label>
                        <input type="text" name="no_tlp" id="edit_no_tlp" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_supplier" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="id_supplier" id="delete_id_supplier">
    <input type="hidden" name="delete_supplier" value="1">
</form>

<script>
function editSupplier(supplier) {
    document.getElementById('edit_id_supplier').value = supplier.id_supplier;
    document.getElementById('edit_supplier_name').value = supplier.supplier_name;
    document.getElementById('edit_no_tlp').value = supplier.no_tlp;
    document.getElementById('edit_alamat').value = supplier.alamat;
    new bootstrap.Modal(document.getElementById('editSupplierModal')).show();
}

function deleteSupplier(id, name) {
    if (confirm('Apakah Anda yakin ingin menghapus supplier "' + name + '"?')) {
        document.getElementById('delete_id_supplier').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>