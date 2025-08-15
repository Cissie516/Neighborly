<?php
/**
 * User Activity Tracker Class
 * Handles all user tracking across the application
 */
class UserTracker {
    private $conn;
    private $userId;
    private $sessionId;
    private $ipAddress;
    private $userAgent;
    
    public function __construct($dbConnection) {
        $this->conn = $dbConnection;
        $this->userId = $_SESSION['user_id'] ?? null;
        $this->sessionId = session_id();
        $this->ipAddress = $this->getRealIpAddr();
        $this->userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Initialize session tracking
        $this->initializeSession();
    }
    
    /**
     * Get real IP address (handles proxies)
     */
    private function getRealIpAddr() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
    
    /**
     * Initialize or update session tracking
     */
    private function initializeSession() {
        if ($this->userId) {
            $stmt = $this->conn->prepare("
                INSERT INTO user_sessions (session_id, user_id, ip_address, user_agent) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                    last_activity = CURRENT_TIMESTAMP,
                    is_active = TRUE
            ");
            $stmt->execute([$this->sessionId, $this->userId, $this->ipAddress, $this->userAgent]);
        }
    }
    
    /**
     * Track page views
     */
    public function trackPageView($pageUrl, $pageTitle = null, $referrer = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO user_page_views (user_id, page_url, page_title, referrer_url, session_id, ip_address) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $this->userId, 
            $pageUrl, 
            $pageTitle, 
            $referrer, 
            $this->sessionId, 
            $this->ipAddress
        ]);
        
        // Also log in general activity
        $this->logActivity('page_view', $pageUrl, ['page_title' => $pageTitle]);
    }
    
    /**
     * Track cart activities
     */
    public function trackCartActivity($actionType, $itemId = null, $quantity = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO user_cart_activity (user_id, action_type, item_id, quantity, session_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $this->userId, 
            $actionType, 
            $itemId, 
            $quantity,  
            $this->sessionId
        ]);
        
        // Log in general activity
        $details = [
            'item_id' => $itemId,
            'quantity' => $quantity
        ];
        $this->logActivity('cart_action', null, $details);
    }
    
    /**
     * Track post activities
     */
    public function trackPostActivity($actionType, $postId = null, $commentContent = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO user_post_activity (user_id, post_id, action_type, comment_content, session_id) 
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $this->userId, 
            $postId, 
            $actionType, 
            $commentContent, 
            $this->sessionId
        ]);
        
        // Log in general activity
        $details = [
            'post_id' => $postId,
            'action_type' => $actionType
        ];
        if ($commentContent) {
            $details['comment_preview'] = substr($commentContent, 0, 100);
        }
        $this->logActivity('post_action', null, $details);
    }
    
    /**
     * Track discussion activities
     */
    public function trackDiscussionActivity($actionType, $threadId = null, $replyContent = null, $parentReplyId = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO user_discussion_activity (user_id, thread_id, action_type, reply_content, parent_reply_id, session_id) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $this->userId, 
            $threadId, 
            $actionType, 
            $replyContent, 
            $parentReplyId, 
            $this->sessionId
        ]);
        
        // Log in general activity
        $details = [
            'thread_id' => $threadId,
            'action_type' => $actionType
        ];
        if ($replyContent) {
            $details['reply_preview'] = substr($replyContent, 0, 100);
        }
        $this->logActivity('discussion_action', null, $details);
    }
    
    /**
     * General activity logger
     */
    private function logActivity($activityType, $pageUrl = null, $details = []) {
        $stmt = $this->conn->prepare("
            INSERT INTO user_activity_log (user_id, activity_type, page_url, details, ip_address, user_agent, session_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $this->userId,
            $activityType,
            $pageUrl,
            json_encode($details),
            $this->ipAddress,
            $this->userAgent,
            $this->sessionId
        ]);
    }
    
    /**
     * Track user login
     */
    public function trackLogin() {
        $this->logActivity('login');
    }
    
    /**
     * Track user logout
     */
    public function trackLogout() {
        // Update session as inactive
        $stmt = $this->conn->prepare("
            UPDATE user_sessions 
            SET logout_time = CURRENT_TIMESTAMP, is_active = FALSE 
            WHERE session_id = ?
        ");
        $stmt->execute([$this->sessionId]);
        
        $this->logActivity('logout');
    }
    
    /**
     * Get user activity summary
     */
    public function getUserActivitySummary($userId, $days = 30) {
        $stmt = $this->conn->prepare("
            SELECT 
                activity_type,
                COUNT(*) as count,
                DATE(created_at) as activity_date
            FROM user_activity_log 
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY activity_type, DATE(created_at)
            ORDER BY activity_date DESC
        ");
        $stmt->execute([$userId, $days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get popular pages
     */
    public function getPopularPages($days = 7) {
        $stmt = $this->conn->prepare("
            SELECT 
                page_url,
                page_title,
                COUNT(*) as view_count,
                COUNT(DISTINCT user_id) as unique_users,
                AVG(time_spent) as avg_time_spent
            FROM user_page_views 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY page_url, page_title
            ORDER BY view_count DESC
            LIMIT 20
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/**
 * Tracking Helper Functions
 */

// Initialize tracker (put this in your common header/config file)
function initTracker($conn) {
    if (!isset($GLOBALS['userTracker'])) {
        $GLOBALS['userTracker'] = new UserTracker($conn);
    }
    return $GLOBALS['userTracker'];
}

// Easy tracking functions
function trackPage($pageUrl, $pageTitle = null) {
    global $userTracker;
    if ($userTracker) {
        $referrer = $_SERVER['HTTP_REFERER'] ?? null;
        $userTracker->trackPageView($pageUrl, $pageTitle, $referrer);
    }
}

function trackCart($action, $itemId = null, $quantity = null) {
    global $userTracker;
    if ($userTracker) {
        $userTracker->trackCartActivity($action, $itemId, $quantity);
    }
}

function trackPost($action, $postId = null, $comment = null) {
    global $userTracker;
    if ($userTracker) {
        $userTracker->trackPostActivity($action, $postId, $comment);
    }
}

function trackDiscussion($action, $threadId = null, $reply = null, $parentId = null) {
    global $userTracker;
    if ($userTracker) {
        $userTracker->trackDiscussionActivity($action, $threadId, $reply, $parentId);
    }
}
?>