<?php
$page_title = 'Space Chat | Focused Session';
require_once 'includes/header.php';
require_once 'includes/db.php';

$contact_id = (int)($_GET['contact_id'] ?? 0);
if (!$contact_id) { header('Location: app.php'); exit; }

$stmt = $db->prepare("SELECT id,username,phone,bio,avatar_icon,avatar_path,status,last_login FROM users WHERE id=?");
$stmt->execute([$contact_id]);
$contact = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contact) { header('Location: app.php'); exit; }

$me_stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$me_stmt->execute([$_SESSION['user_id']]);
$me_user = $me_stmt->fetch(PDO::FETCH_ASSOC);

$avatar_icon = $contact['avatar_icon'] ?: 'user';
?>

<div class="split-app-container focused-session" style="display:flex; height:100vh; background:none;">

    <!-- ═══ FOCUSED CHAT ══════════════════════════════════════════ -->
    <main class="app-main glass-panel" style="flex:1; margin: 20px; border-radius: var(--radius-lg); height: calc(100vh - 40px);">
        <div class="chat-topbar" style="border-bottom:1px solid var(--glass-border);">
            <div class="chat-topbar-left" style="cursor:pointer;" onclick="window.location.href='app.php'" title="Back to Dashboard">
                <button class="btn-icon" style="margin-right:10px;"><i class="ph ph-caret-left"></i></button>
                <div class="avatar" style="width:40px;height:40px;font-size:1.2rem;">
                    <?php if($contact['avatar_path']): ?>
                        <img src="<?= htmlspecialchars($contact['avatar_path']) ?>" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">
                    <?php else: ?>
                        <i class="ph ph-<?= htmlspecialchars($avatar_icon) ?>"></i>
                    <?php endif; ?>
                    <div class="status-indicator <?= htmlspecialchars($contact['status']) ?>" style="width:10px;height:10px;border-width:1px;"></div>
                </div>
                <div>
                    <h3 style="font-size:1.1rem;margin:0;"><?= htmlspecialchars($contact['username']) ?></h3>
                    <span class="muted" style="font-size:0.8rem;"><?= $contact['status'] === 'online' ? 'Online' : 'Last seen ' . date('H:i', strtotime($contact['last_login'])) ?></span>
                </div>
            </div>
            <div class="chat-topbar-actions">
                <button class="btn-icon btn-innovative call-btn" data-call-type="audio" title="Audio Call"><i class="ph-bold ph-phone"></i></button>
                <button class="btn-icon btn-innovative call-btn" data-call-type="video" title="Video Call"><i class="ph-bold ph-video-camera"></i></button>
            </div>
        </div>

        <div class="chat-feed" id="chatFeed" style="padding: 20px;">
            <!-- Messages will load here -->
        </div>

        <div class="chat-input-area" style="border-top:1px solid var(--glass-border);">
            <div class="input-actions-left">
                <input type="file" id="fileInput" style="display:none;" onchange="uploadFile()">
                <button class="btn-icon" onclick="document.getElementById('fileInput').click()" title="Send File"><i class="ph-bold ph-plus"></i></button>
            </div>
            <div class="input-wrapper">
                <textarea id="messageInput" placeholder="Type a message..." rows="1"></textarea>
            </div>
            <div class="input-actions-right">
                <button class="btn-icon voice-record-btn" id="voiceBtn" title="Hold to Record"><i class="ph-bold ph-microphone"></i></button>
                <button class="btn-icon btn-primary send-btn" id="sendBtn"><i class="ph-bold ph-paper-plane-right"></i></button>
            </div>
        </div>
    </main>

</div>

<script>
// We can reuse some logic from app.js but simplified
const activeContactId = <?= $contact_id ?>;
const currentUserId   = <?= $_SESSION['user_id'] ?>;
</script>

<style>
.focused-session {
    background: radial-gradient(circle at top right, rgba(0, 240, 255, 0.05), transparent),
                radial-gradient(circle at bottom left, rgba(160, 32, 240, 0.05), transparent);
}
</style>

<!-- Add relevant parts from main JS manually or include it -->
<script src="assets/js/app.js"></script>
