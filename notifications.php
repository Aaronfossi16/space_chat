<?php
$page_title = 'Alerts';
require_once 'includes/header.php';
?>

<div class="app-container">
    <div class="glass-panel" style="width: 100%; max-width: 600px; margin: 0 auto; padding: 20px; height: 100%; display: flex; flex-direction: column;">
        <div class="header-bar">
            <div class="header-brand">
                <h2>Alerts</h2>
            </div>
            <button class="btn-icon"><i class="ph ph-sliders-horizontal"></i></button>
        </div>

        <div class="chat-list" style="padding-bottom: 80px;">
            <div class="notification-item">
                <div class="notif-icon"><i class="ph ph-shield-check"></i></div>
                <div class="notif-content">
                    <div class="notif-title">System Secure</div>
                    <div class="notif-desc">Firewall matrices have been updated and are functioning at 100% capacity.</div>
                    <span class="notif-time">Just now</span>
                </div>
            </div>

            <div class="notification-item">
                <div class="notif-icon" style="background: linear-gradient(135deg, var(--accent), #ff6b6b);"><i class="ph ph-warning"></i></div>
                <div class="notif-content">
                    <div class="notif-title text-gradient" style="background: linear-gradient(to right, #ff0055, #ff6b6b); background-clip: text; -webkit-background-clip: text;">Proximity Alert</div>
                    <div class="notif-desc">Unknown vessel detected in sector 4. Engaging auto-scan protocols.</div>
                    <span class="notif-time">2 hours ago</span>
                </div>
            </div>

            <div class="notification-item">
                <div class="notif-icon" style="background: linear-gradient(135deg, #00ff88, #00b8ff);"><i class="ph ph-users-three"></i></div>
                <div class="notif-content">
                    <div class="notif-title">Group Invite</div>
                    <div class="notif-desc">Zeta Team requested you to join 'Orbital Mechanics Discussion'.</div>
                    <span class="notif-time">Yesterday</span>
                </div>
            </div>
            
            <div class="notification-item">
                <div class="notif-icon" style="background: rgba(255,255,255,0.1);"><i class="ph ph-star"></i></div>
                <div class="notif-content">
                    <div class="notif-title">App Update Available</div>
                    <div class="notif-desc">Space Chat v2.4 brings improved spatial audio and faster quantum relay connections.</div>
                    <span class="notif-time">2 days ago</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
