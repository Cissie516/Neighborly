document.addEventListener('DOMContentLoaded', function() {
   
    const savedTheme = localStorage.getItem('theme') || 'light';
    applyTheme(savedTheme);


    const themeSelect = document.getElementById('theme');
    if (themeSelect) {
        themeSelect.value = savedTheme;
        themeSelect.addEventListener('change', function() {
            const newTheme = this.value;
            applyTheme(newTheme);
            saveThemePreference(newTheme);
        });
    }
});


function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
}


function saveThemePreference(theme) {
    if (document.getElementById('preferences-form')) {
        const form = document.getElementById('preferences-form');
        const formData = new FormData(form);
        
        fetch('settings.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
        })
        .catch(error => {
        });
    }
} 