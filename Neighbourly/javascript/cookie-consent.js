document.addEventListener('DOMContentLoaded', function () {
    if (!localStorage.getItem('cookieConsent')) {
        showCookieConsentPopup();
    }
});

function showCookieConsentPopup() {
    const popup = document.createElement('div');
    popup.id = 'cookie-consent-popup';
    popup.innerHTML = `
        <div class="cookie-popup-content">
            <h3>🍪 Cookies Notice</h3>
            <p>We use cookies to improve your experience. By clicking "Accept", you will agree to our use of cookies. <a href="privacy-policy.php" target="_blank">Learn more</a></p>
            <div class="cookie-popup-actions">
                <button id="cookie-accept">Accept</button>
                <button id="cookie-decline">Decline</button>
            </div>
        </div>
    `;
    document.body.appendChild(popup);

    document.getElementById('cookie-accept').onclick = function () {
        localStorage.setItem('cookieConsent', 'accepted');
        popup.remove();
    };
    document.getElementById('cookie-decline').onclick = function () {
        localStorage.setItem('cookieConsent', 'declined');
        popup.remove();
    };
} 