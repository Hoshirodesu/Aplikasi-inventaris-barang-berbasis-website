function editUser(user) {
    document.getElementById('edit_id_user').value = user.id_user;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_role').value = user.role;
    
    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
}

function deleteUser(id, username) {
    if (InventoryApp.confirmDelete(username)) {
        document.getElementById('delete_id_user').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function validateUsername(input) {
    const value = input.value.trim();
    
    if (value.length < 4) {
        input.setCustomValidity('Username minimal 4 karakter');
        return false;
    }
    
    if (!/^[a-zA-Z0-9_]+$/.test(value)) {
        input.setCustomValidity('Username hanya boleh berisi huruf, angka, dan underscore');
        return false;
    }
    
    input.setCustomValidity('');
    return true;
}

function validatePassword(input) {
    const value = input.value;
    
    if (value === '' && input.form.id === 'editUserForm') {
        input.setCustomValidity('');
        return true;
    }
    
    if (value.length < 6) {
        input.setCustomValidity('Password minimal 6 karakter');
        return false;
    }
    
    input.setCustomValidity('');
    return true;
}

function confirmPasswordMatch() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (password && confirmPassword) {
        if (password.value !== confirmPassword.value) {
            confirmPassword.setCustomValidity('Password tidak cocok');
            return false;
        }
        
        confirmPassword.setCustomValidity('');
        return true;
    }
    
    return true;
}

function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = input.nextElementSibling;
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const usernameInputs = document.querySelectorAll('[name="username"]');
    usernameInputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateUsername(this);
        });
        
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[^a-zA-Z0-9_]/g, '');
        });
    });
    
    const passwordInputs = document.querySelectorAll('[name="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('blur', function() {
            validatePassword(this);
        });
    });
    
    const confirmPasswordInput = document.getElementById('confirm_password');
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('blur', confirmPasswordMatch);
    }
});