    // Password strength checker
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const passwordStrength = document.getElementById('passwordStrength');
    const passwordMatch = document.getElementById('passwordMatch');
    const requirements = {
        length: document.getElementById('reqLength'),
        upper: document.getElementById('reqUpper'),
        lower: document.getElementById('reqLower'),
        number: document.getElementById('reqNumber'),
        special: document.getElementById('reqSpecial')
    };

    function checkPasswordStrength(password) {
        let strength = 0;
        const minLength = 8;
        
        // Check length
        if (password.length >= minLength) {
            strength++;
            requirements.length.classList.add('valid');
            requirements.length.innerHTML = '<i class="fas fa-check"></i> At least 8 characters';
        } else {
            requirements.length.classList.remove('valid');
            requirements.length.innerHTML = '<i class="fas fa-circle"></i> At least 8 characters';
        }
        
        // Check uppercase
        if (/[A-Z]/.test(password)) {
            strength++;
            requirements.upper.classList.add('valid');
            requirements.upper.innerHTML = '<i class="fas fa-check"></i> One uppercase letter';
        } else {
            requirements.upper.classList.remove('valid');
            requirements.upper.innerHTML = '<i class="fas fa-circle"></i> One uppercase letter';
        }
        
        // Check lowercase
        if (/[a-z]/.test(password)) {
            strength++;
            requirements.lower.classList.add('valid');
            requirements.lower.innerHTML = '<i class="fas fa-check"></i> One lowercase letter';
        } else {
            requirements.lower.classList.remove('valid');
            requirements.lower.innerHTML = '<i class="fas fa-circle"></i> One lowercase letter';
        }
        
        // Check numbers
        if (/[0-9]/.test(password)) {
            strength++;
            requirements.number.classList.add('valid');
            requirements.number.innerHTML = '<i class="fas fa-check"></i> One number';
        } else {
            requirements.number.classList.remove('valid');
            requirements.number.innerHTML = '<i class="fas fa-circle"></i> One number';
        }
        
        // Check special characters
        if (/[^A-Za-z0-9]/.test(password)) {
            strength++;
            requirements.special.classList.add('valid');
            requirements.special.innerHTML = '<i class="fas fa-check"></i> One special character';
        } else {
            requirements.special.classList.remove('valid');
            requirements.special.innerHTML = '<i class="fas fa-circle"></i> One special character';
        }
        
        // Update strength indicator
        if (password.length === 0) {
            passwordStrength.textContent = '';
            passwordStrength.className = 'password-strength';
        } else if (strength <= 2) {
            passwordStrength.textContent = 'Weak password';
            passwordStrength.className = 'password-strength strength-weak';
        } else if (strength <= 4) {
            passwordStrength.textContent = 'Medium password';
            passwordStrength.className = 'password-strength strength-medium';
        } else {
            passwordStrength.textContent = 'Strong password';
            passwordStrength.className = 'password-strength strength-strong';
        }
        
        return strength === 5; // All requirements met
    }

    function checkPasswordMatch() {
        const password = newPasswordInput.value;
        const confirm = confirmPasswordInput.value;
        
        if (confirm.length === 0) {
            passwordMatch.textContent = '';
            passwordMatch.style.color = '';
        } else if (password === confirm) {
            passwordMatch.textContent = '✓ Passwords match';
            passwordMatch.style.color = '#27ae60';
        } else {
            passwordMatch.textContent = '✗ Passwords do not match';
            passwordMatch.style.color = '#e74c3c';
        }
    }

    // Form validation before submission
    const resetPasswordForm = document.getElementById('resetPasswordForm');
    if (resetPasswordForm) {
        resetPasswordForm.addEventListener('submit', function(e) {
            const password = newPasswordInput.value;
            const confirm = confirmPasswordInput.value;
            
            // Validate passwords match
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match. Please check and try again.');
                confirmPasswordInput.focus();
                return;
            }
            
            // Validate password strength
            if (!checkPasswordStrength(password)) {
                e.preventDefault();
                alert('Please ensure your password meets all the requirements.');
                newPasswordInput.focus();
                return;
            }
            
            // Show loading state
            const resetButton = document.getElementById('resetButton');
            resetButton.textContent = 'Resetting...';
            resetButton.disabled = true;
        });
    }

    // Initialize event listeners
    if (newPasswordInput && confirmPasswordInput) {
        newPasswordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });

        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    }

    // Add keyboard event for Enter key
    if (newPasswordInput) {
        newPasswordInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                confirmPasswordInput.focus();
            }
        });
    }

    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                resetPasswordForm.dispatchEvent(new Event('submit'));
            }
        });
    }

    // Auto-focus on password input when page loads
    if (newPasswordInput) {
        setTimeout(() => {
            newPasswordInput.focus();
        }, 300);
    }