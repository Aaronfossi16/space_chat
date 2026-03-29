<?php
$page_title = 'Profile';
require_once 'includes/header.php';
$username = $_SESSION['username'] ?? 'Commander';
?>

<div class="app-container">
    <div class="glass-panel" style="width: 100%; max-width: 600px; margin: 0 auto; padding: 0; min-height: calc(100vh - 40px); display: flex; flex-direction: column;">
        
        <div class="header-bar" style="padding: 20px 20px 0;">
            <div class="header-brand">
                <h2>Profile</h2>
            </div>
            <a href="index.php" class="btn-icon" style="color: var(--accent);"><i class="ph ph-sign-out"></i></a>
        </div>

        <div class="profile-header">
            <div class="profile-avatar-lg">
                <i class="ph ph-user-circle"></i>
                <div class="edit-avatar-btn"><i class="ph ph-pencil-simple"></i></div>
            </div>
            <div class="profile-info">
                <h2 class="text-gradient"><?= htmlspecialchars($username) ?></h2>
                <span class="profile-status"><i class="ph ph-check-circle"></i> Active Module</span>
            </div>
        </div>

        <div class="profile-stats">
            <div class="stat-box">
                <div class="stat-num">142</div>
                <div class="stat-label">Connections</div>
            </div>
            <div class="stat-box">
                <div class="stat-num">8</div>
                <div class="stat-label">Groups</div>
            </div>
            <div class="stat-box">
                <div class="stat-num">99%</div>
                <div class="stat-label">Sync Rate</div>
            </div>
        </div>

        <div class="settings-list" style="padding-bottom: 100px;">
            <p class="muted" style="margin-left: 15px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">Preferences & Requirements</p>
            
            <div class="settings-item">
                <div class="settings-item-left">
                    <i class="ph ph-faders main-icon"></i>
                    <span>Account Settings</span>
                </div>
                <i class="ph ph-caret-right muted"></i>
            </div>
            
            <div class="settings-item">
                <div class="settings-item-left">
                    <i class="ph ph-bell-ringing main-icon"></i>
                    <span>Notification Behaviors</span>
                </div>
                <i class="ph ph-caret-right muted"></i>
            </div>

            <div class="settings-item">
                <div class="settings-item-left">
                    <i class="ph ph-lock-key main-icon"></i>
                    <span>Quantum Encryption (Privacy)</span>
                </div>
                <div style="color: #00ff88; font-size: 0.8rem;">Enabled</div>
            </div>
            
            <div class="settings-item">
                <div class="settings-item-left">
                    <i class="ph ph-palette main-icon"></i>
                    <span>Holographic Theme</span>
                </div>
                <i class="ph ph-caret-right muted"></i>
            </div>

            <p class="muted" style="margin-left: 15px; margin-top: 15px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px;">App Info</p>

            <div class="settings-item">
                <div class="settings-item-left">
                    <i class="ph ph-info main-icon"></i>
                    <span>About Space Chat</span>
                </div>
                <span class="muted" style="font-size: 0.8rem;">v2.4.0</span>
            </div>
        </div>

    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
