function initializeCollapsibleSections() {
    // Find all poll sections and make them collapsible
    const pollSections = document.querySelectorAll('.poll-section');
    
    pollSections.forEach((section, index) => {
        // Skip sections that are already initialized
        if (section.querySelector('.poll-section-header')) {
            return;
        }
        
        // Skip the "Add New Question" section
        if (section.querySelector('#toggle-question-form') || 
            section.classList.contains('add-question-section')) {
            section.classList.add('add-question-section');
            return;
        }
        
        const h4 = section.querySelector('h4');
        if (!h4) return;
        
        // Create header structure
        const header = document.createElement('div');
        header.className = 'poll-section-header';
        header.setAttribute('role', 'button');
        header.setAttribute('tabindex', '0');
        header.setAttribute('aria-expanded', 'false');
        header.setAttribute('aria-controls', `poll-content-${index}`);
        
        // Move h4 into header
        header.appendChild(h4);
        
        // Add vote count indicator if there are votes
        const voteCountElement = getVoteCount(section);
        if (voteCountElement) {
            header.appendChild(voteCountElement);
        }
        
        // Add toggle indicator
        const toggle = document.createElement('span');
        toggle.className = 'poll-section-toggle';
        toggle.innerHTML = '▼';
        toggle.setAttribute('aria-hidden', 'true');
        header.appendChild(toggle);
        
        // Create content wrapper
        const content = document.createElement('div');
        content.className = 'poll-section-content';
        content.id = `poll-content-${index}`;
        
        // Move all content except h4 into content wrapper
        const children = Array.from(section.children);
        children.forEach(child => {
            if (child !== h4) {
                content.appendChild(child);
            }
        });
        
        // Rebuild section structure
        section.innerHTML = '';
        section.appendChild(header);
        section.appendChild(content);
        
        // Add click handlers
        header.addEventListener('click', () => toggleSection(section, header));
        header.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleSection(section, header);
            }
        });
    });
}

function toggleSection(section, header) {
    const isExpanded = section.classList.contains('expanded');
    const content = section.querySelector('.poll-section-content');
    
    if (isExpanded) {
        // Collapse
        section.classList.remove('expanded');
        header.setAttribute('aria-expanded', 'false');
        content.style.maxHeight = '0';
    } else {
        // Expand
        section.classList.add('expanded');
        header.setAttribute('aria-expanded', 'true');
        
        // Calculate actual height for smooth animation
        content.style.maxHeight = content.scrollHeight + 'px';
        
        // After animation, set to auto for dynamic content
        setTimeout(() => {
            if (section.classList.contains('expanded')) {
                content.style.maxHeight = 'none';
            }
        }, 300);
    }
}

function getVoteCount(section) {
    // Look for vote totals in the section - but only in poll-results divs
    const pollResults = section.querySelector('.poll-results');
    if (!pollResults) return null;
    
    const totalElements = pollResults.querySelectorAll('div');
    let voteCount = null;
    
    totalElements.forEach(el => {
        const text = el.textContent;
        if (text.includes('Total votes:') || text.includes('Total time votes:')) {
            const match = text.match(/(\d+)/);
            if (match) {
                voteCount = parseInt(match[1]);
            }
        }
    });
    
    if (voteCount !== null && voteCount > 0) {
        const countElement = document.createElement('span');
        countElement.className = 'poll-vote-count';
        countElement.textContent = `${voteCount} vote${voteCount !== 1 ? 's' : ''}`;
        return countElement;
    }
    
    return null;
}

function clearExistingCollapsibleStructure() {
    // Remove any existing collapsible structure to prevent duplicates
    const existingHeaders = document.querySelectorAll('.poll-section-header');
    existingHeaders.forEach(header => {
        const section = header.closest('.poll-section');
        if (section && !section.classList.contains('add-question-section')) {
            // Extract the original content
            const content = section.querySelector('.poll-section-content');
            const h4 = header.querySelector('h4');
            
            if (content && h4) {
                // Rebuild original structure
                section.innerHTML = '';
                section.appendChild(h4);
                
                // Move content back
                const children = Array.from(content.children);
                children.forEach(child => {
                    section.appendChild(child);
                });
            }
        }
    });
}

function handleDynamicContent() {
    // Re-initialize when content is updated via AJAX
    const observer = new MutationObserver((mutations) => {
        let shouldReinitialize = false;
        
        mutations.forEach((mutation) => {
            if (mutation.type === 'childList' && 
                mutation.target.classList.contains('poll-container')) {
                shouldReinitialize = true;
            }
        });
        
        if (shouldReinitialize) {
            // Clear existing structure first, then reinitialize
            setTimeout(() => {
                clearExistingCollapsibleStructure();
                initializeCollapsibleSections();
            }, 100);
        }
    });
    
    const pollContainer = document.querySelector('.poll-container');
    if (pollContainer) {
        observer.observe(pollContainer, {
            childList: true,
            subtree: true
        });
    }
}

// Enhanced initialization for polls
document.addEventListener('DOMContentLoaded', function() {
    // Initialize collapsible sections
    initializeCollapsibleSections();
    
    // Handle dynamic content updates
    handleDynamicContent();
    
    // Existing poll functionality (keep your existing code)
    initializeExistingPollFunctionality();
});

function initializeExistingPollFunctionality() {
    // Toggle new question form (existing functionality)
    const toggleBtn = document.getElementById('toggle-question-form');
    const formContainer = document.getElementById('question-form-container');
    
    if (toggleBtn && formContainer) {
        // Remove existing listeners to prevent duplicates
        const newToggleBtn = toggleBtn.cloneNode(true);
        toggleBtn.parentNode.replaceChild(newToggleBtn, toggleBtn);
        
        newToggleBtn.addEventListener('click', function() {
            const isVisible = formContainer.style.display !== 'none';
            formContainer.style.display = isVisible ? 'none' : 'block';
            newToggleBtn.textContent = isVisible ? 'Add a New Question' : 'Cancel';
        });
    }

    // Handle AJAX form submissions for better UX
    const timeForm = document.getElementById('time-form');
    if (timeForm) {
        // Remove existing listeners
        const newTimeForm = timeForm.cloneNode(true);
        timeForm.parentNode.replaceChild(newTimeForm, timeForm);
        
        newTimeForm.addEventListener('submit', function(e) {
            handlePollSubmit(e, 'time');
        });
    }

    // Handle category voting forms
    document.querySelectorAll('.poll-form').forEach(form => {
        // Remove existing listeners
        const newForm = form.cloneNode(true);
        form.parentNode.replaceChild(newForm, form);
        
        newForm.addEventListener('submit', function(e) {
            handlePollSubmit(e, 'category');
        });
    });

    function handlePollSubmit(event, type) {
        event.preventDefault();
        
        const form = event.target;
        const formData = new FormData(form);
        const button = form.querySelector('button[type="submit"]');
        
        // Disable button during submission
        const originalText = button.textContent;
        button.disabled = true;
        button.textContent = 'Voting...';
        
        // Get current URL parameters for AJAX
        const params = new URLSearchParams(window.location.search);
        params.set('ajax_poll', '1');
        
        fetch('discussion.php?' + params.toString(), {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => response.text())
        .then(html => {
            // Update poll container
            const pollContainer = document.querySelector('.poll-container');
            if (pollContainer) {
                pollContainer.innerHTML = html;
                
                // Re-initialize collapsible sections
                setTimeout(() => {
                    initializeCollapsibleSections();
                    initializeExistingPollFunctionality();
                }, 50);
            }
        })
        .catch(error => {
            console.error('Error submitting vote:', error);
            button.textContent = originalText;
            button.disabled = false;
        });
    }
}