<?php
$page_title = 'Chats';
require_once 'includes/header.php';
?>

<div class="app-container">
    <div class="glass-panel" style="width: 100%; max-width: 600px; margin: 0 auto; padding: 20px; height: 100%; display: flex; flex-direction: column;">
        <div class="header-bar">
            <div class="header-brand">
                <h2>Messages</h2>
            </div>
            <button class="btn-icon"><i class="ph ph-plus"></i></button>
        </div>

        <div class="chat-list">
            <a href="chat.php?user=nova" class="chat-item glass-panel">
                <div class="avatar">
                    <i class="ph ph-alien"></i>
                    <div class="status-indicator online"></div>
                </div>
                <div class="chat-details">
                    <div class="chat-header">
                        <span class="chat-name">Nova Orion</span>
                        <span class="chat-time">14:02</span>
                    </div>
                    <span class="chat-message-preview">Are the plasma coils ready for launch?</span>
                </div>
                <div class="unread-badge">2</div>
            </a>

            <a href="chat.php?user=lyra" class="chat-item glass-panel">
                <div class="avatar">
                    <i class="ph ph-robot"></i>
                    <div class="status-indicator offline"></div>
                </div>
                <div class="chat-details">
                    <div class="chat-header">
                        <span class="chat-name">Lyra Bot (Group)</span>
                        <span class="chat-time">Yesterday</span>
                    </div>
                    <span class="chat-message-preview">System update completed successfully.</span>
                </div>
            </a>
            
            <a href="chat.php?user=zeta" class="chat-item glass-panel">
                <div class="avatar">
                    <i class="ph ph-astronaut"></i>
                    <div class="status-indicator online"></div>
                </div>
                <div class="chat-details">
                    <div class="chat-header">
                        <span class="chat-name">Zeta Team</span>
                        <span class="chat-time">Mon</span>
                    </div>
                    <span class="chat-message-preview">Let's sync up on the orbital trajectory.</span>
                </div>
            </a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
