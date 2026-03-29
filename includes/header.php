<?php
session_start();
// Dummy user session for mock functionality
if (!isset($_SESSION['user_id']) && basename($_SERVER['PHP_SELF']) !== 'index.php' && basename($_SERVER['PHP_SELF']) !== 'signup.php') {
    header('Location: index.php');
    exit;
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1">
    <title>Space Chat</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Phosphor Icons for modern sleek look -->
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/screens.css">
</head>
<body>
    <script>
        (function() {
            var theme = localStorage.getItem('spaceChatTheme');
            if (theme && theme !== 'default') {
                document.body.classList.add('theme-' + theme);
            }
        })();
    </script>
    
    <!-- Background Animated Orbs -->
    <div class="bg-orb orb-1"></div>
    <div class="bg-orb orb-2"></div>
    <div class="bg-orb orb-3"></div>

    <?php if ($current_page !== 'index.php' && $current_page !== 'app.php'): ?>
    <!-- Liquid Glass Navigation Bar -->
    <nav class="navbar liquid-glass">
        <a href="chat_list.php" class="nav-item <?= $current_page == 'chat_list.php' ? 'active' : '' ?>">
            <i class="ph ph-chats-teardrop"></i>
            <span>Chats</span>
        </a>
        <a href="notifications.php" class="nav-item <?= $current_page == 'notifications.php' ? 'active' : '' ?>">
            <i class="ph ph-bell"></i>
            <span>Alerts</span>
        </a>
        <a href="profile.php" class="nav-item <?= $current_page == 'profile.php' ? 'active' : '' ?>">
            <i class="ph ph-user-circle-gear"></i>
            <span>Profile</span>
        </a>
    </nav>
    <?php endif; ?>
