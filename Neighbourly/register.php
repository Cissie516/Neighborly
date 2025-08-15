<?php
session_start();
 
require "db-connection.php";

if (!isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
}

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $conn = new PDO($dsn, $user, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if (isset($_POST['action'])) {
            if ($_POST['action'] == 'register') {
                
                $displayName = $_POST['name'] ?? '';
                $email = $_POST['email'] ?? '';
                $password_input = $_POST['password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';
                $captcha = $_POST['captcha'] ?? '';
                
                
                if (strtoupper($captcha) !== $_SESSION['captcha']) {
                    $error_message = "Incorrect verification code. Please try again.";
                } elseif ($password_input !== $confirm_password) {
                    $error_message = "Passwords do not match.";
                } elseif (strlen($password_input) < 6) {
                    $error_message = "Password must be at least 6 characters long.";
                } elseif (!isset($_POST['agree_terms'])) {
                    $error_message = "You must agree to the Privacy Policy.";
                } else {
                    $check_stmt = $conn->prepare("SELECT COUNT(*) FROM user WHERE email = ?");
                    $check_stmt->execute([$email]);
                    $count = $check_stmt->fetchColumn();
                    
                    if ($count > 0) {
                        $error_message = "Email already exists.";
                    } else {
                        $plain_password = $password_input;
                        
                        $insert_stmt = $conn->prepare("INSERT INTO user (display_name, email, password) VALUES (?, ?, ?)");
                        
                        if ($insert_stmt->execute([$displayName, $email, $plain_password])) {
                            $success_message = "Registration successful! You can now log in.";
                            $_SESSION['captcha'] = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
                        } else {
                            $error_message = "Registration failed. Please try again.";
                        }
                    }
                }
            } 
        }
    } catch (PDOException $e) {
        $error_message = "Database connection failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Community Connect</title>
    <link rel="stylesheet" href="resources/css/style2.css"/>
    <link rel="stylesheet" href="resources/css/theme2.css"/>
    <link rel="stylesheet" href="resources/css/register-style.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <script src="javascript/register_logic.js" defer></script>
    <script src="javascript/theme_logic.js" defer></script>
</head>
<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php require 'navbar.php'; ?>
    
    <main id="main-content" class="layout-container">
        <div class="layout-section">
            <div class="register-wrapper">
                <!-- Welcome Section -->
                <div class="register-welcome">
                    <div class="welcome-content animate-fadeInLeft">
                        <div class="welcome-header">
                            <h1 class="text-hero">Hello Friend!</h1>
                            <p class="text-subtitle">Join thousands of community members connecting locally and building meaningful friendships.</p>
                        </div>
                        
                        <div class="welcome-features">
                            <div class="feature-item">
                                <div class="icon-circle">
                                    <span class="material-symbols-outlined">person_add</span>
                                </div>
                                <div class="feature-content">
                                    <h3 class="text-body">Quick & Easy Setup</h3>
                                    <p class="text-small">Create your account in under 2 minutes and start connecting immediately.</p>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <div class="icon-circle">
                                    <span class="material-symbols-outlined">location_on</span>
                                </div>
                                <div class="feature-content">
                                    <h3 class="text-body">Find Your Community</h3>
                                    <p class="text-small">Connect with neighbors in your local area and discover shared interests.</p>
                                </div>
                            </div>
                            
                            <div class="feature-item">
                                <div class="icon-circle">
                                    <span class="material-symbols-outlined">celebration</span>
                                </div>
                                <div class="feature-content">
                                    <h3 class="text-body">Join Real Meetups</h3>
                                    <p class="text-small">Participate in local gatherings and turn online connections into real friendships.</p>
                                </div>
                            </div>
                        </div>

                        <div class="trust-indicators">
                            <div class="trust-item">
                                <span class="material-symbols-outlined">security</span>
                                <span>Your privacy is protected</span>
                            </div>
                            <div class="trust-item">
                                <span class="material-symbols-outlined">verified</span>
                                <span>Verified community members</span>
                            </div>
                            <div class="trust-item">
                                <span class="material-symbols-outlined">favorite</span>
                                <span>Real connections, real friendships</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Registration Form Section -->
                <div class="register-form-section animate-fadeInRight">
                    <div class="card register-card">
                        <div class="card-header text-center">
                            <h2 class="text-section">Create Your Account</h2>
                            <p class="text-body">Join your local community today and start making connections that matter.</p>
                        </div>

                        <!-- Success Message -->
                        <?php if ($success_message): ?>
                            <div class="alert alert-success" role="alert" aria-live="polite">
                                <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
                                <div class="alert-content">
                                    <strong>Welcome to Community Connect!</strong>
                                    <p><?php echo htmlspecialchars($success_message); ?></p>
                                </div>
                                <div class="success-actions">
                                    <a href="login.php" class="btn btn-primary success-btn">
                                        <span class="material-symbols-outlined" aria-hidden="true">login</span>
                                        Sign In Now
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Error Alert -->
                        <?php if ($error_message): ?>
                            <div class="alert alert-error" role="alert" aria-live="polite">
                                <span class="material-symbols-outlined" aria-hidden="true">error</span>
                                <div class="alert-content">
                                    <strong>Registration Failed</strong>
                                    <p><?php echo htmlspecialchars($error_message); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!$success_message): ?>
                        <form method="POST" action="" novalidate>
                            <input type="hidden" name="action" value="register">
                            
                            <div class="form-group">
                                <label for="name" class="form-label">
                                    Full Name <span class="required" aria-label="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-icon">
                                        <span class="material-symbols-outlined" aria-hidden="true">person</span>
                                    </span>
                                    <input type="text" 
                                           id="name" 
                                           name="name" 
                                           class="form-control" 
                                           required
                                           autocomplete="name"
                                           placeholder="Enter your full name"
                                           aria-describedby="name-help"
                                           value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                                </div>
                                <div id="name-help" class="form-help">
                                    This will be your display name in the community.
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">
                                    Email Address <span class="required" aria-label="required">*</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-icon">
                                        <span class="material-symbols-outlined" aria-hidden="true">mail</span>
                                    </span>
                                    <input type="email" 
                                           id="email" 
                                           name="email" 
                                           class="form-control" 
                                           required
                                           autocomplete="email"
                                           placeholder="Enter your email address"
                                           aria-describedby="email-help"
                                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>
                                <div id="email-help" class="form-help">
                                    We'll use this to send you community updates and meetup notifications.
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="password" class="form-label">
                                        Password <span class="required" aria-label="required">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-icon">
                                            <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                                        </span>
                                        <input type="password" 
                                               id="password" 
                                               name="password" 
                                               class="form-control" 
                                               required
                                               autocomplete="new-password"
                                               placeholder="Create a password"
                                               aria-describedby="password-help">
                                        <button type="button" 
                                                class="password-toggle" 
                                                aria-label="Toggle password visibility"
                                                tabindex="-1">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </button>
                                    </div>
                                    <div id="password-help" class="form-help">
                                        Must be at least 6 characters long.
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">
                                        Confirm Password <span class="required" aria-label="required">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-icon">
                                            <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                                        </span>
                                        <input type="password" 
                                               id="confirm_password" 
                                               name="confirm_password" 
                                               class="form-control" 
                                               required
                                               autocomplete="new-password"
                                               placeholder="Confirm your password"
                                               aria-describedby="confirm-password-help">
                                        <button type="button" 
                                                class="password-toggle" 
                                                aria-label="Toggle password visibility"
                                                tabindex="-1">
                                            <span class="material-symbols-outlined">visibility</span>
                                        </button>
                                    </div>
                                    <div id="confirm-password-help" class="form-help">
                                        Enter the same password again to confirm.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="captcha-section">
                                <label class="form-label">
                                    Verification <span class="required" aria-label="required">*</span>
                                </label>
                                <div class="captcha-container">
                                    <div class="captcha-display">
                                        <div class="captcha-image" aria-label="Captcha code: <?php echo $_SESSION['captcha']; ?>">
                                            <span class="captcha-text"><?php echo $_SESSION['captcha']; ?></span>
                                        </div>
                                        <button type="button" 
                                                class="captcha-refresh btn btn-ghost btn-sm" 
                                                aria-label="Generate new captcha">
                                            <span class="material-symbols-outlined">refresh</span>
                                        </button>
                                    </div>
                                    <div class="form-group">
                                        <div class="input-group">
                                            <span class="input-icon">
                                                <span class="material-symbols-outlined" aria-hidden="true">shield</span>
                                            </span>
                                            <input type="text" 
                                                   id="captcha" 
                                                   name="captcha" 
                                                   class="form-control" 
                                                   required
                                                   placeholder="Enter the code above"
                                                   aria-describedby="captcha-help"
                                                   autocomplete="off"
                                                   maxlength="6">
                                        </div>
                                        <div id="captcha-help" class="form-help">
                                            Type the 6-character code shown above to verify you're human.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="terms-section">
                                <div class="checkbox-group">
                                    <input type="checkbox" 
                                           id="agree_terms" 
                                           name="agree_terms" 
                                           class="checkbox" 
                                           required
                                           aria-describedby="terms-help">
                                    <label for="agree_terms" class="checkbox-label">
                                        I agree to the
                                        <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer">Privacy Policy</a>
                                    </label>
                                </div>
                                <div id="terms-help" class="form-help">
                                    Please review and accept our terms to continue.
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary btn-lg submit-btn">
                                    <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
                                    Create My Account
                                </button>
                            </div>
                        </form>
                        <?php endif; ?>

                        <div class="card-footer">
                            <div class="login-prompt login-section">
                                <p class="text-body">
                                    Already have an account? 
                                    <a href="login.php" class="login-link action-link">
                                        Sign in here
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
            <p>Creating your account...</p>
        </div>
    </div>
</body>
</html>