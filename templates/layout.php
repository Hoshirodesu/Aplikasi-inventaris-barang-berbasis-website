<?php
// Get current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

$page_titles = [
    'dashboard' => 'Dashboard',
    'items' => 'Data Barang',
    'categories' => 'Kategori',
    'transactions' => 'Transaksi',
    'suppliers' => 'Supplier',
    'users' => 'Kelola User',
    'reports' => 'Laporan'
];

$page_title = isset($page_titles[$page]) ? $page_titles[$page] : 'Dashboard';

$extra_css = [];

$extra_js = [];
switch($page) {
    case 'items':
        $extra_js[] = 'assets/js/items.js';
        break;
    case 'transactions':
        $extra_js[] = 'assets/js/transactions.js';
        break;
    case 'categories':
        $extra_js[] = 'assets/js/categories.js';
        break;
    case 'suppliers':
        $extra_js[] = 'assets/js/suppliers.js';
        break;
    case 'users':
        $extra_js[] = 'assets/js/users.js';
        break;
}

include 'includes/header.php';
?>

<div class="d-flex">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content flex-grow-1">
        <?php
        $allowed_pages = ['dashboard', 'items', 'categories', 'transactions', 'suppliers', 'users', 'reports'];
        
        if (in_array($page, $allowed_pages)) {
            if ($page == 'users' && $_SESSION['role'] != 'admin') {
                echo '<div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        Anda tidak memiliki akses ke halaman ini!
                      </div>';
            } else {
                $file = "pages/$page.php";
                if (file_exists($file)) {
                    include $file;
                } else {
                    echo '<div class="alert alert-warning">
                            <i class="bi bi-exclamation-circle"></i>
                            Halaman tidak ditemukan!
                          </div>';
                }
            }
        } else {
            echo '<div class="alert alert-danger">
                    <i class="bi bi-shield-exclamation"></i>
                    Akses tidak valid!
                  </div>';
        }
        ?>
    </div>
</div>

<?php
include 'includes/footer.php';
?>