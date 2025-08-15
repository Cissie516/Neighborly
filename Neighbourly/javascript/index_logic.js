document.addEventListener('DOMContentLoaded', function() {
    console.log('Community Connect Homepage loaded successfully!');

    document.querySelectorAll('.card.card-area').forEach(card => {
        card.addEventListener('click', () => {
            const suburbId = card.getAttribute('data-id');
            if (suburbId) {
                window.location.href = `discussion.php?suburb=${suburbId}`;
            }
        });
    });
    
    // Initialize all homepage
    initializeHeroSection();
    initializeCommunityMap();
    initializeAreaCards();
    initializeButtons();
    addEntranceAnimations();
});

    // Hero section
function initializeHeroSection() {
    
    const getStartedBtn = document.querySelector('.cta-buttons .btn-primary');
    const findAreaBtn = document.querySelector('.cta-buttons .btn-secondary');
    
    // Get Started button
    if (getStartedBtn) {
        getStartedBtn.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
            this.style.opacity = '0.9';
        });
        
        getStartedBtn.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.opacity = '1';
        });

        getStartedBtn.addEventListener('click', function() {
            console.log('Redirecting to registration...');
           
        });
    }

    // Find My Area button
    if (findAreaBtn) {
        findAreaBtn.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'var(--highlight-text, #007bff)';
            this.style.color = 'white';
        });
        
        findAreaBtn.addEventListener('mouseleave', function() {
            this.style.backgroundColor = 'transparent';
            this.style.color = 'var(--highlight-text, #007bff)';
        });
    }
}
// scroll to areas section
function scrollToAreas() {
    const areasSection = document.getElementById('areas');
    if (areasSection) {
        areasSection.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// Button 
function initializeButtons() {
    // CTA
    const ctaButton = document.querySelector('.btn-cta');
    if (ctaButton) {
        ctaButton.style.transition = 'all 0.3s ease';
        
        ctaButton.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.05)';
            this.style.boxShadow = '0 5px 20px rgba(0, 42, 111, 0.3)';
        });
        
        ctaButton.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.boxShadow = 'none';
        });

        ctaButton.addEventListener('click', function() {
            console.log('Redirecting to registration page...');
        });
    }
    
    // Navig.
    const navLinks = document.querySelectorAll('.nav-left a, .nav-right a');
    navLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            if (!this.classList.contains('active')) {
                this.style.opacity = '0.8';
            }
        });
        
        link.addEventListener('mouseleave', function() {
            this.style.opacity = '1';
        });

        
        link.addEventListener('click', function(e) {
            const linkText = this.textContent.trim();
            if (linkText !== 'Homepage' && linkText !== 'Register' && linkText !== 'Login') {
                e.preventDefault();
                alert(`🚧 ${linkText} page coming soon!\n\nThis will be implemented by your teammates.`);
            }
        });
    });
}

// Add entrance animations to sections
function addEntranceAnimations() {
    const sections = document.querySelectorAll('.post');
    

    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                observer.unobserve(entry.target); // Only animate once
            }
        });
    }, observerOptions);
    
    
    sections.forEach((section, index) => {
       
        section.style.opacity = '0';
        section.style.transform = 'translateY(30px)';
        section.style.transition = `all 0.6s ease ${index * 0.1}s`;
        
        observer.observe(section);
    });
}


function smoothScrollTo(elementId) {
    const element = document.getElementById(elementId);
    if (element) {
        element.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }
}

// Add keyboard navigation
document.addEventListener('keydown', function(e) {
   
    if (e.key === 'r' || e.key === 'R') {
        if (e.ctrlKey || e.metaKey) return; 
        
        const registerButton = document.querySelector('.btn-primary');
        if (registerButton) {
            registerButton.click();
        }
    }
    
    
    if (e.key === 'a' || e.key === 'A') {
        if (e.ctrlKey || e.metaKey) return;
        
        scrollToAreas();
    }
});

console.log(`
🌟 Community Connect Homepage
📍 Available shortcuts:
   - Press 'R' to register
   - Press 'A' to view areas
   - Click any area to join with pre-selection
`);


window.CommunityConnect = {
    scrollToAreas,
    smoothScrollTo
};
