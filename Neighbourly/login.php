<?php
session_start();
require_once 'admin-track-activity.php';

if (isset($_SESSION['user_id'])) {
    header("Location: homepage.php");
    exit();
}

require "db-connection.php";

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $conn = new PDO($dsn, $user, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $login_email = $_POST['login_email'] ?? '';
        $login_password = $_POST['login_password'] ?? '';
        
        $check_lock_stmt = $conn->prepare("SELECT user_id, display_name, password, failed_attempt, account_locked_until FROM user WHERE email = ?");
        $check_lock_stmt->execute([$login_email]);
        $user_data = $check_lock_stmt->fetch(PDO::FETCH_ASSOC);
        
        $is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest';
        
        if ($user_data) {
            if ($user_data['account_locked_until'] && strtotime($user_data['account_locked_until']) > time()) {
                $error_message = "Account is locked. Please try again after " . date('Y-m-d H:i:s', strtotime($user_data['account_locked_until']));
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error_message]);
                    exit();
                }
            } else if ($login_password === $user_data['password']) {
                $reset_stmt = $conn->prepare("UPDATE user SET failed_attempt = 0, last_failed_attempt = NULL, account_locked_until = NULL WHERE user_id = ?");
                $reset_stmt->execute([$user_data['user_id']]);
                
                $_SESSION['user_id'] = $user_data['user_id'];
                $_SESSION['user_name'] = $user_data['display_name'];
                
                $userTracker = initTracker($conn);
                $userTracker->trackLogin();

                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => true]);
                    exit();
                } else {
                    header("Location: homepage.php");
                    exit();
                }
            } else {
                $failed_attempt = $user_data['failed_attempt'] + 1;
                $lock_until = null;
                
                if ($failed_attempt >= 3) {
                    $lock_until = date('Y-m-d H:i:s', strtotime('+1 hour'));
                    $error_message = "Account has been locked for 1 hour due to three consecutive failed login attempts.";
                } else {
                    $remaining_attempts = 3 - $failed_attempt;
                    $error_message = "Invalid password. " . $remaining_attempts . " attempts remaining before account is locked.";
                }
                
                $update_stmt = $conn->prepare("UPDATE user SET failed_attempt = ?, last_failed_attempt = NOW(), account_locked_until = ? WHERE user_id = ?");
                $update_stmt->execute([$failed_attempt, $lock_until, $user_data['user_id']]);
                
                if ($is_ajax) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $error_message]);
                    exit();
                }
            }
        } else {
            $error_message = "Invalid email or password.";
            if ($is_ajax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error_message]);
                exit();
            }
        }
    } catch(PDOException $e) {
        $error_message = "Database connection failed: " . $e->getMessage();
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Community Connect</title>
    <link rel="stylesheet" href="resources/css/style2.css"/>
    <link rel="stylesheet" href="resources/css/theme2.css"/>
    <link rel="stylesheet" href="resources/css/login-style.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <script src="javascript/login_logic.js" defer></script>
    <script src="javascript/theme_logic.js" defer></script>
</head>
<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php require 'navbar.php'; ?>
    
    <main id="main-content" class="layout-container">
        <div class="layout-section">
            <div class="login-wrapper">
                <!-- Welcome Section -->
                <div class="login-welcome">
                    <div class="welcome-content animate-fadeInLeft">
                        <div class="welcome-header">
                            <h1 class="text-hero">Welcome Back!</h1>
                            <p class="text-subtitle">Sign in to reconnect with your local community and discover new meetup opportunities.</p>
                        </div>
                        
                        <div class="welcome-features">
                            <div class="feature-item">
                                <div class="icon-circle">
                                    <span class="material-symbols-outlined">groups</span>
                                </div>
                                <div class="feature-content">
                                    <h3 class="text-body">Join Local Discussions</h3>
                                    <p class="text-small">Connect with neighbors in your area and participate in community conversations.</p>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <div class="icon-circle">
                                    <span class="material-symbols-outlined">event</span>
                                </div>
                                <div class="feature-content">
                                    <h3 class="text-body">Discover Meetups</h3>
                                    <p class="text-small">Find and create local gatherings based on your interests and hobbies.</p>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <div class="icon-circle">
                                    <span class="material-symbols-outlined">handshake</span>
                                </div>
                                <div class="feature-content">
                                    <h3 class="text-body">Build Friendships</h3>
                                    <p class="text-small">Turn online connections into meaningful real-world relationships.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Login Form Section -->
                <div class="login-form-section animate-fadeInRight">
                    <div class="card login-card">
                        <div class="card-header text-center">
                            <h2 class="text-section">Sign In to Your Account</h2>
                            <p class="text-body">Enter your credentials to access your community dashboard.</p>
                        </div>

                        <!-- Error Alert -->
                        <?php if ($error_message): ?>
                            <div class="alert alert-error" role="alert" aria-live="polite">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <div class="alert-content">
                                    <strong>Login Failed</strong>
                                    <p><?php echo htmlspecialchars($error_message); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" novalidate>
                            <div class="form-group">
                                <label for="login_email" class="form-label">
                                    Email Address <span class="required" aria-label="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-icon">
                                        <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                                    </span>
                                    <input type="email" 
                                           id="login_email" 
                                           name="login_email" 
                                           class="form-control" 
                                           required 
                                           autofocus
                                           autocomplete="email"
                                           placeholder="Enter your email address"
                                           aria-describedby="email-help">
                                </div>
                                <div id="email-help" class="form-help">
                                    The email address you used when creating your account.
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="login_password" class="form-label">
                                    Password <span class="required" aria-label="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-icon">
                                        <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                                    </span>
                                    <input type="password" 
                                           id="login_password" 
                                           name="login_password" 
                                           class="form-control" 
                                           required
                                           autocomplete="current-password"
                                           placeholder="Enter your password"
                                           aria-describedby="password-help">
                                    <button type="button" 
                                            class="password-toggle" 
                                            aria-label="Toggle password visibility"
                                            tabindex="-1">
                                        <span class="material-symbols-outlined">visibility</span>
                                    </button>
                                </div>
                                <div id="password-help" class="form-help">
                                    Your account password. Click the eye icon to show/hide.
                                </div>
                            </div>

                            <div class="form-options">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="remember" name="remember" class="checkbox">
                                    <label for="remember" class="checkbox-label">Remember me on this device</label>
                                </div>
                                
                                <a href="#" class="forgot-link" tabindex="0">
                                    Forgot your password?
                                </a>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <span class="material-symbols-outlined" aria-hidden="true">login</span>
                                    Sign In to Community
                                </button>
                            </div>
                        </form>

                        <div class="card-footer">
                            <div class="signup-prompt">
                                <p class="text-body">
                                    New to Community Connect? 
                                    <a href="register.php" class="signup-link">
                                        Create your free account
                                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Loading overlay -->
    <div id="loading-overlay" class="loading-overlay" aria-hidden="true">
        <div class="loading-spinner">
            <span class="material-symbols-outlined">hourglass_empty</span>
            <p>Signing you in...</p>
        </div>
    </div>

</body>
</html>