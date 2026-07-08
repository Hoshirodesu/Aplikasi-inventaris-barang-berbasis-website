function editSupplier(supplier) {
    document.getElementById('edit_id_supplier').value = supplier.id_supplier;
    document.getElementById('edit_supplier_name').value = supplier.supplier_name;
    document.getElementById('edit_no_tlp').value = supplier.no_tlp;
    document.getElementById('edit_alamat').value = supplier.alamat;
    
    const modal = new bootstrap.Modal(document.getElementById('editSupplierModal'));
    modal.show();
}

function deleteSupplier(id, name) {
    if (InventoryApp.confirmDelete(name)) {
        document.getElementById('delete_id_supplier').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function validatePhone(input) {
    const value = input.value.replace(/\D/g, '');
    
    if (value.length < 10) {
        input.setCustomValidity('Nomor telepon minimal 10 digit');
        return false;
    }
    
    input.value = value;
    input.setCustomValidity('');
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const phoneInputs = document.querySelectorAll('[name="no_tlp"]');
    phoneInputs.forEach(input => {
        input.addEventListener('blur', function() {
            validatePhone(this);
        });
        
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });
});