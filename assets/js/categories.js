function editCategory(category) {
    document.getElementById('edit_id_categories').value = category.id_categories;
    document.getElementById('edit_category_name').value = category.category_name;
    document.getElementById('edit_description').value = category.description;
    
    const modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    modal.show();
}

function deleteCategory(id, name) {
    if (InventoryApp.confirmDelete(name)) {
        document.getElementById('delete_id_categories').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function validateCategoryName(input) {
    const value = input.value.trim();
    
    if (value.length < 3) {
        input.setCustomValidity('Nama kategori minimal 3 karakter');
        return false;
    }
    
    input.setCustomValidity('');
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    const categoryNameInputs = document.querySelectorAll('[name="category_name"]');
    categoryNameInputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateCategoryName(this);
        });
    });
});