<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'error.log');

$error_message = '';
$success_message = '';

require "db-connection.php";

try {
    $conn = new PDO($dsn, $user, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

function checkFailedAttempts($userId) {
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT failed_attempts, account_locked_until FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['account_locked_until'] && strtotime($result['account_locked_until']) > time()) {
            return ['locked' => true, 'until' => $result['account_locked_until']];
        }
        return ['locked' => false, 'attempts' => $result['failed_attempts']];
    } catch(PDOException $e) {
        error_log("Error checking failed attempts: " . $e->getMessage());
        return ['locked' => false, 'attempts' => 0];
    }
}

function incrementFailedAttempts($userId) {
    global $conn;
    try {
        $stmt = $conn->prepare("
            UPDATE users 
            SET failed_attempts = failed_attempts + 1,
                last_failed_attempt = NOW(),
                account_locked_until = CASE 
                    WHEN failed_attempts + 1 >= 3 THEN DATE_ADD(NOW(), INTERVAL 1 HOUR)
                    ELSE account_locked_until
                END
            WHERE id = ?
        ");
        return $stmt->execute([$userId]);
    } catch(PDOException $e) {
        error_log("Error incrementing failed attempts: " . $e->getMessage());
        return false;
    }
}

function resetFailedAttempts($userId) {
    global $conn;
    try {
        $stmt = $conn->prepare("
            UPDATE users 
            SET failed_attempts = 0,
                last_failed_attempt = NULL,
                account_locked_until = NULL
            WHERE id = ?
        ");
        return $stmt->execute([$userId]);
    } catch(PDOException $e) {
        error_log("Error resetting failed attempts: " . $e->getMessage());
        return false;
    }
}

function verifyPassword($userId, $password) {
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT password FROM user WHERE user_id = ?");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result && $password === $result['password']) {
            resetFailedAttempts($userId);
            return true;
        }
        incrementFailedAttempts($userId);
        return false;
    } catch(PDOException $e) {
        error_log("Error verifying password: " . $e->getMessage());
        return false;
    }
}

function updateUserSettings($userId, $settings) {
    global $conn;
    try {
        if (!$userId) {
            error_log("Invalid user ID in updateUserSettings");
            return false;
        }

        $checkStmt = $conn->prepare("SELECT user_id FROM user WHERE user_id = ?");
        $checkStmt->execute([$userId]);
        if (!$checkStmt->fetch()) {
            error_log("User not found in updateUserSettings: " . $userId);
            return false;
        }

        // Get current settings to preserve profile_photo if not being updated
        $currentSettings = getUserSettings($userId);
        
        // If no new photo is being uploaded, keep the existing photo
        if (!isset($settings['profile_photo']) || empty($settings['profile_photo'])) {
            $settings['profile_photo'] = $currentSettings['profile_photo'] ?? '';
        }

        $stmt = $conn->prepare("UPDATE user SET 
            display_name = ?, 
            email = ?, 
            birth_date = ?, 
            location = ?, 
            interests = ?, 
            theme = ?, 
            profile_photo = ?
            WHERE user_id = ?");
            
        $result = $stmt->execute([
            $settings['display_name'],
            $settings['email'],
            $settings['birth_date'],
            $settings['location'],
            $settings['interests'],
            $settings['theme'],
            $settings['profile_photo'],
            $userId
        ]);

        if ($result) {
            error_log("Successfully updated settings for user ID: " . $userId);
            return true;
        } else {
            error_log("Failed to update settings for user ID: " . $userId);
            return false;
        }
    } catch(PDOException $e) {
        error_log("Error updating user settings: " . $e->getMessage());
        return false;
    }
}

function handleFileUpload($file) {
    global $conn;
    try {
        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, and PNG are allowed.'];
            }
            
            if ($file['size'] > $maxSize) {
                return ['success' => false, 'message' => 'File size exceeds 5MB limit.'];
            }
            
            $imageData = file_get_contents($file['tmp_name']);
            $mimeType = $file['type'];
            
            $stmt = $conn->prepare("INSERT INTO user_profile_photo (data, mime, user_id) VALUES (?, ?, ?)");
            $stmt->execute([$imageData, $mimeType, $_SESSION['user_id']]);
            $photoId = $conn->lastInsertId();
            
            return [
                'success' => true, 
                'path' => 'photo_' . $photoId,
                'mime' => $mimeType
            ];
        }
        return ['success' => false, 'message' => 'File upload error: ' . $file['error']];
    } catch(Exception $e) {
        error_log("File upload error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to upload file: ' . $e->getMessage()];
    }
}

function getUserSettings($userId) {
    global $conn;
    try {
        if (!$userId) {
            error_log("Invalid user ID in getUserSettings");
            return null;
        }

        $stmt = $conn->prepare("
            SELECT 
                display_name,
                email,
                birth_date,
                location,
                interests,
                theme,               
                profile_photo
            FROM user 
            WHERE user_id = ?
        ");
        
        $stmt->execute([$userId]);
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($settings) {
            error_log("Raw settings from database: " . print_r($settings, true));

            $settings['display_name'] = $settings['display_name'] ?? '';
            $settings['email'] = $settings['email'] ?? '';
            $settings['birth_date'] = $settings['birth_date'] ?? '';
            $settings['location'] = $settings['location'] ?? '';
            $settings['interests'] = $settings['interests'] ?? '';
            $settings['theme'] = $settings['theme'] ?? 'light';
            $settings['profile_photo'] = $settings['profile_photo'] ?? '';
            
            error_log("Profile photo value: " . $settings['profile_photo']);
            error_log("Successfully retrieved settings for user ID: " . $userId);
            return $settings;
        } else {
            error_log("No settings found for user ID: " . $userId);
            return null;
        }
    } catch(PDOException $e) {
        error_log("Error getting user settings: " . $e->getMessage());
        return null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => 'Invalid action'];
    

    if (!isset($_SESSION['user_id'])) {
        $response = ['success' => false, 'message' => 'Please login first'];
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
    
    $lockStatus = checkFailedAttempts($_SESSION['user_id'] ?? 0);
    if ($lockStatus['locked']) {
        $response = [
            'success' => false,
            'message' => 'Account is locked. Please try again after ' . date('Y-m-d H:i:s', strtotime($lockStatus['until']))
        ];
    } else {
        switch ($action) {
            case 'get_settings':
                $settings = getUserSettings($_SESSION['user_id']);
                if (!$settings) {
                    $settings = [
                        'display_name' => '',
                        'email' => '',
                        'birth_date' => '',
                        'location' => '',
                        'interests' => '',
                        'theme' => 'light',
                        'profile_photo' => ''
                    ];
                }
                error_log("DEBUG: profile_photo = " . $settings['profile_photo']);
                $response = ['success' => true, 'settings' => $settings];
                break;
                
            case 'change_password':
                if (!isset($_POST['current_password']) || !isset($_POST['new_password']) || !isset($_POST['confirm_password'])) {
                    $response = ['success' => false, 'message' => 'Missing required fields'];
                    break;
                }
                if ($_POST['new_password'] !== $_POST['confirm_password']) {
                    $response = ['success' => false, 'message' => 'New passwords do not match'];
                    break;
                }
                if (strlen($_POST['new_password']) < 8) {
                    $response = ['success' => false, 'message' => 'New password must be at least 8 characters long'];
                    break;
                }
                if (!verifyPassword($_SESSION['user_id'], $_POST['current_password'])) {
                    $response = ['success' => false, 'message' => 'Current password is incorrect'];
                    break;
                }
                try {
                    $stmt = $conn->prepare("UPDATE user SET password = ? WHERE user_id = ?");
                    $success = $stmt->execute([$_POST['new_password'], $_SESSION['user_id']]);
                    if ($success) {
                        $response = ['success' => true, 'message' => 'Password updated successfully'];
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to update password'];
                    }
                } catch(PDOException $e) {
                    error_log("Error updating password: " . $e->getMessage());
                    $response = ['success' => false, 'message' => 'An error occurred while updating password'];
                }
                break;
                
            case 'update_settings':
                if (!isset($_SESSION['user_id'])) {
                    $response = ['success' => false, 'message' => 'User not logged in'];
                    break;
                }

                $formId = $_POST['form_id'] ?? '';
                
                $currentSettings = getUserSettings($_SESSION['user_id']);
                if ($currentSettings === null) {
                    error_log("Failed to get current settings for user: " . $_SESSION['user_id']);
                    $response = ['success' => false, 'message' => 'Failed to load current settings'];
                    break;
                }

                $settings = $currentSettings;
                
                switch ($formId) {
                    case 'profile-form':
                        if (empty($_POST['display_name']) || empty($_POST['email'])) {
                            $response = ['success' => false, 'message' => 'Display name and email are required'];
                            break 2;
                        }
                        
                        $settings['display_name'] = $_POST['display_name'];
                        $settings['email'] = $_POST['email'];
                        $settings['birth_date'] = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;
                        $settings['location'] = $_POST['location'] ?? '';
                        $settings['interests'] = $_POST['interests'] ?? '';
                        
                        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                            $uploadResult = handleFileUpload($_FILES['profile_photo']);
                            if ($uploadResult['success']) {
                                $settings['profile_photo'] = $uploadResult['path'];
                                error_log("New profile photo path: " . $settings['profile_photo']);
                            } else {
                                error_log("Failed to upload profile photo: " . ($uploadResult['message'] ?? 'Unknown error'));
                            }
                        } else {
                            $currentSettings = getUserSettings($_SESSION['user_id']);
                            $settings['profile_photo'] = $currentSettings['profile_photo'];
                            error_log("Keeping existing profile photo: " . $settings['profile_photo']);
                        }
                        break;
                        
                    case 'preferences-form':
                        $settings['theme'] = $_POST['theme'] ?? 'light';
                        break;
                        
                    case 'security-form':
                        $response = ['success' => false, 'message' => 'Please use the change password action for security settings'];
                        break 2;
                        
                    case 'privacyForm':
                        $settings['analytics_cookies'] = isset($_POST['analytics_cookies']) ? '1' : '0';
                        break;
                        
                    default:
                        $response = ['success' => false, 'message' => 'Invalid form submission'];
                        break 2;
                }
                
                $success = updateUserSettings($_SESSION['user_id'], $settings);
                if ($success) {
                    $updatedSettings = getUserSettings($_SESSION['user_id']);
                    $response = [
                        'success' => true,
                        'message' => 'Settings updated successfully',
                        'settings' => $updatedSettings
                    ];
                } else {
                    error_log("Failed to update settings for user: " . $_SESSION['user_id']);
                    $response = [
                        'success' => false,
                        'message' => 'Failed to update settings'
                    ];
                }
                break;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Community Connect</title>
    <link rel="stylesheet" href="resources/css/style2.css"/>
    <link rel="stylesheet" href="resources/css/theme2.css"/>
    <link rel="stylesheet" href="resources/css/settings-style.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <script src="javascript/settings_logic.js"></script>
    <script src="javascript/theme_logic.js" defer></script>
</head>
<body>
    <!-- Skip link for accessibility -->
    <a href="#main-content" class="skip-link">Skip to main content</a>
    
    <?php 
        require 'navbar.php'; 
        $currentPage = $_SERVER['REQUEST_URI'];
        $pageTitle = 'Settings';
        trackPage($currentPage, $pageTitle);    
    ?>

    <main id="main-content" class="layout-container">
        <div class="layout-section">
            <div class="settings-wrapper">
                <!-- Settings Navigation Sidebar -->
                <nav class="settings-nav-container" role="navigation" aria-label="Settings navigation">
                    <ul class="settings-nav" role="tablist">
                        <li role="tab" 
                            aria-selected="true" 
                            aria-controls="profile-section"
                            data-section="profile" 
                            class="settings-nav-item active" 
                            tabindex="0">
                            <span class="material-symbols-outlined" aria-hidden="true">person</span>
                            <span>Edit Profile</span>
                        </li>
                        <li role="tab" 
                            aria-selected="false" 
                            aria-controls="preferences-section"
                            data-section="preferences" 
                            class="settings-nav-item" 
                            tabindex="-1">
                            <span class="material-symbols-outlined" aria-hidden="true">settings</span>
                            <span>Preferences</span>
                        </li>
                        <li role="tab" 
                            aria-selected="false" 
                            aria-controls="security-section"
                            data-section="security" 
                            class="settings-nav-item" 
                            tabindex="-1">
                            <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                            <span>Security</span>
                        </li>
                        <li role="tab" 
                            aria-selected="false" 
                            aria-controls="privacy-section"
                            data-section="privacy" 
                            class="settings-nav-item" 
                            tabindex="-1">
                            <span class="material-symbols-outlined" aria-hidden="true">shield</span>
                            <span>Privacy & Cookies</span>
                        </li>
                    </ul>
                    <a href="logout.php" class="btn btn-ghost logout-btn">
                        <span class="material-symbols-outlined" aria-hidden="true">logout</span>
                        Logout
                    </a>
                </nav>

                <!-- Settings Content Area -->
                <div class="settings-content-container">
                    <!-- Profile Section -->
                    <section id="profile-section" 
                             class="settings-section active" 
                             role="tabpanel" 
                             aria-labelledby="profile-tab"
                             tabindex="0">
                        <div class="card">
                            <div class="card-header">
                                <h1 class="text-section">Edit Profile</h1>
                                <p class="text-body">Manage your personal information and profile settings.</p>
                            </div>

                            <form id="profile-form" enctype="multipart/form-data" novalidate>
                                <!-- Profile Photo Section -->
                                <div class="profile-photo-section">
                                    <div class="profile-photo-container">
                                        <?php
                                        $baseUrl = "https://titan.csit.rmit.edu.au/~s3992896/final-website-milestone-3-group_11_wps_2025/";
                                        ?>
                                        <img id="profile-photo-preview" 
                                             src="<?php echo $baseUrl; ?>resources/img/logo.png" 
                                             alt="Current profile photo" 
                                             class="profile-photo-preview">
                                        
                                        <div class="profile-photo-upload">
                                            <label for="profile-photo" class="form-label">
                                                Profile Photo
                                                <span class="text-small">(Optional - JPG, PNG up to 5MB)</span>
                                            </label>
                                            <input type="file" 
                                                   id="profile-photo" 
                                                   name="profile_photo" 
                                                   accept="image/jpeg,image/jpg,image/png"
                                                   class="form-control file-input"
                                                   aria-describedby="photo-help">
                                            <div id="photo-help" class="text-small">
                                                Choose a new profile photo or leave blank to keep current one.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Personal Information -->
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="display-name" class="form-label">
                                            Display Name <span class="required" aria-label="required">*</span>
                                        </label>
                                        <input type="text" 
                                               id="display-name" 
                                               name="display_name" 
                                               class="form-control" 
                                               required
                                               aria-describedby="name-help">
                                        <div id="name-help" class="text-small">
                                            This is how your name will appear to other users.
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="email" class="form-label">
                                            Email Address <span class="required" aria-label="required">*</span>
                                        </label>
                                        <input type="email" 
                                               id="email" 
                                               name="email" 
                                               class="form-control" 
                                               required
                                               autocomplete="email"
                                               aria-describedby="email-help">
                                        <div id="email-help" class="text-small">
                                            We'll use this email for important account notifications.
                                        </div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="birth-date" class="form-label">Birth Date</label>
                                        <input type="date" 
                                               id="birth-date" 
                                               name="birth_date" 
                                               class="form-control"
                                               aria-describedby="birth-help">
                                        <div id="birth-help" class="text-small">
                                            Optional - helps us provide age-appropriate content.
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="location" class="form-label">Location</label>
                                        <select id="location" name="location" class="form-control" aria-describedby="location-help">
                                            <option value="">Select your location</option>
                                            <option value="Aberfeldie">Aberfeldie</option>
                                            <option value="Airport West">Airport West</option>
                                            <option value="Albanvale">Albanvale</option>
                                            <option value="Albion">Albion</option>
                                            <option value="Altona">Altona</option>
                                            <option value="Altona East">Altona East</option>
                                            <option value="Altona Gate">Altona Gate</option>
                                            <option value="Altona Meadows">Altona Meadows</option>
                                            <option value="Altona North">Altona North</option>
                                            <option value="Ardeer">Ardeer</option>
                                            <option value="Ascot Vale">Ascot Vale</option>
                                            <option value="Avondale Heights">Avondale Heights</option>
                                            <option value="Cairnlea">Cairnlea</option>
                                            <option value="Calder Park">Calder Park</option>
                                            <option value="Caroline Springs">Caroline Springs</option>
                                            <option value="Carlton">Carlton</option>
                                            <option value="Carlton North">Carlton North</option>
                                            <option value="Dallas">Dallas</option>
                                            <option value="Deer Park">Deer Park</option>
                                            <option value="Deer Park East">Deer Park East</option>
                                            <option value="Deer Park North">Deer Park North</option>
                                            <option value="Delahey">Delahey</option>
                                            <option value="Derrimut">Derrimut</option>
                                            <option value="Docklands">Docklands</option>
                                            <option value="East Melbourne">East Melbourne</option>
                                            <option value="Essendon">Essendon</option>
                                            <option value="Essendon Fields">Essendon Fields</option>
                                            <option value="Essendon North">Essendon North</option>
                                            <option value="Essendon West">Essendon West</option>
                                            <option value="Fieldstone">Fieldstone</option>
                                            <option value="Flemington">Flemington</option>
                                            <option value="Footscray">Footscray</option>
                                            <option value="Gladstone Park">Gladstone Park</option>
                                            <option value="Glengala">Glengala</option>
                                            <option value="Glenroy">Glenroy</option>
                                            <option value="Gowanbrae">Gowanbrae</option>
                                            <option value="Hadfield">Hadfield</option>
                                            <option value="Highpoint City">Highpoint City</option>
                                            <option value="Hillside">Hillside</option>
                                            <option value="Hoppers Crossing">Hoppers Crossing</option>
                                            <option value="Jacana">Jacana</option>
                                            <option value="Kealba">Kealba</option>
                                            <option value="Keilor">Keilor</option>
                                            <option value="Keilor Downs">Keilor Downs</option>
                                            <option value="Keilor East">Keilor East</option>
                                            <option value="Keilor Lodge">Keilor Lodge</option>
                                            <option value="Keilor North">Keilor North</option>
                                            <option value="Keilor Park">Keilor Park</option>
                                            <option value="Kensington">Kensington</option>
                                            <option value="Kings Park">Kings Park</option>
                                            <option value="Kingsville">Kingsville</option>
                                            <option value="Laverton">Laverton</option>
                                            <option value="Laverton North">Laverton North</option>
                                            <option value="Maidstone">Maidstone</option>
                                            <option value="Mambourin">Mambourin</option>
                                            <option value="Manor Lakes">Manor Lakes</option>
                                            <option value="Maribyrnong">Maribyrnong</option>
                                            <option value="Melbourne">Melbourne</option>
                                            <option value="Melbourne Airport">Melbourne Airport</option>
                                            <option value="Newport">Newport</option>
                                            <option value="Niddrie">Niddrie</option>
                                            <option value="Niddrie North">Niddrie North</option>
                                            <option value="North Melbourne">North Melbourne</option>
                                            <option value="Oak Park">Oak Park</option>
                                            <option value="Parkville">Parkville</option>
                                            <option value="Pascoe Vale">Pascoe Vale</option>
                                            <option value="Pascoe Vale South">Pascoe Vale South</option>
                                            <option value="Point Cook">Point Cook</option>
                                            <option value="Port Melbourne">Port Melbourne</option>
                                            <option value="Quandong">Quandong</option>
                                            <option value="Ravenhall">Ravenhall</option>
                                            <option value="Robinson">Robinson</option>
                                            <option value="Seabrook">Seabrook</option>
                                            <option value="Seaholme">Seaholme</option>
                                            <option value="Seddon">Seddon</option>
                                            <option value="Seddon West">Seddon West</option>
                                            <option value="South Kingsville">South Kingsville</option>
                                            <option value="South Wharf">South Wharf</option>
                                            <option value="South Yarra">South Yarra</option>
                                            <option value="Southbank">Southbank</option>
                                            <option value="Spotswood">Spotswood</option>
                                            <option value="St Albans">St Albans</option>
                                            <option value="St Kilda Road Central">St Kilda Road Central</option>
                                            <option value="St Kilda Road Melbourne">St Kilda Road Melbourne</option>
                                            <option value="Taylors Hill">Taylors Hill</option>
                                            <option value="Taylors Lakes">Taylors Lakes</option>
                                            <option value="Tarneit">Tarneit</option>
                                            <option value="Tottenham">Tottenham</option>
                                            <option value="Travancore">Travancore</option>
                                            <option value="Truganina">Truganina</option>
                                            <option value="Tullamarine">Tullamarine</option>
                                            <option value="University Of Melbourne">University Of Melbourne</option>
                                            <option value="Watergardens">Watergardens</option>
                                            <option value="Werribee">Werribee</option>
                                            <option value="Werribee South">Werribee South</option>
                                            <option value="West Footscray">West Footscray</option>
                                            <option value="West Melbourne">West Melbourne</option>
                                            <option value="Yarraville">Yarraville</option>
                                            <option value="Yarraville West">Yarraville West</option>
                                        </select>
                                        <div id="location-help" class="text-small">
                                            Help other community members find you for local meetups.
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="interests" class="form-label">Primary Interest</label>
                                    <select id="interests" name="interests" class="form-control" aria-describedby="interests-help">
                                        <option value="">Select your main interest</option>
                                        <option value="Photography">Photography</option>
                                        <option value="AFL">AFL</option>
                                        <option value="Boardgame">Boardgame</option>
                                        <option value="Football">Football</option>
                                        <option value="Game">Game</option>
                                        <option value="Painting">Painting</option>
                                        <option value="Movie">Movie</option>
                                        <option value="Pet">Pet</option>
                                        <option value="Music">Music</option>
                                        <option value="Basketball">Basketball</option>
                                        <option value="Baseball">Baseball</option>
                                    </select>
                                    <div id="interests-help" class="text-small">
                                        Choose your primary interest to connect with like-minded people.
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <span class="material-symbols-outlined" aria-hidden="true">save</span>
                                        Save Profile Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Preferences Section -->
                    <section id="preferences-section" 
                             class="settings-section" 
                             role="tabpanel" 
                             aria-labelledby="preferences-tab"
                             tabindex="0">
                        <div class="card">
                            <div class="card-header">
                                <h1 class="text-section">Preferences</h1>
                                <p class="text-body">Customize your experience and appearance settings.</p>
                            </div>

                            <form id="preferences-form">
                                <div class="form-group">
                                    <label for="theme" class="form-label">
                                        Theme Preference
                                    </label>
                                    <select id="theme" name="theme" class="form-control" aria-describedby="theme-help">
                                        <option value="light">Light Theme</option>
                                        <option value="dark">Dark Theme</option>
                                    </select>
                                    <div id="theme-help" class="text-small">
                                        Choose between light and dark appearance. Changes apply immediately.
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <span class="material-symbols-outlined" aria-hidden="true">save</span>
                                        Save Preferences
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Security Section -->
                    <section id="security-section" 
                             class="settings-section" 
                             role="tabpanel" 
                             aria-labelledby="security-tab"
                             tabindex="0">
                        <div class="card">
                            <div class="card-header">
                                <h1 class="text-section">Security Settings</h1>
                                <p class="text-body">Update your password and security preferences.</p>
                            </div>

                            <form id="security-form">
                                <div class="form-group">
                                    <label for="current-password" class="form-label">
                                        Current Password <span class="required" aria-label="required">*</span>
                                    </label>
                                    <input type="password" 
                                           id="current-password" 
                                           name="current_password" 
                                           class="form-control" 
                                           required
                                           autocomplete="current-password"
                                           aria-describedby="current-password-help">
                                    <div id="current-password-help" class="text-small">
                                        Enter your current password to verify your identity.
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="new-password" class="form-label">
                                            New Password <span class="required" aria-label="required">*</span>
                                        </label>
                                        <input type="password" 
                                               id="new-password" 
                                               name="new_password" 
                                               class="form-control" 
                                               required
                                               autocomplete="new-password"
                                               aria-describedby="new-password-help">
                                        <div id="new-password-help" class="text-small">
                                            Password must be at least 8 characters long and contain uppercase, lowercase, numbers, and special characters.
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="confirm-password" class="form-label">
                                            Confirm New Password <span class="required" aria-label="required">*</span>
                                        </label>
                                        <input type="password" 
                                               id="confirm-password" 
                                               name="confirm_password" 
                                               class="form-control" 
                                               required
                                               autocomplete="new-password"
                                               aria-describedby="confirm-password-help">
                                        <div id="confirm-password-help" class="text-small">
                                            Re-enter your new password to confirm.
                                        </div>
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <span class="material-symbols-outlined" aria-hidden="true">lock</span>
                                        Update Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- Privacy & Cookies Section -->
                    <section id="privacy-section" 
                             class="settings-section" 
                             role="tabpanel" 
                             aria-labelledby="privacy-tab"
                             tabindex="0">
                        <div class="card">
                            <div class="card-header">
                                <h1 class="text-section">Privacy & Cookies</h1>
                                <p class="text-body">Manage your privacy settings and cookie preferences.</p>
                            </div>

                            <form id="privacyForm">
                                <fieldset class="form-fieldset">
                                    <legend class="form-legend">Cookie Preferences</legend>
                                    
                                    <div class="cookie-option">
                                        <div class="checkbox-group">
                                            <input type="checkbox" 
                                                   id="essential_cookies" 
                                                   name="essential_cookies" 
                                                   checked 
                                                   disabled
                                                   aria-describedby="essential-help">
                                            <label for="essential_cookies" class="checkbox-label">
                                                Essential Cookies
                                            </label>
                                        </div>
                                        <div id="essential-help" class="cookie-description">
                                            Required for basic website functionality and security. Cannot be disabled.
                                        </div>
                                    </div>

                                    <div class="cookie-option">
                                        <div class="checkbox-group">
                                            <input type="checkbox" 
                                                   id="analytics_cookies" 
                                                   name="analytics_cookies"
                                                   aria-describedby="analytics-help">
                                            <label for="analytics_cookies" class="checkbox-label">
                                                Analytics Cookies
                                            </label>
                                        </div>
                                        <div id="analytics-help" class="cookie-description">
                                            Help us understand how users interact with our website to improve your experience.
                                        </div>
                                    </div>
                                </fieldset>

                                <div class="privacy-info">
                                    <h3 class="text-body">Data Collection</h3>
                                    <p class="text-body">We collect and process the following data to provide and improve our services:</p>
                                    <ul class="privacy-list">
                                        <li>Account information (name, email, profile details)</li>
                                        <li>Usage data (interactions with our platform)</li>
                                        <li>Device information (browser type, IP address)</li>
                                        <li>Location data (if you choose to share)</li>
                                    </ul>
                                </div>

                                <div class="privacy-info">
                                    <h3 class="text-body">Privacy Policy</h3>
                                    <p class="text-body">
                                        For more information about how we handle your data, please read our 
                                        <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer">
                                            Privacy Policy
                                            <span class="material-symbols-outlined" aria-hidden="true" style="font-size: 16px;">open_in_new</span>
                                        </a>.
                                    </p>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn-primary">
                                        <span class="material-symbols-outlined" aria-hidden="true">save</span>
                                        Save Privacy Preferences
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </main>

    <div id="loading-overlay" class="loading-overlay" aria-hidden="true">
        <div class="loading-spinner">
            <span class="material-symbols-outlined">hourglass_empty</span>
            <p>Saving your settings...</p>
        </div>
    </div>

</body>
</html>