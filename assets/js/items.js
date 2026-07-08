function editItem(item) {
    document.getElementById('edit_id_item').value = item.id_item;
    document.getElementById('edit_item_name').value = item.item_name;
    document.getElementById('edit_id_categories').value = item.id_categories;
    document.getElementById('edit_stock').value = item.stock;
    document.getElementById('edit_unit').value = item.unit;
    
    const modal = new bootstrap.Modal(document.getElementById('editItemModal'));
    modal.show();
}

function deleteItem(id, name) {
    if (InventoryApp.confirmDelete(name)) {
        document.getElementById('delete_id_item').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function filterByCategory(categoryId) {
    const table = document.getElementById('itemsTable');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 1; i < rows.length; i++) {
        const categoryCell = rows[i].getAttribute('data-category');
        
        if (categoryId === 'all' || categoryCell === categoryId) {
            rows[i].style.display = '';
        } else {
            rows[i].style.display = 'none';
        }
    }
}

function validateStock() {
    const stockInput = document.getElementById('stock');
    const stock = parseInt(stockInput.value);
    
    if (stock < 0) {
        alert('Stok tidak boleh negatif!');
        stockInput.value = 0;
        return false;
    }
    
    return true;
}

function suggestItemName(input) {
    const value = input.value.toLowerCase();
    const suggestions = [
        'Laptop', 'Mouse', 'Keyboard', 'Monitor', 
        'Printer', 'Scanner', 'Webcam', 'Headset',
        'Buku Tulis', 'Pulpen', 'Pensil', 'Spidol'
    ];
    
    const filtered = suggestions.filter(s => 
        s.toLowerCase().includes(value)
    );
    
    console.log('Suggestions:', filtered);
}

function checkLowStock() {
    const rows = document.querySelectorAll('tr[data-stock]');
    let lowStockItems = [];
    
    rows.forEach(row => {
        const stock = parseInt(row.getAttribute('data-stock'));
        if (stock < 10) {
            lowStockItems.push({
                name: row.querySelector('.item-name').textContent,
                stock: stock
            });
        }
    });
    
    if (lowStockItems.length > 0) {
        console.log('Low stock items:', lowStockItems);
        InventoryApp.showNotification(
            `${lowStockItems.length} barang memiliki stok menipis!`,
            'warning'
        );
    }
}

function exportItems() {
    InventoryApp.exportTableToCSV('itemsTable', 'data-barang.csv');
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('itemsTable')) {
        checkLowStock();
    }
    
    const searchInput = document.getElementById('searchItems');
    if (searchInput) {
        searchInput.addEventListener('keyup', debounce(function() {
            filterTable('searchItems', 'itemsTable');
        }, 300));
    }
});