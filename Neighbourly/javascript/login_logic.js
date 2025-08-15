document.addEventListener('DOMContentLoaded', function() {
    console.log('Login page loaded');
    
    initializeInputAnimations();
    initializeFormValidation();
    initializeRememberMe();
    initializePasswordToggle();
});

function initializeInputAnimations() {
    const inputs = document.querySelectorAll('input[type="email"], input[type="password"], input[type="text"]');
    
    inputs.forEach(input => {
        
        input.addEventListener('focus', function() {
            // Update to work with new input-group structure
            const inputGroup = this.closest('.input-group');
            if (inputGroup) {
                inputGroup.classList.add('focused');
                const icon = inputGroup.querySelector('.input-icon');
                if (icon) {
                    icon.style.opacity = '1';
                    icon.style.color = 'var(--highlight-text)';
                }
            }
            this.style.borderColor = 'var(--highlight-text)';
            this.style.boxShadow = '0 0 0 3px rgba(0, 42, 111, 0.1)';
        });
    
        input.addEventListener('blur', function() {
            const inputGroup = this.closest('.input-group');
            if (inputGroup) {
                inputGroup.classList.remove('focused');
                const icon = inputGroup.querySelector('.input-icon');
                if (icon) {
                    icon.style.opacity = '0.6';
                    icon.style.color = 'var(--main-color)';
                }
            }
            this.style.borderColor = 'var(--main-color)';
            this.style.boxShadow = 'none';
        });
        
        if (input.value) {
            input.classList.add('has-value');
        }
        
        input.addEventListener('input', function() {
            if (this.value) {
                this.classList.add('has-value');
            } else {
                this.classList.remove('has-value');
            }
        });
    });
}

function initializeFormValidation() {
    const form = document.querySelector('form');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const email = document.getElementById('login_email').value.trim();
            const password = document.getElementById('login_password').value;
            
            console.log('Form submitted:', { email, passwordLength: password.length });
            
            clearErrorMessages();
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showError('login_email', 'Please enter a valid email address');
                return;
            }
            
            if (!password) {
                e.preventDefault();
                showError('login_password', 'Password is required');
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                showError('login_password', 'Password must be at least 6 characters');
                return;
            }
            
            showLoadingState();
        });
    }
}

function initializeRememberMe() {
    const rememberCheckbox = document.getElementById('remember');
    const emailInput = document.getElementById('login_email');
    
    if (localStorage.getItem('rememberMe') === 'true') {
        const savedEmail = localStorage.getItem('savedEmail');
        if (savedEmail && emailInput) {
            emailInput.value = savedEmail;
            emailInput.classList.add('has-value');
        }
        if (rememberCheckbox) {
            rememberCheckbox.checked = true;
        }
    }
    
    const form = document.querySelector('form');
    if (form && rememberCheckbox) {
        form.addEventListener('submit', function() {
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberMe', 'true');
                localStorage.setItem('savedEmail', emailInput.value);
            } else {
                localStorage.removeItem('rememberMe');
                localStorage.removeItem('savedEmail');
            }
        });
    }
}

function initializePasswordToggle() {
    const passwordInput = document.getElementById('login_password');
    const toggleButton = document.querySelector('.password-toggle');
    
    // Work with the existing password toggle button in the new HTML
    if (passwordInput && toggleButton) {
        toggleButton.addEventListener('click', function() {
            const icon = this.querySelector('.material-symbols-outlined');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.textContent = 'visibility_off';
                this.setAttribute('aria-label', 'Hide password');
            } else {
                passwordInput.type = 'password';
                icon.textContent = 'visibility';
                this.setAttribute('aria-label', 'Show password');
            }
            
            // Keep focus on the password input
            passwordInput.focus();
        });
    }
}

function showError(inputId, message) {
    const input = document.getElementById(inputId);
    if (input) {
        const errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        errorElement.innerHTML = `
            <span class="material-symbols-outlined" aria-hidden="true">error</span>
            <span>${message}</span>
        `;
        errorElement.style.cssText = `
            color: #dc3545; 
            font-size: var(--font-size-xs); 
            margin-top: var(--spacing-xs);
            display: flex;
            align-items: center;
            gap: var(--spacing-xs);
        `;
        
        // Insert after the input group (new structure)
        const inputGroup = input.closest('.input-group');
        if (inputGroup) {
            inputGroup.parentNode.insertBefore(errorElement, inputGroup.nextSibling);
        } else {
            input.parentNode.appendChild(errorElement);
        }
        
        input.style.borderColor = '#dc3545';
        input.style.boxShadow = '0 0 0 3px rgba(220, 53, 69, 0.25)';
        
        if (document.querySelectorAll('.field-error').length === 1) {
            input.focus();
        }
    }
}

function clearErrorMessages() {
    const errors = document.querySelectorAll('.field-error');
    errors.forEach(error => error.remove());
    
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        input.style.borderColor = 'var(--main-color)';
        input.style.boxShadow = 'none';
    });
}

function showLoadingState() {
    const submitButton = document.querySelector('button[type="submit"]'); // Updated selector
    const overlay = document.getElementById('loading-overlay');
    
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.innerHTML = `
            <span class="material-symbols-outlined" aria-hidden="true">hourglass_empty</span>
            Signing In...
        `;
        submitButton.style.opacity = '0.7';
    }
    
    // Show loading overlay if it exists
    if (overlay) {
        overlay.classList.add('show');
        overlay.setAttribute('aria-hidden', 'false');
    }
}

function shakeForm() {
    const form = document.querySelector('form');
    if (form) {
        form.style.animation = 'shake 0.5s';
        setTimeout(() => {
            form.style.animation = '';
        }, 500);
    }
}

// Handle existing error alerts from PHP
document.addEventListener('DOMContentLoaded', function() {
    const errorAlert = document.querySelector('.alert-error');
    if (errorAlert) {
        shakeForm();
        
        // Auto-hide alert after 5 seconds
        setTimeout(() => {
            errorAlert.style.transition = 'opacity 0.5s';
            errorAlert.style.opacity = '0';
            setTimeout(() => {
                if (errorAlert.parentNode) {
                    errorAlert.remove();
                }
            }, 500);
        }, 5000);
    }
});

// Enhanced keyboard navigation
document.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        const activeElement = document.activeElement;
        if (activeElement.id === 'login_email') {
            e.preventDefault();
            document.getElementById('login_password').focus();
        }
        // If focused on password toggle, activate it
        else if (activeElement.classList.contains('password-toggle')) {
            e.preventDefault();
            activeElement.click();
        }
    }
});

// Add required CSS for animations and styling
const style = document.createElement('style');
style.textContent = `
    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
        20%, 40%, 60%, 80% { transform: translateX(5px); }
    }
    
    .input-group.focused .input-icon {
        color: var(--highlight-text) !important;
        opacity: 1 !important;
    }
    
    .field-error {
        animation: fadeInUp 0.3s ease;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .loading-overlay.show {
        display: flex !important;
    }
`;
document.head.appendChild(style);

console.log('Login logic initialized successfully');