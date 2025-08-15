<?php
session_start();
require_once 'db-connection.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy</title>
    <link rel="stylesheet" href="resources/css/styles.css"/>
</head>
<body>
    <?php require 'navbar.php'; ?>
    
    <div class="privacy-container">
        <h1>Privacy Policy</h1>

        <h2>1. Information We Collect</h2>
        <p>We collect information that you provide directly to us, including:</p>
        <ul>
            <li>Account information (name, email address, profile details)</li>
            <li>Profile information (birth date, location, interests)</li>
            <li>Communication preferences</li>
            <li>Device and usage information</li>
        </ul>

        <h2>2. How We Use Your Information</h2>
        <p>We use the information we collect to:</p>
        <ul>
            <li>Provide, maintain, and improve our services</li>
            <li>Process and complete transactions</li>
            <li>Send you technical notices and support messages</li>
            <li>Communicate with you about products, services, and events</li>
        </ul>

        <h2>3. Cookie Policy</h2>
        <p>We use different types of cookies to enhance your experience:</p>
        <ul>
            <li>
                <strong>Essential Cookies</strong>
                <p>basic functions like page navigation and access to secure areas of the website.</p>
            </li>
            <li>
                <strong>Analytics Cookies</strong>
                <p>help us improve our website's functionality and user experience.</p>
            </li>
        </ul>

        <p>You can manage your cookie preferences in your account settings.</p>

        <h2>4. Data Security</h2>
        <p>protect your information.</p>

        <h2>5. Your Rights</h2>
        <p>You have the right to:</p>
        <ul>
            <li>Access your personal data</li>
            <li>Correct inaccurate data</li>
            <li>Request deletion of your data</li>
            <li>Object to data processing</li>
            <li>Data portability</li>
        </ul>

        <h2>6. Data retrieve</h2>
        <p>we remain your data</p>

        <h2>7. Contact Us</h2>
        <p>If you have any questions about this Privacy Policy, please contact us at:</p>
        <ul>
            <li>Email: s3992896@student.rmit.edu.au</li>
            <li>Phone: +61 434823118</li>
            <li>Address: RMIT</li>
        </ul>

        <h2>8. Changes to This Policy</h2>
        <p>we may update</p>

        <p>Last updated: <?php echo date('F d, Y'); ?></p>
    </div>
</body>
</html> 