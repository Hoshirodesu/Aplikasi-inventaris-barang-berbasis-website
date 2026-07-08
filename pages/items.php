<?php
require_once 'config/database.php';
require_once 'ItemManager.php';

use PHPUnit\Framework\Attributes\CoversClass;

$db = new Database();
$conn = $db->getConnection();

$manager = new ItemManager($conn);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['add_item'])) {
        // Panggil method dari class ItemManager
        if ($manager->addItem(
            $_POST['item_name'], 
            $_POST['id_categories'], 
            $_POST['stock'], 
            $_POST['unit'])) {
            $success = "Barang berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan barang!";
        }
    }

    if (isset($_POST['add_item'])) {
        $item_name = $_POST['item_name'];
        $id_categories = $_POST['id_categories'];
        $stock = $_POST['stock'];
        $unit = $_POST['unit'];
        
        $stmt = $conn->prepare("INSERT INTO items (item_name, id_categories, stock, unit) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siis", $item_name, $id_categories, $stock, $unit);
        
        if ($stmt->execute()) {
            $success = "Barang berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan barang!";
        }
    }
    
    if (isset($_POST['update_item'])) {
        $id_item = $_POST['id_item'];
        $item_name = trim($_POST['item_name']);
        $id_categories = intval($_POST['id_categories']);
        $stock = $_POST['stock'];
        $unit = $_POST['unit'];
        
        $stmt = $conn->prepare("UPDATE items SET item_name=?, id_categories=?, stock=?, unit=? WHERE id_item=?");
        $stmt->bind_param("siisi", $item_name, $id_categories, $stock, $unit, $id_item);
        
        if ($stmt->execute()) {
            $success = "Barang berhasil diupdate!";
        } else {
            $error = "Gagal mengupdate barang!" . $stmt->error;
        }
    }
    
    if (isset($_POST['delete_item'])) {
        $id_item = $_POST['id_item'];
        $stmt = $conn->prepare("DELETE FROM items WHERE id_item=?");
        $stmt->bind_param("i", $id_item);
        
        if ($stmt->execute()) {
            $success = "Barang berhasil dihapus!";
        } else {
            $error = "Gagal menghapus barang!";
        }
    }
}

$query = "SELECT i.*, c.category_name 
          FROM items i 
          LEFT JOIN categories c ON i.id_categories = c.id_categories 
          ORDER BY i.created_at DESC";
$items = $conn->query($query);

$categories = $conn->query("SELECT * FROM categories ORDER BY category_name");
?>

<h2 class="mb-4">Data Barang</h2>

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
        <h5 class="mb-0"><i class="bi bi-box"></i> Daftar Barang</h5>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
            <i class="bi bi-plus-circle"></i> Tambah Barang
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Satuan</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($item = $items->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $item['id_item']; ?></td>
                        <td><?php echo $item['item_name']; ?></td>
                        <td><?php echo $item['category_name']; ?></td>
                        <td>
                            <span class="badge <?php echo $item['stock'] < 10 ? 'bg-danger' : 'bg-success'; ?>">
                                <?php echo $item['stock']; ?>
                            </span>
                        </td>
                        <td><?php echo $item['unit']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($item['created_at'])); ?></td>
                        <td>
                            <button class="btn btn-sm btn-warning" onclick="editItem(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <?php if ($_SESSION['role'] == 'admin'): ?>
                            <button class="btn btn-sm btn-danger" onclick="deleteItem(<?php echo $item['id_item']; ?>, '<?php echo $item['item_name']; ?>')">
                                <i class="bi bi-trash"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Barang Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="item_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="id_categories" class="form-select" required>
                            <option value="">Pilih Kategori</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id_categories']; ?>"><?php echo $cat['category_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" name="stock" class="form-control" value="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="unit" class="form-control" placeholder="unit, buah, pcs, dll" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_item" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_item" id="edit_id_item">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Barang</label>
                        <input type="text" name="item_name" id="edit_item_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="id_categories" id="edit_id_categories" class="form-select" required>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id_categories']; ?>"><?php echo $cat['category_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stock" id="edit_stock" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="unit" id="edit_unit" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_item" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="id_item" id="delete_id_item">
    <input type="hidden" name="delete_item" value="1">
</form>

<script>
function editItem(item) {
    document.getElementById('edit_id_item').value = item.id_item;
    document.getElementById('edit_item_name').value = item.item_name;
    document.getElementById('edit_id_categories').value = item.id_categories;
    document.getElementById('edit_stock').value = item.stock;
    document.getElementById('edit_unit').value = item.unit;
    new bootstrap.Modal(document.getElementById('editItemModal')).show();
}

function deleteItem(id, name) {
    if (confirm('Apakah Anda yakin ingin menghapus barang "' + name + '"?')) {
        document.getElementById('delete_id_item').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>