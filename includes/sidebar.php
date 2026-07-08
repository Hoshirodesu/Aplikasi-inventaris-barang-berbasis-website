<?php
$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>

<div class="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-box-seam"></i> Inventaris
    </div>
    
    <div class="sidebar-user">
        <span class="username">
            <p>
                Selamat Datang,
            </p>
            <p class="role-badge">
                <i class="bi bi-person-circle"></i>
                <?php echo $_SESSION['username']; ?>
            </p>
        </span>
        <!-- <span class="role-badge">
            <?php echo strtoupper($_SESSION['role']); ?>
        </span> -->
    </div>
    <div class="nav-divider"></div>
    <nav>
        <a href="?page=dashboard" class="nav-link <?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="?page=items" class="nav-link <?php echo $current_page == 'items' ? 'active' : ''; ?>">
            <i class="bi bi-box"></i>
            <span>Data Barang</span>
        </a>
        
        <a href="?page=categories" class="nav-link <?php echo $current_page == 'categories' ? 'active' : ''; ?>">
            <i class="bi bi-tags"></i>
            <span>Kategori</span>
        </a>
        
        <a href="?page=transactions" class="nav-link <?php echo $current_page == 'transactions' ? 'active' : ''; ?>">
            <i class="bi bi-arrow-left-right"></i>
            <span>Transaksi</span>
        </a>
        
        <a href="?page=suppliers" class="nav-link <?php echo $current_page == 'suppliers' ? 'active' : ''; ?>">
            <i class="bi bi-truck"></i>
            <span>Supplier</span>
        </a>
        
        <?php if ($_SESSION['role'] == 'admin'): ?>     
        <a href="?page=users" class="nav-link <?php echo $current_page == 'users' ? 'active' : ''; ?>">
            <i class="bi bi-people"></i>
            <span>Kelola User</span>
        </a>
        <?php endif; ?>
        
        <a href="?page=reports" class="nav-link <?php echo $current_page == 'reports' ? 'active' : ''; ?>">
            <i class="bi bi-file-earmark-bar-graph"></i>
            <span>Laporan</span>
        </a>   
        <div class="nav-divider"></div>        
        <a href="?logout=1" class="nav-link" onclick="return confirm('Yakin ingin logout?')">
            <i class="bi bi-box-arrow-right"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>