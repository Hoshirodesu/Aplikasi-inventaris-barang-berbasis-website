function toggleSupplier() {
    const jenis = document.getElementById('jenis_transaksi').value;
    const supplierField = document.getElementById('supplier_field');
    
    if (jenis === 'masuk') {
        supplierField.style.display = 'block';
        document.querySelector('[name="id_supplier"]').required = true;
    } else {
        supplierField.style.display = 'none';
        document.querySelector('[name="id_supplier"]').required = false;
        document.querySelector('[name="id_supplier"]').value = '';
    }
}

function deleteTransaction(id) {
    const confirmed = confirm(
        'Apakah Anda yakin ingin menghapus transaksi ini? Stok akan dikembalikan.'
    );
    
    if (confirmed) {
        document.getElementById('delete_id_transaction').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function validateQuantity() {
    const itemSelect = document.querySelector('[name="id_item"]');
    const quantityInput = document.querySelector('[name="quantity"]');
    const jenisTransaksi = document.getElementById('jenis_transaksi').value;
    
    const selectedOption = itemSelect.options[itemSelect.selectedIndex];
    const stockText = selectedOption.text;
    const stockMatch = stockText.match(/Stok: (\d+)/);
    
    if (stockMatch && jenisTransaksi === 'keluar') {
        const currentStock = parseInt(stockMatch[1]);
        const quantity = parseInt(quantityInput.value);
        
        if (quantity > currentStock) {
            alert(`Stok tidak mencukupi! Stok tersedia: ${currentStock}`);
            quantityInput.value = currentStock;
            return false;
        }
    }
    
    if (quantityInput.value < 1) {
        alert('Quantity minimal 1!');
        quantityInput.value = 1;
        return false;
    }
    
    return true;
}

function previewTransaction() {
    const itemSelect = document.querySelector('[name="id_item"]');
    const quantity = document.querySelector('[name="quantity"]').value;
    const jenis = document.getElementById('jenis_transaksi').value;
    const supplier = document.querySelector('[name="id_supplier"]');
    
    if (!itemSelect.value || !quantity || !jenis) {
        alert('Lengkapi semua field terlebih dahulu!');
        return;
    }
    
    const itemName = itemSelect.options[itemSelect.selectedIndex].text.split('(')[0].trim();
    const supplierName = supplier && supplier.value ? 
        supplier.options[supplier.selectedIndex].text : '-';
    
    const preview = `
        Barang: ${itemName}
        Jenis: ${jenis.toUpperCase()}
        Quantity: ${quantity}
        Supplier: ${supplierName}
    `;
    
    alert(preview);
}

function filterByType(type) {
    const rows = document.querySelectorAll('[data-transaction-type]');
    
    rows.forEach(row => {
        const rowType = row.getAttribute('data-transaction-type');
        
        if (type === 'all' || rowType === type) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function filterByDate() {
    const startDate = document.getElementById('filter_start_date').value;
    const endDate = document.getElementById('filter_end_date').value;
    
    if (!startDate || !endDate) {
        alert('Pilih tanggal mulai dan akhir!');
        return;
    }
    
    const rows = document.querySelectorAll('[data-transaction-date]');
    
    rows.forEach(row => {
        const rowDate = row.getAttribute('data-transaction-date');
        
        if (rowDate >= startDate && rowDate <= endDate) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function calculateSummary() {
    const rows = document.querySelectorAll('[data-transaction-type]');
    let totalMasuk = 0;
    let totalKeluar = 0;
    
    rows.forEach(row => {
        if (row.style.display !== 'none') {
            const type = row.getAttribute('data-transaction-type');
            const quantity = parseInt(row.getAttribute('data-quantity'));
            
            if (type === 'masuk') {
                totalMasuk += quantity;
            } else {
                totalKeluar += quantity;
            }
        }
    });
    
    console.log('Summary:', {
        totalMasuk,
        totalKeluar,
        selisih: totalMasuk - totalKeluar
    });
    
    return { totalMasuk, totalKeluar };
}

function exportTransactions() {
    InventoryApp.exportTableToCSV('transactionsTable', 'transaksi.csv');
}

document.addEventListener('DOMContentLoaded', function() {
    const jenisSelect = document.getElementById('jenis_transaksi');
    if (jenisSelect) {
        jenisSelect.addEventListener('change', toggleSupplier);
    }

    const quantityInput = document.querySelector('[name="quantity"]');
    if (quantityInput) {
        quantityInput.addEventListener('blur', validateQuantity);
    }

    if (document.getElementById('transactionsTable')) {
        calculateSummary();
    }
});