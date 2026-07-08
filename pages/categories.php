<?php
require_once 'config/database.php';
$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_category']) && $_SESSION['role'] == 'admin') {
        $category_name = $_POST['category_name'];
        $description = $_POST['description'];
        
        $stmt = $conn->prepare("INSERT INTO categories (category_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $category_name, $description);
        
        if ($stmt->execute()) {
            $success = "Kategori berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan kategori!";
        }
    }
    
    if (isset($_POST['update_category']) && $_SESSION['role'] == 'admin') {
        $id_categories = $_POST['id_categories'];
        $category_name = $_POST['category_name'];
        $description = $_POST['description'];
        
        $stmt = $conn->prepare("UPDATE categories SET category_name=?, description=? WHERE id_categories=?");
        $stmt->bind_param("ssi", $category_name, $description, $id_categories);
        
        if ($stmt->execute()) {
            $success = "Kategori berhasil diupdate!";
        } else {
            $error = "Gagal mengupdate kategori!";
        }
    }
    
    if (isset($_POST['delete_category']) && $_SESSION['role'] == 'admin') {
        $id_categories = $_POST['id_categories'];
        $stmt = $conn->prepare("DELETE FROM categories WHERE id_categories=?");
        $stmt->bind_param("i", $id_categories);
        
        if ($stmt->execute()) {
            $success = "Kategori berhasil dihapus!";
        } else {
            $error = "Gagal menghapus kategori!";
        }
    }
}

$query = "SELECT c.*, COUNT(i.id_item) as item_count 
          FROM categories c 
          LEFT JOIN items i ON c.id_categories = i.id_categories 
          GROUP BY c.id_categories 
          ORDER BY c.category_name";
$categories = $conn->query($query);
?>

<h2 class="mb-4">Kategori Barang</h2>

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
        <h5 class="mb-0"><i class="bi bi-tags"></i> Daftar Kategori</h5>
        <?php if ($_SESSION['role'] == 'admin'): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-plus-circle"></i> Tambah Kategori
        </button>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <div class="row">
            <?php while ($cat = $categories->fetch_assoc()): ?>
            <div class="col-md-4 mb-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo $cat['category_name']; ?></h5>
                        <p class="card-text text-muted"><?php echo $cat['description']; ?></p>
                        <p class="mb-2">
                            <span class="badge bg-info"><?php echo $cat['item_count']; ?> Barang</span>
                        </p>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                        <button class="btn btn-sm btn-warning" onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)">
                            <i class="bi bi-pencil"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteCategory(<?php echo $cat['id_categories']; ?>, '<?php echo $cat['category_name']; ?>')">
                            <i class="bi bi-trash"></i> Hapus
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Kategori Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="category_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_category" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_categories" id="edit_id_categories">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="category_name" id="edit_category_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update_category" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<form method="POST" id="deleteForm">
    <input type="hidden" name="id_categories" id="delete_id_categories">
    <input type="hidden" name="delete_category" value="1">
</form>

<script>
function editCategory(category) {
    document.getElementById('edit_id_categories').value = category.id_categories;
    document.getElementById('edit_category_name').value = category.category_name;
    document.getElementById('edit_description').value = category.description;
    new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
}

function deleteCategory(id, name) {
    if (confirm('Apakah Anda yakin ingin menghapus kategori "' + name + '"?')) {
        document.getElementById('delete_id_categories').value = id;
        document.getElementById('deleteForm').submit();
    }
}
</script>