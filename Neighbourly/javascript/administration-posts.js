// Used to track which post is targeted for archiving
let archiveTargetId = null;
let archiveTargetType = null;

// Show archive confirmation modal
function showArchiveModal(id, type) {
    archiveTargetId = id;
    archiveTargetType = type;
    const modal = document.getElementById("archive-modal");
    modal.style.display = "flex";
    modal.classList.add("show");
    
    // Update modal content based on type
    const modalBody = modal.querySelector('.modal-body p');
    if (modalBody) {
        modalBody.textContent = `Are you sure you want to archive this ${type}? This action can be undone later.`;
    }
    
    // Prevent body scroll when modal is open
    document.body.style.overflow = 'hidden';
}

// Hide archive modal
function hideArchiveModal() {
    const modal = document.getElementById("archive-modal");
    modal.classList.remove("show");
    setTimeout(() => {
        modal.style.display = "none";
    }, 300); // Wait for animation to complete
    
    archiveTargetId = null;
    archiveTargetType = null;
    
    // Restore body scroll
    document.body.style.overflow = '';
}

function updatePostArchiveStatus(id, type, action, btn = null) {
    fetch('admin-post-action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${encodeURIComponent(id)}&type=${encodeURIComponent(type)}&action=${encodeURIComponent(action)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const isArchive = action === 'archive';

            // Update the parent element
            const parentElement = document.getElementById(`${type}-${id}`);
            if (parentElement) {
                parentElement.dataset.archived = isArchive ? "1" : "0";

                const targetBtn = btn || parentElement.querySelector('.archive-btn');
                if (targetBtn) {
                    targetBtn.dataset.archived = isArchive ? "1" : "0";
                    const icon = targetBtn.querySelector('.material-symbols-outlined');
                    if (icon) {
                        icon.textContent = isArchive ? "unarchive" : "inventory_2";
                    }
                }

                // Add/remove archived status badge for posts
                if (type === 'post') {
                    const postMeta = parentElement.querySelector('.post-meta');
                    const existingBadge = postMeta.querySelector('.status-badge.archived');
                    
                    if (isArchive && !existingBadge) {
                        const badge = document.createElement('span');
                        badge.className = 'status-badge archived';
                        badge.textContent = 'Archived';
                        postMeta.appendChild(badge);
                    } else if (!isArchive && existingBadge) {
                        existingBadge.remove();
                    }
                }
            }

            // For main posts, update all child replies too
            if (type === 'post') {
                const childReplies = parentElement.querySelectorAll('.reply-card');
                childReplies.forEach(reply => {
                    reply.dataset.archived = isArchive ? "1" : "0";

                    const replyBtn = reply.querySelector('.archive-btn');
                    if (replyBtn) {
                        replyBtn.dataset.archived = isArchive ? "1" : "0";
                        const icon = replyBtn.querySelector('.material-symbols-outlined');
                        if (icon) {
                            icon.textContent = isArchive ? "unarchive" : "inventory_2";
                        }
                    }
                });
            }

            applyFilters();
            
            // Show success message
            const statusWord = action === 'archive' ? 'archived' : 'recovered';
            console.log(`${type.charAt(0).toUpperCase() + type.slice(1)} ${statusWord} successfully`);
        } else {
            alert(`Failed to ${action} ${type}: ${data.message || 'Unknown error'}`);
        }

        if (action === 'archive') hideArchiveModal();
    })
    .catch(error => {
        console.error('Error:', error);
        alert(`An error occurred while attempting to ${action} the ${type}.`);
        if (action === 'archive') hideArchiveModal();
    });
}

// Apply current filters to posts
function applyFilters() {
    const searchQuery = document.getElementById('post-search').value.toLowerCase();
    const activeFilters = Array.from(document.querySelectorAll('.filter-pill.active')).map(pill => pill.dataset.filter);
    const sortBy = document.getElementById('sort-by').value;
    const selectedLocations = Array.from(document.querySelectorAll('.location-checkbox:checked')).map(cb => cb.value);

    const posts = document.querySelectorAll('.post-card');
    let visiblePosts = [];

    posts.forEach(post => {
        let visible = true;
        const content = post.querySelector('.post-content').textContent.toLowerCase();
        const isPostArchived = post.dataset.archived === "1";
        const isPostDeleted = post.dataset.deleted === "1";
        const location = post.dataset.location;

        // Search filter
        if (searchQuery && !content.includes(searchQuery)) {
            visible = false;
        }

        // Location filter
        if (selectedLocations.length > 0 && !selectedLocations.includes(location)) {
            visible = false;
        }

        // Archive and delete filtering logic
        const includeArchived = activeFilters.includes('archived');
        const onlyArchived = activeFilters.includes('onlyArchived');
        const includeDeleted = activeFilters.includes('deleted');
        const onlyDeleted = activeFilters.includes('onlyDeleted');
        
        if (onlyDeleted) {
            // Only show deleted posts OR posts that have deleted replies
            const hasDeletedReplies = post.querySelectorAll('.reply-card[data-deleted="1"]').length > 0;
            visible = visible && (isPostDeleted || hasDeletedReplies);
        } else if (onlyArchived) {
            // Only show archived posts OR posts that have archived replies
            const hasArchivedReplies = post.querySelectorAll('.reply-card[data-archived="1"]').length > 0;
            visible = visible && (isPostArchived || hasArchivedReplies);
        } else {
            // Default filtering
            if (!includeDeleted) {
                visible = visible && !isPostDeleted;
            }
            if (!includeArchived) {
                visible = visible && !isPostArchived;
            }
        }

        // Handle replies visibility
        const replies = post.querySelectorAll('.reply-card');
        replies.forEach(reply => {
            const isReplyArchived = reply.dataset.archived === "1";
            const isReplyDeleted = reply.dataset.deleted === "1";
            let replyVisible = true;

            if (onlyDeleted) {
                // Only show deleted replies
                replyVisible = isReplyDeleted;
            } else if (onlyArchived) {
                // Only show archived replies
                replyVisible = isReplyArchived;
            } else {
                // Default: hide deleted and/or archived replies unless explicitly included
                if (!includeDeleted) {
                    replyVisible = replyVisible && !isReplyDeleted;
                }
                if (!includeArchived) {
                    replyVisible = replyVisible && !isReplyArchived;
                }
            }

            reply.style.display = replyVisible ? 'block' : 'none';
        });

        // If "only deleted" is selected and the post itself isn't deleted,
        // but has deleted replies, still show the post but only deleted replies
        if (onlyDeleted && !isPostDeleted) {
            const hasVisibleDeletedReplies = Array.from(replies).some(reply => 
                reply.dataset.deleted === "1" && reply.style.display !== 'none'
            );
            visible = visible && hasVisibleDeletedReplies;
        }

        // If "only archived" is selected and the post itself isn't archived,
        // but has archived replies, still show the post but only archived replies
        if (onlyArchived && !isPostArchived) {
            const hasVisibleArchivedReplies = Array.from(replies).some(reply => 
                reply.dataset.archived === "1" && reply.style.display !== 'none'
            );
            visible = visible && hasVisibleArchivedReplies;
        }

        // Update reply count in header
        const repliesHeader = post.querySelector('.replies-header');
        if (repliesHeader) {
            const visibleRepliesCount = Array.from(replies).filter(reply => 
                reply.style.display !== 'none'
            ).length;
            
            const countSpan = repliesHeader.querySelector('span:last-child');
            if (countSpan && visibleRepliesCount > 0) {
                countSpan.textContent = `${visibleRepliesCount} ${visibleRepliesCount === 1 ? 'Reply' : 'Replies'}`;
                repliesHeader.style.display = 'flex';
            } else if (countSpan) {
                repliesHeader.style.display = 'none';
            }
        }

        post.style.display = visible ? 'block' : 'none';
        if (visible) visiblePosts.push(post);
    });

    // Sort visible posts
    if (sortBy === 'time-asc') {
        visiblePosts.sort((a, b) => {
            const timeA = a.querySelector('.post-time').textContent;
            const timeB = b.querySelector('.post-time').textContent;
            return new Date(timeA) - new Date(timeB);
        });
    } else {
        visiblePosts.sort((a, b) => {
            const timeA = a.querySelector('.post-time').textContent;
            const timeB = b.querySelector('.post-time').textContent;
            return new Date(timeB) - new Date(timeA);
        });
    }

    // Reorder posts in DOM
    const postsList = document.getElementById('post-list');
    visiblePosts.forEach(post => {
        postsList.appendChild(post);
    });

    // Update empty state
    if (visiblePosts.length === 0) {
        showEmptyState();
    } else {
        hideEmptyState();
    }
}

// Show empty state message
function showEmptyState() {
    let emptyState = document.querySelector('.posts-empty-state');
    if (!emptyState) {
        emptyState = document.createElement('div');
        emptyState.className = 'posts-empty-state';
        emptyState.innerHTML = `
            <span class="material-symbols-outlined">forum</span>
            <h3>No posts found</h3>
            <p>No posts match your current filters.</p>
        `;
        document.getElementById('post-list').appendChild(emptyState);
    }
    emptyState.style.display = 'block';
}

// Hide empty state message
function hideEmptyState() {
    const emptyState = document.querySelector('.posts-empty-state');
    if (emptyState) {
        emptyState.style.display = 'none';
    }
}

// Toggle replies visibility
function toggleReplies(header) {
    const repliesList = header.nextElementSibling;
    const isHidden = repliesList.classList.contains('hidden');
    
    if (isHidden) {
        repliesList.classList.remove('hidden');
    } else {
        repliesList.classList.add('hidden');
    }
}

// Initialize all functionality
function initializeAdminPosts() {
    // Filter panel toggle
    const filterToggle = document.getElementById('filter-toggle');
    const filterPanel = document.getElementById('posts-filter-panel');
    
    filterToggle?.addEventListener('click', () => {
        filterPanel.classList.toggle('hidden');
    });

    // Location dropdown toggle
    const locationPill = document.getElementById('location-pill');
    const locationOptions = document.getElementById('posts-location-options');
    
    locationPill?.addEventListener('click', () => {
        locationOptions.classList.toggle('hidden');
    });

    // Enhanced search with debouncing
    const searchInput = document.getElementById('post-search');
    let searchTimeout;
    
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            applyFilters();
        }, 300);
    });

    // Sort dropdown
    document.getElementById('sort-by')?.addEventListener('change', applyFilters);

    // Filter pills
    document.querySelectorAll('.filter-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            pill.classList.toggle('active');
            applyFilters();
        });
    });

    // Location checkboxes
    document.querySelectorAll('.location-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', applyFilters);
    });

// Archive buttons - use event delegation for dynamic content
document.addEventListener('click', function(e) {
    if (e.target.closest('.archive-btn')) {
        const btn = e.target.closest('.archive-btn');
        const { id, type, archived } = btn.dataset;
        
        if (archived === "1") {
            updatePostArchiveStatus(id, type, 'recover', btn);
        } else {
            showArchiveModal(id, type);
        }
    }
});

// Content toggle buttons - use event delegation
document.addEventListener('click', function(e) {
    if (e.target.closest('.content-toggle')) {
        toggleContent(e.target.closest('.content-toggle'));
    }
});

// Reply toggle buttons - use event delegation
document.addEventListener('click', function(e) {
    if (e.target.closest('.reply-toggle')) {
        toggleReplyContent(e.target.closest('.reply-toggle'));
    }
});

// Replies headers - use event delegation
document.addEventListener('click', function(e) {
    if (e.target.closest('.replies-header')) {
        toggleReplies(e.target.closest('.replies-header'));
    }
});

// Modal buttons
document.getElementById('confirm-archive')?.addEventListener('click', () => {
    if (archiveTargetId && archiveTargetType) {
        updatePostArchiveStatus(archiveTargetId, archiveTargetType, 'archive');
    }
});

document.getElementById('cancel-archive')?.addEventListener('click', hideArchiveModal);

// Close modal when clicking outside
document.getElementById('archive-modal')?.addEventListener('click', (e) => {
    if (e.target.id === 'archive-modal') {
        hideArchiveModal();
    }
});
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', initializeAdminPosts);