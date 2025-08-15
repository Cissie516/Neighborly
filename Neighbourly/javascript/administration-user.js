/**
 * Modern User Panel Management System
 * Enhanced for 50/50 layout with compact activity log
 */
class UserPanel {
    constructor() {
        this.currentUserId = null;
        this.editState = false;
        this.activityLogVisible = false;
        this.postsLogVisible = false;
        this.isSaving = false;
        this.currentActivityData = [];
        this.filteredActivityData = [];
        
        this.init();
    }

    init() {
        this.attachEventListeners();
        this.initializeFilters();
        this.initializeSearch();
        this.initializeKeyboardNavigation();
        console.log('User Panel initialized');
    }

    // ===============================================
    // EVENT LISTENERS
    // ===============================================

    attachEventListeners() {
        // User row clicks
        this.attachUserRowListeners();
        
        // Panel controls
        this.attachPanelControls();
        
        // Filter system
        this.attachFilterListeners();
        
        // Management actions
        this.attachManagementActions();
        
        // Activity and Posts log controls
        this.attachLogControls();
        
        // Search functionality
        this.attachSearchListeners();
    }

    attachUserRowListeners() {
        const userList = document.querySelector('.user-list');
        if (!userList) return;

        userList.addEventListener('click', (e) => {
            const userRow = e.target.closest('.user-row');
            if (!userRow) return;

            e.preventDefault();
            e.stopPropagation();

            const userData = this.extractUserData(userRow);
            this.openUserPanel(userData);
        });
    }

    attachPanelControls() {
        // Edit button
        const editButton = document.getElementById('edit-button');
        if (editButton) {
            editButton.addEventListener('click', () => this.toggleEdit());
        }

        // Close button
        const closeButton = document.querySelector('.close-btn');
        if (closeButton) {
            closeButton.addEventListener('click', () => this.closePanel());
        }

        // Save button
        const saveButton = document.getElementById('user-save-btn');
        if (saveButton) {
            saveButton.addEventListener('click', () => this.save());
        }
    }

    attachFilterListeners() {
        // Create user button
        const createButton = document.getElementById('create-user-btn');
        if (createButton) {
            createButton.addEventListener('click', () => this.openCreateMode());
        }
    }

    attachManagementActions() {
        // Lock/Unlock actions
        const lockButton = document.getElementById('lock-button');
        const unlockButton = document.getElementById('unlock-button');
        
        if (lockButton) {
            lockButton.addEventListener('click', () => this.confirmAction('lock'));
        }
        
        if (unlockButton) {
            unlockButton.addEventListener('click', () => this.confirmAction('unlock'));
        }

        // Ban/Unban actions
        const banButton = document.getElementById('ban-button');
        const unbanButton = document.getElementById('unban-button');
        
        if (banButton) {
            banButton.addEventListener('click', () => this.confirmAction('ban'));
        }
        
        if (unbanButton) {
            unbanButton.addEventListener('click', () => this.confirmAction('unban'));
        }

        // Admin actions
        const makeAdminButton = document.getElementById('make-admin-button');
        const removeAdminButton = document.getElementById('remove-admin-button');
        
        if (makeAdminButton) {
            makeAdminButton.addEventListener('click', () => this.confirmAction('make-admin'));
        }
        
        if (removeAdminButton) {
            removeAdminButton.addEventListener('click', () => this.confirmAction('remove-admin'));
        }
    }

    // Attach search and filter event listeners with debouncing for both activity and posts
    attachLogControls() {
        // Activity log toggle
        const activityButton = document.getElementById('view-activity-button');
        if (activityButton) {
            activityButton.addEventListener('click', () => this.toggleActivityLog());
        }

        // Posts log toggle
        const postsButton = document.getElementById('view-posts-button');
        if (postsButton) {
            postsButton.addEventListener('click', () => this.togglePostsLog());
        }

        // Activity search with debouncing
        const activitySearch = document.getElementById('activity-search');
        if (activitySearch) {
            let searchTimeout;
            activitySearch.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.filterActivity(e.target.value);
                }, 300); // Debounce by 300ms
            });
        }

        // Activity type filter
        const activityTypeFilter = document.getElementById('activity-type-filter');
        if (activityTypeFilter) {
            activityTypeFilter.addEventListener('change', (e) => this.filterActivityByType(e.target.value));
        }

        // Activity sort
        const activitySort = document.getElementById('activity-sort');
        if (activitySort) {
            activitySort.addEventListener('change', (e) => this.sortActivity(e.target.value));
        }

        // Posts search with debouncing
        const postsSearch = document.getElementById('posts-search');
        if (postsSearch) {
            let postsSearchTimeout;
            postsSearch.addEventListener('input', (e) => {
                clearTimeout(postsSearchTimeout);
                postsSearchTimeout = setTimeout(() => {
                    this.filterPosts(e.target.value);
                }, 300); // Debounce by 300ms
            });
        }

        // Posts status filter
        const postsStatusFilter = document.getElementById('posts-status-filter');
        if (postsStatusFilter) {
            postsStatusFilter.addEventListener('change', (e) => this.filterPostsByStatus(e.target.value));
        }

        // Posts sort
        const postsSort = document.getElementById('posts-sort');
        if (postsSort) {
            postsSort.addEventListener('change', (e) => this.sortPosts(e.target.value));
        }
    }

    // Posts filtering methods
    filterPosts(searchTerm) {
        if (!this.currentPostsData) return;
        
        const statusFilter = document.getElementById('posts-status-filter')?.value || '';
        const sortOrder = document.getElementById('posts-sort')?.value || 'desc';
        
        this.applyPostsFilters(searchTerm, statusFilter, sortOrder);
    }

    filterPostsByStatus(status) {
        if (!this.currentPostsData) return;
        
        const searchTerm = document.getElementById('posts-search')?.value || '';
        const sortOrder = document.getElementById('posts-sort')?.value || 'desc';
        
        this.applyPostsFilters(searchTerm, status, sortOrder);
    }

    sortPosts(order) {
        if (!this.currentPostsData) return;
        
        const searchTerm = document.getElementById('posts-search')?.value || '';
        const statusFilter = document.getElementById('posts-status-filter')?.value || '';
        
        this.applyPostsFilters(searchTerm, statusFilter, order);
    }

    applyPostsFilters(searchTerm = '', statusFilter = '', sortOrder = 'desc') {
        let filteredPosts = [...this.currentPostsData];
        
        // Apply search filter
        if (searchTerm) {
            const term = searchTerm.toLowerCase();
            filteredPosts = filteredPosts.filter(post =>
                (post.title || '').toLowerCase().includes(term) ||
                (post.content || '').toLowerCase().includes(term)
            );
        }
        
        // Apply status filter
        if (statusFilter) {
            filteredPosts = filteredPosts.filter(post => {
                const isArchived = parseInt(post.archived) === 1;
                return statusFilter === 'archived' ? isArchived : !isArchived;
            });
        }
        
        // Apply sorting
        filteredPosts.sort((a, b) => {
            const dateA = new Date(a.timePosted);
            const dateB = new Date(b.timePosted);
            return sortOrder === 'asc' ? dateA - dateB : dateB - dateA;
        });
        
        // Render filtered results
        this.renderFilteredPosts(filteredPosts);
    }

    renderFilteredPosts(posts) {
        const postsContent = document.getElementById('posts-content');
        if (!postsContent) return;
        
        if (posts.length === 0) {
            postsContent.innerHTML = `
                <div class="posts-empty">
                    <span class="material-symbols-outlined">search_off</span>
                    <h3>No posts found</h3>
                    <p>No posts match your current filters.</p>
                </div>
            `;
            return;
        }

        const postsHtml = posts.map(post => this.createPostCardHTML(post)).join('');
        postsContent.innerHTML = `
            <div class="posts-list">
                ${postsHtml}
            </div>
        `;
    }

    attachSearchListeners() {
        // Global search handled in main script
    }

    // ===============================================
    // USER DATA MANAGEMENT
    // ===============================================

    extractUserData(userRow) {
        return {
            id: userRow.dataset.userId,
            name: userRow.dataset.name,
            email: userRow.dataset.email,
            locked: userRow.dataset.locked === '1',
            banned: userRow.dataset.banned === '1',
            admin: userRow.dataset.admin === '1'
        };
    }

    // ===============================================
    // PANEL MANAGEMENT
    // ===============================================

    openUserPanel(userData) {
        this.currentUserId = userData.id;
        
        // Update panel content
        this.updatePanelContent(userData);
        
        // Show panel
        this.showPanel();
        
        // Set appropriate mode based on user status
        const mode = userData.banned ? 'view-banned' : 'view';
        this.setPanelMode(mode);
        
        console.log('Opened panel for user:', userData.name);
    }

    openCreateMode() {
        this.currentUserId = null;
        
        // Clear form
        this.clearPanelForm();
        
        // Show panel
        this.showPanel();
        
        // Set create mode
        this.setPanelMode('create');
        
        console.log('Opened create user mode');
    }

    closePanel() {
        const panel = document.getElementById('user-panel');
        const layout = document.querySelector('.user-management-layout');
        
        if (panel) {
            panel.classList.remove('open');
        }
        
        if (layout) {
            layout.classList.remove('panel-open');
        }
        
        // Reset state
        this.currentUserId = null;
        this.editState = false;
        this.hideActivityLog();
        this.hidePostsLog();
        
        console.log('Panel closed');
    }

    showPanel() {
        const panel = document.getElementById('user-panel');
        const layout = document.querySelector('.user-management-layout');
        
        if (panel) {
            panel.classList.add('open');
        }
        
        if (layout) {
            layout.classList.add('panel-open');
        }
    }

    setPanelMode(mode) {
        const editButton = document.getElementById('edit-button');
        const saveButton = document.getElementById('user-save-btn');
        const nameDisplay = document.getElementById('user-name-display');
        const nameInput = document.getElementById('user-name-input');
        const emailDisplay = document.getElementById('user-username-display');
        const emailInput = document.getElementById('user-username-input');
        const panelRibbon = document.getElementById('panel-ribbon');

        // Reset visibility
        [saveButton, nameDisplay, nameInput, emailDisplay, emailInput].forEach(el => {
            if (el) el.style.display = 'none';
        });

        // Remove previous mode classes
        if (panelRibbon) {
            panelRibbon.classList.remove('banned');
        }

        switch(mode) {
            case 'view':
                if (editButton) editButton.style.display = 'flex';
                if (nameDisplay) nameDisplay.style.display = 'block';
                if (emailDisplay) emailDisplay.style.display = 'block';
                break;
                
            case 'view-banned':
                if (nameDisplay) nameDisplay.style.display = 'block';
                if (emailDisplay) emailDisplay.style.display = 'block';
                if (panelRibbon) panelRibbon.classList.add('banned');
                break;
                
            case 'edit':
                if (saveButton) saveButton.style.display = 'flex';
                if (nameInput) nameInput.style.display = 'block';
                if (emailInput) emailInput.style.display = 'block';
                break;
                
            case 'create':
                if (saveButton) saveButton.style.display = 'flex';
                if (nameInput) {
                    nameInput.style.display = 'block';
                    nameInput.value = '';
                    nameInput.placeholder = 'Enter user name';
                }
                if (emailInput) {
                    emailInput.style.display = 'block';
                    emailInput.value = '';
                    emailInput.placeholder = 'Enter email address';
                }
                break;
        }

        this.editState = (mode === 'edit' || mode === 'create');
    }

    updatePanelContent(userData) {
        // Update displays
        const nameDisplay = document.getElementById('user-name-display');
        const emailDisplay = document.getElementById('user-username-display');
        const nameInput = document.getElementById('user-name-input');
        const emailInput = document.getElementById('user-username-input');

        if (nameDisplay) nameDisplay.textContent = userData.name;
        if (emailDisplay) emailDisplay.textContent = userData.email;
        if (nameInput) nameInput.value = userData.name;
        if (emailInput) emailInput.value = userData.email;

        // Update action buttons visibility
        this.updateActionButtons(userData);
        
        // Clear activity and posts logs
        this.hideActivityLog();
        this.hidePostsLog();
    }

    updateActionButtons(userData) {
        const lockButton = document.getElementById('lock-button');
        const unlockButton = document.getElementById('unlock-button');
        const banButton = document.getElementById('ban-button');
        const unbanButton = document.getElementById('unban-button');
        const makeAdminButton = document.getElementById('make-admin-button');
        const removeAdminButton = document.getElementById('remove-admin-button');

        // Lock/Unlock buttons
        if (lockButton && unlockButton) {
            lockButton.style.display = userData.locked ? 'none' : 'flex';
            unlockButton.style.display = userData.locked ? 'flex' : 'none';
        }

        // Ban/Unban buttons
        if (banButton && unbanButton) {
            banButton.style.display = userData.banned ? 'none' : 'flex';
            unbanButton.style.display = userData.banned ? 'flex' : 'none';
        }

        // Admin buttons
        if (makeAdminButton && removeAdminButton) {
            makeAdminButton.style.display = userData.admin ? 'none' : 'flex';
            removeAdminButton.style.display = userData.admin ? 'flex' : 'none';
        }
    }

    clearPanelForm() {
        const nameDisplay = document.getElementById('user-name-display');
        const emailDisplay = document.getElementById('user-username-display');
        const nameInput = document.getElementById('user-name-input');
        const emailInput = document.getElementById('user-username-input');

        if (nameDisplay) nameDisplay.textContent = 'New User';
        if (emailDisplay) emailDisplay.textContent = 'Enter user details';
        if (nameInput) nameInput.value = '';
        if (emailInput) emailInput.value = '';
    }

    // ===============================================
    // EDIT FUNCTIONALITY
    // ===============================================

    toggleEdit() {
        if (this.editState) {
            this.setPanelMode('view');
        } else {
            this.setPanelMode('edit');
        }
    }

    save() {
        if (this.isSaving) return;
        
        this.isSaving = true;
        const saveButton = document.getElementById('user-save-btn');
        
        if (saveButton) {
            saveButton.disabled = true;
            saveButton.innerHTML = '<span class="material-symbols-outlined">hourglass_empty</span> Saving...';
        }

        const nameInput = document.getElementById('user-name-input');
        const emailInput = document.getElementById('user-username-input');
        
        const userData = {
            id: this.currentUserId,
            name: nameInput ? nameInput.value.trim() : '',
            email: emailInput ? emailInput.value.trim() : ''
        };

        // Validate data
        if (!userData.name || !userData.email) {
            this.showError('Please fill in all required fields.');
            this.resetSaveButton();
            return;
        }

        // Simulate save operation
        setTimeout(() => {
            console.log('Saving user data:', userData);
            
            // Update displays
            const nameDisplay = document.getElementById('user-name-display');
            const emailDisplay = document.getElementById('user-username-display');
            
            if (nameDisplay) nameDisplay.textContent = userData.name;
            if (emailDisplay) emailDisplay.textContent = userData.email;
            
            // Switch back to view mode
            this.setPanelMode('view');
            this.resetSaveButton();
            
            // Show success message
            this.showSuccess('User information updated successfully.');
            
        }, 1000);
    }

    resetSaveButton() {
        this.isSaving = false;
        const saveButton = document.getElementById('user-save-btn');
        
        if (saveButton) {
            saveButton.disabled = false;
            saveButton.innerHTML = '<span class="material-symbols-outlined">save</span> Save Changes';
        }
    }

    // ===============================================
    // ACTIVITY LOG MANAGEMENT
    // ===============================================

    toggleActivityLog() {
        if (this.activityLogVisible) {
            this.hideActivityLog();
        } else {
            this.showActivityLog();
        }
    }

    showActivityLog() {
        const activityLog = document.getElementById('activity-log');
        const postsLog = document.getElementById('posts-log');
        const button = document.getElementById('view-activity-button');
        
        // Hide posts log
        if (postsLog) postsLog.style.display = 'none';
        this.postsLogVisible = false;
        
        // Show activity log
        if (activityLog) {
            activityLog.style.display = 'block';
            this.activityLogVisible = true;
        }
        
        // Update button state
        if (button) {
            button.classList.add('active');
        }
        
        // Load activity data
        this.loadActivityData();
        
        console.log('Activity log shown');
    }

    hideActivityLog() {
        const activityLog = document.getElementById('activity-log');
        const button = document.getElementById('view-activity-button');
        
        if (activityLog) {
            activityLog.style.display = 'none';
            this.activityLogVisible = false;
        }
        
        if (button) {
            button.classList.remove('active');
        }
        
        console.log('Activity log hidden');
    }

    async loadActivityData() {
        if (!this.currentUserId) return;
        
        const activityList = document.getElementById('activity-list');
        if (!activityList) return;
        
        // Show loading state
        activityList.innerHTML = '<div class="activity-empty"><span class="material-symbols-outlined">hourglass_empty</span><p>Loading activity...</p></div>';
        
        try {
            const formData = new FormData();
            formData.append('userID', this.currentUserId);
            formData.append('format', 'json');

            const response = await fetch('admin-fetch-activity-log.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const activities = await response.json();
            
            if (activities.error) {
                throw new Error(activities.error);
            }

            // Transform the data to match our expected format
            this.currentActivityData = this.transformActivityData(activities);
            this.filteredActivityData = [...this.currentActivityData];
            this.renderActivityLog();
            this.populateActivityFilters();
            
        } catch (error) {
            console.error('Error loading activity log:', error);
            activityList.innerHTML = '<div class="activity-empty"><span class="material-symbols-outlined">error</span><p>Error loading activity log</p></div>';
        }
    }

    transformActivityData(rawActivities) {
        if (!Array.isArray(rawActivities)) return [];
        
        return rawActivities.map(activity => {
            let details = {};
            try {
                details = typeof activity.details === 'string' ? JSON.parse(activity.details) : activity.details || {};
            } catch (e) {
                details = { raw: activity.details };
            }

            return {
                type: activity.activity_type || 'unknown',
                description: this.generateDescription(activity.activity_type, details),
                timestamp: activity.created_at,
                details: details,
                ip: details.ip || null
            };
        });
    }

    generateDescription(activityType, details) {
        const descriptions = {
            'login': 'User logged in',
            'logout': 'User logged out',
            'post_created': `Created post: "${details.post_title || 'Untitled'}"`,
            'post_updated': `Updated post: "${details.post_title || 'Untitled'}"`,
            'post_deleted': `Deleted post: "${details.post_title || 'Untitled'}"`,
            'comment_created': `Commented on "${details.post_title || 'a post'}"`,
            'comment_updated': `Updated comment on "${details.post_title || 'a post'}"`,
            'comment_deleted': `Deleted comment on "${details.post_title || 'a post'}"`,
            'profile_updated': 'Profile information updated',
            'password_changed': 'Password changed',
            'admin_action': details.action || 'Administrator action performed',
            'account_locked': 'Account was locked',
            'account_unlocked': 'Account was unlocked',
            'account_banned': 'Account was banned',
            'account_unbanned': 'Account was unbanned',
            'page_view': `Viewed page: "${details.page_title || 'a page'}"`,
            'cart_action': `Added item to cart'}"`
        };

        return descriptions[activityType] || `${activityType} activity`;
    }

    renderActivityLog() {
        const activityList = document.getElementById('activity-list');
        if (!activityList) return;
        
        if (this.filteredActivityData.length === 0) {
            activityList.innerHTML = '<div class="activity-empty"><span class="material-symbols-outlined">history</span><p>No activity found</p></div>';
            return;
        }
        
        const html = this.filteredActivityData.map(activity => this.createActivityItemHTML(activity)).join('');
        activityList.innerHTML = html;
    }

    createActivityItemHTML(activity) {
        const iconClass = this.getActivityIconClass(activity.type);
        const timeAgo = this.formatTimeAgo(activity.timestamp);
        
        return `
            <div class="activity-item">
                <div class="activity-icon ${activity.type}">
                    <span class="material-symbols-outlined">${iconClass}</span>
                </div>
                <div class="activity-details">
                    <p class="activity-description">${activity.description}</p>
                    <div class="activity-meta">
                        <span class="activity-timestamp">${timeAgo}</span>
                        <span class="activity-type-badge">${activity.type}</span>
                        ${activity.ip ? `<span class="activity-ip">${activity.ip}</span>` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    getActivityIconClass(type) {
        const icons = {
            'login': 'login',
            'logout': 'logout',
            'post_created': 'forum',
            'post_updated': 'edit',
            'post_deleted': 'delete',
            'comment_created': 'comment',
            'comment_updated': 'edit',
            'comment_deleted': 'delete',
            'profile_updated': 'person',
            'password_changed': 'key',
            'admin_action': 'admin_panel_settings',
            'account_locked': 'lock',
            'account_unlocked': 'lock_open',
            'account_banned': 'block',
            'account_unbanned': 'check_circle',
            'page_view': 'eye_tracking',
            'cart_action': 'add_shopping_cart'
        };
        return icons[type] || 'history';
    }

    formatTimeAgo(timestamp) {
        const date = new Date(timestamp);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMins / 60);
        const diffDays = Math.floor(diffHours / 24);
        
        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return `${diffMins}m ago`;
        if (diffHours < 24) return `${diffHours}h ago`;
        if (diffDays < 7) return `${diffDays}d ago`;
        
        return date.toLocaleDateString();
    }

    async populateActivityFilters() {
        if (!this.currentUserId) return;
        
        const typeFilter = document.getElementById('activity-type-filter');
        if (!typeFilter) return;
        
        try {
            const formData = new FormData();
            formData.append('userID', this.currentUserId);
            formData.append('action', 'get_activity_types');

            const response = await fetch('admin-fetch-activity-log.php', {
                method: 'POST',
                body: formData
            });

            if (response.ok) {
                const optionsHtml = await response.text();
                typeFilter.innerHTML = optionsHtml;
            } else {
                // Fallback to client-side generation
                const types = [...new Set(this.currentActivityData.map(a => a.type))];
                typeFilter.innerHTML = '<option value="">All Activity Types</option>' +
                    types.map(type => `<option value="${type}">${type.charAt(0).toUpperCase() + type.slice(1)}</option>`).join('');
            }
        } catch (error) {
            console.error('Error loading activity types:', error);
            // Fallback to client-side generation
            const types = [...new Set(this.currentActivityData.map(a => a.type))];
            typeFilter.innerHTML = '<option value="">All Activity Types</option>' +
                types.map(type => `<option value="${type}">${type.charAt(0).toUpperCase() + type.slice(1)}</option>`).join('');
        }
    }

    async filterActivity(searchTerm) {
        if (!this.currentUserId) return;
        
        const typeFilter = document.getElementById('activity-type-filter')?.value || '';
        const sortOrder = document.getElementById('activity-sort')?.value || 'desc';
        
        try {
            const formData = new FormData();
            formData.append('userID', this.currentUserId);
            formData.append('format', 'json');
            formData.append('search', searchTerm);
            formData.append('type_filter', typeFilter);
            formData.append('sort', sortOrder);

            const response = await fetch('admin-fetch-activity-log.php', {
                method: 'POST',
                body: formData
            });

            if (response.ok) {
                const activities = await response.json();
                if (activities.error) {
                    throw new Error(activities.error);
                }
                
                this.currentActivityData = this.transformActivityData(activities);
                this.filteredActivityData = [...this.currentActivityData];
                this.renderActivityLog();
            }
        } catch (error) {
            console.error('Error filtering activity:', error);
            // Fallback to client-side filtering
            const term = searchTerm.toLowerCase();
            this.filteredActivityData = this.currentActivityData.filter(activity =>
                activity.description.toLowerCase().includes(term) ||
                activity.type.toLowerCase().includes(term)
            );
            this.renderActivityLog();
        }
    }

    async filterActivityByType(type) {
        if (!this.currentUserId) return;
        
        const searchTerm = document.getElementById('activity-search')?.value || '';
        const sortOrder = document.getElementById('activity-sort')?.value || 'desc';
        
        try {
            const formData = new FormData();
            formData.append('userID', this.currentUserId);
            formData.append('format', 'json');
            formData.append('search', searchTerm);
            formData.append('type_filter', type);
            formData.append('sort', sortOrder);

            const response = await fetch('admin-fetch-activity-log.php', {
                method: 'POST',
                body: formData
            });

            if (response.ok) {
                const activities = await response.json();
                if (activities.error) {
                    throw new Error(activities.error);
                }
                
                this.currentActivityData = this.transformActivityData(activities);
                this.filteredActivityData = [...this.currentActivityData];
                this.renderActivityLog();
            }
        } catch (error) {
            console.error('Error filtering activity by type:', error);
            // Fallback to client-side filtering
            this.filteredActivityData = type ? 
                this.currentActivityData.filter(activity => activity.type === type) :
                [...this.currentActivityData];
            this.renderActivityLog();
        }
    }

    async sortActivity(order) {
        if (!this.currentUserId) return;
        
        const searchTerm = document.getElementById('activity-search')?.value || '';
        const typeFilter = document.getElementById('activity-type-filter')?.value || '';
        
        try {
            const formData = new FormData();
            formData.append('userID', this.currentUserId);
            formData.append('format', 'json');
            formData.append('search', searchTerm);
            formData.append('type_filter', typeFilter);
            formData.append('sort', order);

            const response = await fetch('admin-fetch-activity-log.php', {
                method: 'POST',
                body: formData
            });

            if (response.ok) {
                const activities = await response.json();
                if (activities.error) {
                    throw new Error(activities.error);
                }
                
                this.currentActivityData = this.transformActivityData(activities);
                this.filteredActivityData = [...this.currentActivityData];
                this.renderActivityLog();
            }
        } catch (error) {
            console.error('Error sorting activity:', error);
            // Fallback to client-side sorting
            this.filteredActivityData.sort((a, b) => {
                const dateA = new Date(a.timestamp);
                const dateB = new Date(b.timestamp);
                
                return order === 'asc' ? dateA - dateB : dateB - dateA;
            });
            this.renderActivityLog();
        }
    }

    // ===============================================
    // POSTS LOG MANAGEMENT
    // ===============================================

    togglePostsLog() {
        if (this.postsLogVisible) {
            this.hidePostsLog();
        } else {
            this.showPostsLog();
        }
    }

    showPostsLog() {
        const postsLog = document.getElementById('posts-log');
        const activityLog = document.getElementById('activity-log');
        const button = document.getElementById('view-posts-button');
        
        // Hide activity log
        if (activityLog) activityLog.style.display = 'none';
        this.activityLogVisible = false;
        
        // Show posts log
        if (postsLog) {
            postsLog.style.display = 'block';
            this.postsLogVisible = true;
        }
        
        // Update button state
        if (button) {
            button.classList.add('active');
        }
        
        // Load posts data
        this.loadPostsData();
        
        console.log('Posts log shown');
    }

    hidePostsLog() {
        const postsLog = document.getElementById('posts-log');
        const button = document.getElementById('view-posts-button');
        
        if (postsLog) {
            postsLog.style.display = 'none';
            this.postsLogVisible = false;
        }
        
        if (button) {
            button.classList.remove('active');
        }
        
        console.log('Posts log hidden');
    }

    async loadPostsData() {
        if (!this.currentUserId) return;
        
        const postsContent = document.getElementById('posts-content');
        if (!postsContent) return;
        
        // Show loading state
        postsContent.innerHTML = '<div class="posts-loading"><span class="material-symbols-outlined">hourglass_empty</span><p>Loading posts...</p></div>';
        
        try {
            const formData = new FormData();
            formData.append('userID', this.currentUserId);

            const response = await fetch('admin-fetch-user-posts.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }

            const posts = await response.json();
            
            if (posts.error) {
                throw new Error(posts.error);
            }

            this.currentPostsData = Array.isArray(posts) ? posts : [];
            this.renderPostsLog();
            
        } catch (error) {
            console.error('Error loading posts:', error);
            postsContent.innerHTML = '<div class="posts-empty"><span class="material-symbols-outlined">error</span><p>Error loading posts</p></div>';
        }
    }

    renderPostsLog() {
        const postsContent = document.getElementById('posts-content');
        if (!postsContent) return;
        
        if (!this.currentPostsData || this.currentPostsData.length === 0) {
            postsContent.innerHTML = `
                <div class="posts-empty">
                    <span class="material-symbols-outlined">forum</span>
                    <h3>No posts found</h3>
                    <p>This user hasn't created any posts yet.</p>
                </div>
            `;
            return;
        }

        const postsHtml = this.currentPostsData.map(post => this.createPostCardHTML(post)).join('');
        postsContent.innerHTML = `
            <div class="posts-list">
                ${postsHtml}
            </div>
        `;
    }

    createPostCardHTML(post) {
        const timeAgo = this.formatTimeAgo(post.timePosted);
        const isArchived = parseInt(post.archived) === 1;
        const statusBadge = isArchived ? 
            '<span class="post-status-badge archived"><span class="material-symbols-outlined">archive</span>Archived</span>' :
            '<span class="post-status-badge active"><span class="material-symbols-outlined">forum</span>Active</span>';
        
        // Truncate content for preview
        const content = post.content || '';
        const contentPreview = content.length > 150 ? content.substring(0, 150) + '...' : content;
        
        return `
            <div class="post-card ${isArchived ? 'archived' : ''}">
                <div class="post-header">
                    <div class="post-icon">
                        <span class="material-symbols-outlined">forum</span>
                    </div>
                    <div class="post-meta">
                        <h4 class="post-title">${this.escapeHtml(post.title || 'Untitled Post')}</h4>
                        <div class="post-details">
                            <span class="post-time">${timeAgo}</span>
                            <span class="post-id">ID: ${post.postID}</span>
                            ${statusBadge}
                        </div>
                    </div>
                    <div class="post-actions">
                        <button class="btn btn-ghost btn-sm" onclick="UserPanel.viewFullPost(${post.postID})" title="View full post">
                            <span class="material-symbols-outlined">open_in_new</span>
                        </button>
                    </div>
                </div>
                <div class="post-content">
                    <p>${this.escapeHtml(contentPreview)}</p>
                </div>
            </div>
        `;
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    viewFullPost(postId) {
        // Find the post data
        const post = this.currentPostsData.find(p => p.postID == postId);
        if (!post) return;
        
        // Create a modal or detailed view
        this.showPostModal(post);
    }

    showPostModal(post) {
        const modalHtml = `
            <div class="post-modal-overlay" onclick="this.remove()">
                <div class="post-modal-content" onclick="event.stopPropagation()">
                    <div class="post-modal-header">
                        <h3>${this.escapeHtml(post.title || 'Untitled Post')}</h3>
                        <button class="close-btn" onclick="this.closest('.post-modal-overlay').remove()">
                            <span class="material-symbols-outlined">close</span>
                        </button>
                    </div>
                    <div class="post-modal-meta">
                        <span class="post-meta-item">
                            <span class="material-symbols-outlined">schedule</span>
                            Posted: ${new Date(post.timePosted).toLocaleString()}
                        </span>
                        <span class="post-meta-item">
                            <span class="material-symbols-outlined">tag</span>
                            ID: ${post.postID}
                        </span>
                        <span class="post-meta-item">
                            <span class="material-symbols-outlined">${parseInt(post.archived) === 1 ? 'archive' : 'forum'}</span>
                            Status: ${parseInt(post.archived) === 1 ? 'Archived' : 'Active'}
                        </span>
                    </div>
                    <div class="post-modal-body">
                        <div class="post-content-full">
                            ${this.escapeHtml(post.content || 'No content available.').replace(/\n/g, '<br>')}
                        </div>
                    </div>
                    <div class="post-modal-actions">
                        <button class="btn btn-secondary" onclick="this.closest('.post-modal-overlay').remove()">Close</button>
                    </div>
                </div>
            </div>
        `;
        
        document.body.insertAdjacentHTML('beforeend', modalHtml);
    }

    // ===============================================
    // ACTION MANAGEMENT
    // ===============================================

    confirmAction(action) {
        const actionData = this.getActionData(action);
        this.showConfirmationModal(actionData.title, actionData.message, () => this.executeAction(action));
    }

    getActionData(action) {
        const actions = {
            'lock': {
                title: 'Lock User Account',
                message: 'Are you sure you want to lock this user account? The user will not be able to log in.'
            },
            'unlock': {
                title: 'Unlock User Account',
                message: 'Are you sure you want to unlock this user account? The user will be able to log in again.'
            },
            'ban': {
                title: 'Ban User',
                message: 'Are you sure you want to ban this user? This will permanently restrict their access.'
            },
            'unban': {
                title: 'Unban User',
                message: 'Are you sure you want to unban this user? They will regain access to the platform.'
            },
            'make-admin': {
                title: 'Grant Admin Rights',
                message: 'Are you sure you want to grant administrator privileges to this user?'
            },
            'remove-admin': {
                title: 'Remove Admin Rights',
                message: 'Are you sure you want to remove administrator privileges from this user?'
            }
        };
        
        return actions[action] || { title: 'Confirm Action', message: 'Are you sure?' };
    }

    executeAction(action) {
        console.log('Executing action:', action, 'for user:', this.currentUserId);
        
        // Prepare the data to send to the PHP script
        const formData = new FormData();
        formData.append('action', action);
        formData.append('id', this.currentUserId);
        
        // Make the API call to admin-manage-user.php
        fetch('admin-manage-user.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                this.showSuccess(`Action "${action}" completed successfully.`);
                // Refresh user data after successful action
                this.refreshUserData();
            } else {
                this.showError(data.message || `Failed to execute action "${action}"`);
            }
        })
        .catch(error => {
            console.error('Error executing action:', error);
            this.showError(`Failed to execute action "${action}". Please try again.`);
        });
    }

    refreshUserData() {
        window.location.reload();
    }

    // ===============================================
    // MODAL MANAGEMENT
    // ===============================================

    showConfirmationModal(title, message, onConfirm) {
        const modal = document.getElementById('confirmation-modal');
        const modalTitle = document.getElementById('modal-title');
        const modalMessage = document.getElementById('modal-message');
        const confirmButton = document.getElementById('modal-confirm');
        const cancelButton = document.getElementById('modal-cancel');
        
        if (!modal) return;
        
        if (modalTitle) modalTitle.textContent = title;
        if (modalMessage) modalMessage.textContent = message;
        
        // Show modal
        modal.classList.add('show');
        
        // Handle confirm
        const handleConfirm = () => {
            modal.classList.remove('show');
            onConfirm();
            cleanup();
        };
        
        // Handle cancel
        const handleCancel = () => {
            modal.classList.remove('show');
            cleanup();
        };
        
        // Cleanup listeners
        const cleanup = () => {
            if (confirmButton) confirmButton.removeEventListener('click', handleConfirm);
            if (cancelButton) cancelButton.removeEventListener('click', handleCancel);
        };
        
        // Attach listeners
        if (confirmButton) confirmButton.addEventListener('click', handleConfirm);
        if (cancelButton) cancelButton.addEventListener('click', handleCancel);
    }

    // ===============================================
    // UTILITY METHODS
    // ===============================================

    showSuccess(message) {
        console.log('Success:', message);
        // In a real implementation, this would show a toast notification
    }

    showError(message) {
        console.log('Error:', message);
        // In a real implementation, this would show an error notification
    }

    initializeFilters() {
        // Additional filter initialization if needed
    }

    initializeSearch() {
        // Additional search initialization if needed
    }

    initializeKeyboardNavigation() {
        // Add keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.currentUserId) {
                this.closePanel();
            }
        });
    }

    // Static methods for global access
    static close() {
        if (window.UserPanel) {
            window.UserPanel.closePanel();
        }
    }

    static save() {
        if (window.UserPanel) {
            window.UserPanel.save();
        }
    }

    static viewFullPost(postId) {
        if (window.UserPanel) {
            window.UserPanel.viewFullPost(postId);
        }
    }
}