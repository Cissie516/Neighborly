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
        'account_unbanned': 'Account was unbanned'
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
        'account_unbanned': 'check_circle'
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