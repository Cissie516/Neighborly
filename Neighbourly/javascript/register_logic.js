document.addEventListener('DOMContentLoaded', function() {
    console.log('Registration page loaded');
    
    initializeFormValidation();
    initializeCaptcha();
    initializePasswordStrength();
    initializeInputAnimations();
    initializePasswordToggles();
    initializeFocusManagement();
    initializeLoadingState();
    initializeKeyboardNavigation();
    initializeAutoFocus();
    initializeAlertAutoFade();
});

function initializeFormValidation() {
    const registerForm = document.querySelector('form[method="POST"]');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const captcha = document.getElementById('captcha').value.trim();
            const agreeTerms = document.getElementById('agree_terms').checked;
            
            clearErrorMessages();
            
            if (name.length < 2) {
                e.preventDefault();
                showFieldError('name', 'Name must be at least 2 characters long');
                return;
            }
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showFieldError('email', 'Please enter a valid email address');
                return;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                showFieldError('password', 'Password must be at least 6 characters long');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                showFieldError('confirm_password', 'Passwords do not match');
                return;
            }
            
            if (captcha.length !== 6) {
                e.preventDefault();
                showFieldError('captcha', 'Please enter the 6-character verification code');
                return;
            }
            
            if (!agreeTerms) {
                e.preventDefault();
                showError('You must agree to the Terms of Service and Privacy Policy');
                return;
            }
            
            showLoadingState();
        });
    }
    
    // Real-time password confirmation validation with fixed duplicate error issue
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (passwordInput && confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            // Clear any existing errors first
            clearFieldError('confirm_password');
            
            if (this.value && this.value !== passwordInput.value) {
                this.style.borderColor = '#dc3545';
                showFieldError('confirm_password', 'Passwords do not match', false);
            } else if (this.value && this.value === passwordInput.value) {
                this.style.borderColor = '#28a745';
            } else {
                this.style.borderColor = '#ddd';
            }
        });
        
        passwordInput.addEventListener('input', function() {
            if (confirmPasswordInput.value) {
                // Clear existing error first
                clearFieldError('confirm_password');
                
                // Then check if they match
                if (confirmPasswordInput.value !== this.value) {
                    confirmPasswordInput.style.borderColor = '#dc3545';
                    showFieldError('confirm_password', 'Passwords do not match', false);
                } else {
                    confirmPasswordInput.style.borderColor = '#28a745';
                }
            }
        });
    }
}

function initializeCaptcha() {
    const captchaRefresh = document.querySelector('.captcha-refresh');
    if (captchaRefresh) {
        captchaRefresh.addEventListener('click', function() {
            this.style.transform = 'rotate(360deg)';
            setTimeout(() => {
                window.location.reload();
            }, 300);
        });
        
        captchaRefresh.addEventListener('mouseenter', function() {
            this.style.background = '#e0e0e0';
        });
        
        captchaRefresh.addEventListener('mouseleave', function() {
            this.style.background = '';
        });
    }
    
    const captchaInput = document.getElementById('captcha');
    if (captchaInput) {
        captchaInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            if (this.value.length > 6) {
                this.value = this.value.slice(0, 6);
            }
        });
    }
}

function initializePasswordStrength() {
    const passwordInput = document.getElementById('password');
    
    if (passwordInput && !passwordInput.parentNode.querySelector('.password-strength')) {
        const strengthContainer = document.createElement('div');
        strengthContainer.className = 'password-strength-container';
        strengthContainer.style.cssText = 'margin-top: 5px;';
        
        const strengthIndicator = document.createElement('div');
        strengthIndicator.className = 'password-strength';
        strengthIndicator.style.cssText = 'height: 5px; border-radius: 3px; transition: all 0.3s; background: #e0e0e0;';
        
        const strengthText = document.createElement('small');
        strengthText.className = 'password-strength-text';
        strengthText.style.cssText = 'display: block; margin-top: 5px; font-size: 12px; color: #666;';
        
        strengthContainer.appendChild(strengthIndicator);
        strengthContainer.appendChild(strengthText);
        passwordInput.closest('.form-group').appendChild(strengthContainer);
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
           
            if (password.length === 0) {
                strengthIndicator.style.width = '0%';
                strengthText.textContent = '';
            } else if (strength < 30) {
                strengthIndicator.style.width = '33%';
                strengthIndicator.style.backgroundColor = '#dc3545';
                strengthText.textContent = 'Weak password';
                strengthText.style.color = '#dc3545';
            } else if (strength < 60) {
                strengthIndicator.style.width = '66%';
                strengthIndicator.style.backgroundColor = '#ffc107';
                strengthText.textContent = 'Medium strength';
                strengthText.style.color = '#ffc107';
            } else {
                strengthIndicator.style.width = '100%';
                strengthIndicator.style.backgroundColor = '#28a745';
                strengthText.textContent = 'Strong password';
                strengthText.style.color = '#28a745';
            }
        });
    }
}

function calculatePasswordStrength(password) {
    let strength = 0;
    
    if (password.length >= 8) strength += 20;
    if (password.length >= 12) strength += 20;
    
    if (/[a-z]/.test(password)) strength += 20;
    if (/[A-Z]/.test(password)) strength += 20;
    if (/[0-9]/.test(password)) strength += 20;
    if (/[^a-zA-Z0-9]/.test(password)) strength += 20;
    
    return Math.min(strength, 100);
}

function initializeInputAnimations() {
    const inputs = document.querySelectorAll('input[type="text"], input[type="email"], input[type="password"]');
    
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.style.borderColor = '#007bff';
            this.style.boxShadow = '0 0 0 2px rgba(0, 123, 255, 0.25)';
        });
        
        input.addEventListener('blur', function() {
            if (this.style.borderColor !== 'rgb(220, 53, 69)' && this.style.borderColor !== 'rgb(40, 167, 69)') {
                this.style.borderColor = '#ddd';
            }
            this.style.boxShadow = 'none';
        });
    });
}

function initializePasswordToggles() {
    const passwordToggles = document.querySelectorAll('.password-toggle');
    passwordToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = this.previousElementSibling;
            const icon = this.querySelector('.material-symbols-outlined');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                input.type = 'password';
                icon.textContent = 'visibility';
            }
        });
    });
}

function initializeFocusManagement() {
    const inputGroups = document.querySelectorAll('.input-group');
    inputGroups.forEach(group => {
        const input = group.querySelector('.form-control');
        if (input) {
            input.addEventListener('focus', () => {
                group.classList.add('focused');
            });
            
            input.addEventListener('blur', () => {
                group.classList.remove('focused');
            });
        }
    });
}

function initializeLoadingState() {
    const form = document.querySelector('form[method="POST"]');
    const loadingOverlay = document.getElementById('loading-overlay');
    
    if (form && loadingOverlay) {
        form.addEventListener('submit', function(e) {
            // Only show loading if basic validation passes
            const requiredInputs = form.querySelectorAll('input[required]');
            let allValid = true;
            
            requiredInputs.forEach(input => {
                if (input.type === 'checkbox') {
                    if (!input.checked) allValid = false;
                } else {
                    if (!input.value.trim()) allValid = false;
                }
            });
            
            if (allValid) {
                loadingOverlay.classList.add('show');
                loadingOverlay.setAttribute('aria-hidden', 'false');
            }
        });
    }
}

function initializeKeyboardNavigation() {
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            const activeElement = document.activeElement;
            const formElements = Array.from(document.querySelectorAll('input:not([type="submit"]):not([type="hidden"]), button[type="submit"]'));
            const currentIndex = formElements.indexOf(activeElement);
            
            if (currentIndex > -1 && currentIndex < formElements.length - 1) {
                e.preventDefault();
                formElements[currentIndex + 1].focus();
            }
        }
    });
}

function initializeAutoFocus() {
    const firstEmptyField = document.querySelector('input[type="text"]:not([value]), input[type="email"]:not([value])');
    if (firstEmptyField) {
        firstEmptyField.focus();
    }
}

function initializeAlertAutoFade() {
    const errorAlert = document.querySelector('.alert-error');
    if (errorAlert) {
        setTimeout(() => {
            errorAlert.style.transition = 'opacity 0.5s';
            errorAlert.style.opacity = '0.8';
        }, 8000);
    }

    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.transition = 'opacity 0.5s ease';
            successAlert.style.opacity = '0.8';
        }, 10000);
    }
}

function showError(message) {
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    const alert = document.createElement('div');
    alert.className = 'alert alert-error';
    alert.setAttribute('role', 'alert');
    alert.setAttribute('aria-live', 'polite');
    
    alert.innerHTML = `
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <div class="alert-content">
            <strong>Registration Failed</strong>
            <p>${message}</p>
        </div>
    `;
    
    const registerCard = document.querySelector('.register-card');
    if (registerCard) {
        const cardHeader = registerCard.querySelector('.card-header');
        cardHeader.insertAdjacentElement('afterend', alert);
        
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    }
}

function showFieldError(fieldId, message, focus = true) {
    const field = document.getElementById(fieldId);
    if (field) {
        // Clear any existing error first - this fixes the duplicate issue
        clearFieldError(fieldId);
        
        const errorElement = document.createElement('div');
        errorElement.className = 'field-error';
        errorElement.textContent = message;
        
        // Find the appropriate place to insert the error
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            formGroup.appendChild(errorElement);
        } else {
            field.parentNode.appendChild(errorElement);
        }
        
        field.style.borderColor = '#dc3545';
        field.classList.add('error');
        
        if (focus && document.querySelectorAll('.field-error').length === 1) {
            field.focus();
        }
    }
}

function clearFieldError(fieldId) {
    const field = document.getElementById(fieldId);
    if (field) {
        // Remove all existing errors for this field
        const formGroup = field.closest('.form-group');
        if (formGroup) {
            const errors = formGroup.querySelectorAll('.field-error');
            errors.forEach(error => error.remove());
        }
        
        // Also check parent node for errors
        const parentErrors = field.parentNode.querySelectorAll('.field-error');
        parentErrors.forEach(error => error.remove());
        
        if (field.style.borderColor === 'rgb(220, 53, 69)') {
            field.style.borderColor = '#ddd';
        }
        field.classList.remove('error');
    }
}

function clearErrorMessages() {
    document.querySelectorAll('.field-error').forEach(error => error.remove());
    document.querySelectorAll('.alert:not(.alert-success)').forEach(alert => alert.remove());
    
    const inputs = document.querySelectorAll('input');
    inputs.forEach(input => {
        if (input.style.borderColor === 'rgb(220, 53, 69)') {
            input.style.borderColor = '#ddd';
        }
        input.classList.remove('error');
    });
}

function showLoadingState() {
    const submitButton = document.querySelector('.submit-btn');
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.innerHTML = `
            <span class="material-symbols-outlined" aria-hidden="true">hourglass_empty</span>
            Creating Account...
        `;
        submitButton.style.opacity = '0.7';
    }
}

function showSuccess(message) {
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    const alert = document.createElement('div');
    alert.className = 'alert alert-success';
    alert.setAttribute('role', 'alert');
    alert.setAttribute('aria-live', 'polite');
    
    alert.innerHTML = `
        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
        <div class="alert-content">
            <strong>Welcome to Community Connect!</strong>
            <p>${message}</p>
        </div>
    `;
    
    const registerCard = document.querySelector('.register-card');
    if (registerCard) {
        const cardHeader = registerCard.querySelector('.card-header');
        cardHeader.insertAdjacentElement('afterend', alert);
    }
}

console.log('Enhanced register logic initialized successfully');