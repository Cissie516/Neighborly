class SettingsManager {
    constructor() {
        this.initializeEventListeners();
        this.loadSettings();
        this.initializeToasts();
        this.initializeNavigation(); // Add navigation initialization
    }

    initializeNavigation() {
        // Handle settings navigation clicks
        const navItems = document.querySelectorAll('.settings-nav-item');
        const sections = document.querySelectorAll('.settings-section');

        navItems.forEach(item => {
            item.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                
                const targetSection = item.getAttribute('data-section');
                this.switchToSection(targetSection);
            });

            // Keyboard navigation support
            item.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    const targetSection = item.getAttribute('data-section');
                    this.switchToSection(targetSection);
                }
            });
        });
    }

    switchToSection(sectionName) {
        // Remove active class from all nav items
        document.querySelectorAll('.settings-nav-item').forEach(item => {
            item.classList.remove('active');
            item.setAttribute('aria-selected', 'false');
            item.setAttribute('tabindex', '-1');
        });

        // Hide all sections
        document.querySelectorAll('.settings-section').forEach(section => {
            section.classList.remove('active');
        });

        // Activate the clicked nav item
        const activeNavItem = document.querySelector(`[data-section="${sectionName}"]`);
        if (activeNavItem) {
            activeNavItem.classList.add('active');
            activeNavItem.setAttribute('aria-selected', 'true');
            activeNavItem.setAttribute('tabindex', '0');
        }

        // Show the target section
        const targetSection = document.getElementById(`${sectionName}-section`);
        if (targetSection) {
            targetSection.classList.add('active');
            targetSection.focus(); // For accessibility
        }
    }

    initializeEventListeners() {      
        const photoInput = document.getElementById('profile-photo');
        if (photoInput) {
            photoInput.addEventListener('change', this.handlePhotoUpload.bind(this));
        }    

        const themeSelect = document.getElementById('theme');
        if (themeSelect) {
            themeSelect.addEventListener('change', this.handleThemeChange.bind(this));
        }

        const forms = ['profile-form', 'preferences-form', 'security-form', 'privacyForm'];
        forms.forEach(formId => {
            const form = document.getElementById(formId);
            if (form) {
                form.addEventListener('submit', this.handleFormSubmit.bind(this));
            }
        });
    }

    initializeToasts() {
        if (!document.getElementById('toast-container')) {
            const toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 1000;
            `;
            document.body.appendChild(toastContainer);
        }
    }

    async loadSettings() {
        try {
            const response = await fetch('settings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_settings'
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            if (data.success && data.settings) {
                this.updateUI(data.settings);
            } else {
                console.error('Failed to load settings:', data.message);
                this.showError('Failed to load settings: ' + (data.message || 'Unknown error'));
            }
        } catch (error) {
            console.error('Error loading settings:', error);
            this.showError('An error occurred while loading settings');
        }
    }

    updateUI(settings) {
        try {
            console.log('Received settings:', settings);
            Object.keys(settings).forEach(key => {
                const element = document.querySelector(`[name="${key}"]`);
                if (element) {
                    if (element.type === 'checkbox') {
                        element.checked = settings[key] === '1' || settings[key] === true;
                    } else if (element.type === 'file') {
                        // Don't update file inputs
                    } else {
                        element.value = settings[key] || '';
                    }
                }
            });

            if (settings.theme) {
                this.applyTheme(settings.theme);
                const themeSelect = document.getElementById('theme');
                if (themeSelect) {
                    themeSelect.value = settings.theme;
                }
            }
            
            const photoPreview = document.getElementById('profile-photo-preview');
            if (photoPreview) {
                console.log('Profile photo value:', settings.profile_photo);
                const timestamp = new Date().getTime();
                const baseUrl = 'https://titan.csit.rmit.edu.au/~s3992896/final-website-milestone-3-group_11_wps_2025/';

                if (settings.profile_photo && settings.profile_photo.startsWith('photo_')) {
                    const fullUrl = window.location.href.substring(0, window.location.href.lastIndexOf('/') + 1);
                    
                    const photoUrl = `${fullUrl}get_profile_photo.php?path=${settings.profile_photo}&t=${timestamp}`;
                    console.log('Setting photo URL to:', photoUrl);
                    
                    fetch(photoUrl)
                        .then(response => response.text())
                        .then(data => {
                            photoPreview.src = data;
                        })
                        .catch(error => {
                            console.error('Fetch error:', error);
                            photoPreview.src = `${fullUrl}resources/img/logo.png`;
                        });
                } else {
                    console.log('Using default avatar');
                    const fullUrl = window.location.href.substring(0, window.location.href.lastIndexOf('/') + 1);
                    photoPreview.src = `${fullUrl}resources/img/logo.png`;
                }
            }
        } catch (error) {
            console.error('Error updating UI:', error);
        }
    }

    handlePhotoUpload(event) {
        const file = event.target.files[0];
        if (file) {
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            if (!allowedTypes.includes(file.type)) {
                this.showError('Please select a valid image file (JPG, JPEG, or PNG)');
                event.target.value = '';
                return;
            }

            // Validate file size (5MB)
            const maxSize = 5 * 1024 * 1024;
            if (file.size > maxSize) {
                this.showError('File size must be less than 5MB');
                event.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                const preview = document.getElementById('profile-photo-preview');
                if (preview) {
                    preview.src = e.target.result;
                }
            };
            reader.onerror = () => {
                this.showError('Error reading the selected file');
            };
            reader.readAsDataURL(file);
        }
    }

    handleThemeChange(event) {
        this.applyTheme(event.target.value);
        localStorage.setItem('theme', event.target.value);
    }

    applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
    }

    async handleFormSubmit(event) {
        event.preventDefault();
        
        try {
            // Show loading state
            this.showLoadingOverlay(true);
            
            const formData = new FormData(event.target);
            const formId = event.target.id;
            
            if (formId === 'security-form') {
                const currentPassword = formData.get('current_password');
                const newPassword = formData.get('new_password');
                const confirmPassword = formData.get('confirm_password');
                
                // Client-side validation
                if (!currentPassword || !newPassword || !confirmPassword) {
                    this.showError('All password fields are required');
                    this.showLoadingOverlay(false);
                    return;
                }
                
                if (newPassword !== confirmPassword) {
                    this.showError('New passwords do not match');
                    this.showLoadingOverlay(false);
                    return;
                }
                
                if (newPassword.length < 8) {
                    this.showError('New password must be at least 8 characters long');
                    this.showLoadingOverlay(false);
                    return;
                }
                
                // Check password strength
                if (!this.validatePasswordStrength(newPassword)) {
                    this.showError('Password must contain uppercase, lowercase, numbers, and special characters');
                    this.showLoadingOverlay(false);
                    return;
                }
                
                formData.append('action', 'change_password');
            } else {
                // For other forms, validate required fields
                if (formId === 'profile-form') {
                    const displayName = formData.get('display_name');
                    const email = formData.get('email');
                    
                    if (!displayName || !email) {
                        this.showError('Display name and email are required');
                        this.showLoadingOverlay(false);
                        return;
                    }
                    
                    if (!this.validateEmail(email)) {
                        this.showError('Please enter a valid email address');
                        this.showLoadingOverlay(false);
                        return;
                    }
                }
                
                formData.append('action', 'update_settings');
                formData.append('form_id', formId);
            }
            
            const response = await fetch('settings.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            if (data.success) {
                this.showSuccess(data.message || 'Settings updated successfully');
                
                if (formId === 'security-form') {
                    event.target.reset();
                }
                
                if (data.settings) {
                    this.updateUI(data.settings);
                } else {
                    await this.loadSettings();
                }
                
                if (formId === 'privacyForm') { 
                    this.updateCookiePreferences(formData);
                }
            } else {
                this.showError(data.message || 'Failed to update settings');
            }
        } catch (error) {
            console.error('Error updating settings:', error);
            this.showError('An error occurred while updating settings. Please try again.');
        } finally {
            this.showLoadingOverlay(false);
        }
    }

    validateEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }

    validatePasswordStrength(password) {
        const hasUpper = /[A-Z]/.test(password);
        const hasLower = /[a-z]/.test(password);
        const hasNumber = /\d/.test(password);
        const hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(password);
        
        return hasUpper && hasLower && hasNumber && hasSpecial;
    }

    showLoadingOverlay(show) {
        const overlay = document.getElementById('loading-overlay');
        if (overlay) {
            overlay.classList.toggle('show', show);
            overlay.setAttribute('aria-hidden', !show);
        }
    }

    updateCookiePreferences(formData) {
        const analyticsCookies = formData.get('analytics_cookies') === 'on';
        localStorage.setItem('analytics_cookies_enabled', analyticsCookies);
    }

    showSuccess(message) {
        this.showToast(message, 'success');
    }

    showError(message) {
        this.showToast(message, 'error');
    }

    showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.style.cssText = `
            padding: 15px 20px;
            margin-bottom: 10px;
            border-radius: 8px;
            color: white;
            background-color: ${type === 'success' ? '#4CAF50' : '#f44336'};
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            opacity: 0;
            transition: opacity 0.3s ease-in;
            max-width: 400px;
            word-wrap: break-word;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        `;
        
        // Add icon
        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined';
        icon.style.fontSize = '20px';
        icon.textContent = type === 'success' ? 'check_circle' : 'error';
        toast.appendChild(icon);
        
        const messageSpan = document.createElement('span');
        messageSpan.textContent = message;
        toast.appendChild(messageSpan);

        const container = document.getElementById('toast-container');
        container.appendChild(toast);

        // Trigger animation
        requestAnimationFrame(() => {
            toast.style.opacity = '1';
        });

        // Auto remove after 4 seconds
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                if (container.contains(toast)) {
                    container.removeChild(toast);
                }
            }, 300);
        }, 4000);

        // Allow manual dismissal by clicking
        toast.addEventListener('click', () => {
            toast.style.opacity = '0';
            setTimeout(() => {
                if (container.contains(toast)) {
                    container.removeChild(toast);
                }
            }, 300);
        });
    }
}

// Add CSS for toasts and enhanced styling
const style = document.createElement('style');
style.textContent = `
    #toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1000;
        pointer-events: none;
    }
    
    .toast {
        min-width: 250px;
        margin-bottom: 10px;
        animation: slideInRight 0.3s ease-in;
        pointer-events: auto;
        cursor: pointer;
    }
    
    .toast:hover {
        opacity: 0.9 !important;
    }
    
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    /* Enhanced form validation styles */
    .form-control:invalid {
        border-color: #dc3545;
        box-shadow: 0 0 0 2px rgba(220, 53, 69, 0.25);
    }
    
    .form-control:valid {
        border-color: #28a745;
    }
    
    /* Loading state for forms */
    .form-loading {
        pointer-events: none;
        opacity: 0.7;
    }
    
    .form-loading button {
        position: relative;
    }
    
    .form-loading button::after {
        content: '';
        position: absolute;
        width: 16px;
        height: 16px;
        margin: auto;
        border: 2px solid transparent;
        border-top-color: currentColor;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
`;
document.head.appendChild(style);

document.addEventListener('DOMContentLoaded', () => {
    new SettingsManager();
});