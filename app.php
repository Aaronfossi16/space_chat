<?php
$page_title = 'Space Chat | Dashboard';
require_once 'includes/header.php';
require_once 'includes/db.php';

$me_stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$me_stmt->execute([$_SESSION['user_id']]);
$me_user = $me_stmt->fetch(PDO::FETCH_ASSOC);

// If the user doesn't exist in the DB (e.g. after a DB reset), force re-login
if (!$me_user) {
    session_unset(); session_destroy();
    header('Location: index.php'); exit;
}

// Fetch accepted contacts
$cStmt = $db->prepare("SELECT u.* FROM contacts c JOIN users u ON u.id=c.contact_id WHERE c.user_id=? AND c.status='accepted'");
$cStmt->execute([$_SESSION['user_id']]);
$contacts = $cStmt->fetchAll(PDO::FETCH_ASSOC);

// Pending incoming requests
$pStmt = $db->prepare("SELECT u.id,u.username,u.avatar_icon FROM contacts c JOIN users u ON u.id=c.user_id WHERE c.contact_id=? AND c.status='pending'");
$pStmt->execute([$_SESSION['user_id']]);
$pending = $pStmt->fetchAll(PDO::FETCH_ASSOC);

$avatar_src  = $me_user['avatar_path'] ?? null;
$avatar_icon = $me_user['avatar_icon'] ?? 'user';
?>

<div class="split-app-container">

    <!-- ═══ SIDEBAR ═══════════════════════════════════════════ -->
    <aside class="app-sidebar glass-panel">
        <div class="sidebar-header">
            <div class="header-brand"><h2>Chats</h2></div>
            <div class="sidebar-actions">
                <button class="btn-icon btn-innovative" id="addContactBtn" title="Add Contact"><i class="ph-bold ph-user-plus"></i></button>
                <button class="btn-icon btn-innovative" id="openNotificationsBtn" title="Notifications">
                    <i class="ph-bold ph-bell"></i>
                    <?php if(count($pending) > 0): ?><span class="notif-dot"></span><?php endif; ?>
                </button>
                <button class="btn-icon btn-innovative" id="openProfileBtn" title="Profile"><i class="ph-bold ph-user"></i></button>
            </div>
        </div>

        <div class="search-bar">
            <i class="ph ph-magnifying-glass"></i>
            <input type="text" id="chatSearch" placeholder="Search transmissions...">
        </div>

        <div class="chat-list" id="chatListContainer">
            <h4 class="section-title">Direct Messages</h4>
            <?php if(empty($contacts)): ?>
                <div class="empty-state">No contacts yet.</div>
            <?php endif; ?>
            <?php foreach($contacts as $idx => $c): ?>
            <div class="chat-item <?= $idx === 0 ? 'active' : '' ?>"
                 data-user-id="<?= $c['id'] ?>"
                 data-name="<?= htmlspecialchars($c['username']) ?>"
                 data-status="<?= htmlspecialchars($c['status']) ?>"
                 data-avatar="<?= htmlspecialchars($c['avatar_icon']) ?>"
                 data-avatar-path="<?= htmlspecialchars($c['avatar_path'] ?? '') ?>"
                 data-phone="<?= htmlspecialchars($c['phone'] ?? '+00 000 000 000') ?>"
                 data-bio="<?= htmlspecialchars($c['bio'] ?? 'No description available.') ?>">
                <div class="avatar">
                    <?php if($c['avatar_path']): ?>
                        <img src="<?= htmlspecialchars($c['avatar_path']) ?>" alt="">
                    <?php else: ?>
                        <i class="ph ph-<?= htmlspecialchars($c['avatar_icon']) ?>"></i>
                    <?php endif; ?>
                    <div class="status-indicator <?= htmlspecialchars($c['status']) ?>"></div>
                </div>
                <div class="chat-details">
                    <div class="chat-header">
                        <span class="chat-name"><?= htmlspecialchars($c['username']) ?></span>
                    </div>
                    <span class="chat-message-preview" id="preview-<?= $c['id'] ?>">...</span>
                </div>
            </div>
            <?php endforeach; ?>

            <h4 class="section-title" style="margin-top:20px; display:flex; justify-content:space-between; align-items:center;">
                Groups <button class="btn-icon" id="createNewGroupBtn" style="width:24px; height:24px; font-size:1rem;"><i class="ph ph-plus"></i></button>
            </h4>
            <div id="groupListContainer">
                <!-- Groups will load here -->
            </div>
        </div>
    </aside>

    <!-- ═══ NEW GROUP MODAL ═══════════════════════════════════════ -->
    <div id="newGroupModal" class="app-overlay">
        <div class="overlay-panel glass-panel">
            <div class="overlay-header">
                <h3>Create Group</h3>
                <button class="btn-icon" id="closeGroupModalBtn"><i class="ph ph-x"></i></button>
            </div>
            <div class="overlay-body">
                <div class="input-group">
                    <i class="ph ph-users-three"></i>
                    <input type="text" id="groupNameInput" placeholder="Group Name">
                </div>
                <p class="muted" style="margin: 15px 0 10px; font-size: 0.9rem;">Select Members:</p>
                <div class="contact-selection-list">
                    <?php foreach($contacts as $c): ?>
                        <label class="member-checkbox">
                            <input type="checkbox" name="group_members" value="<?= $c['id'] ?>">
                            <span><?= htmlspecialchars($c['username']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn-primary" id="finalizeGroupBtn" style="width:100%; margin-top:20px;">Create Group Hub</button>
            </div>
        </div>
    </div>

    <!-- ═══ MAIN CHAT ══════════════════════════════════════════ -->
    <main class="app-main glass-panel">
        <div class="chat-topbar" style="border-bottom:1px solid var(--glass-border);">
            <div class="chat-topbar-left" id="chatTopbarInfo" style="cursor:pointer;" title="View contact info">
                <button class="back-btn mobile-only btn-icon" style="display:none; border:none; background:transparent;"><i class="ph ph-caret-left"></i></button>
                <div class="avatar" style="width:40px;height:40px;font-size:1.2rem;" id="topbarAvatarWrap">
                    <i id="activeChatAvatar" class="ph ph-<?= $avatar_icon ?>"></i>
                    <div id="activeChatStatus" class="status-indicator online" style="width:10px;height:10px;border-width:1px;"></div>
                </div>
                <div>
                    <h3 id="activeChatName" style="font-size:1.1rem;margin:0;">Select a contact</h3>
                    <span id="activeChatStatusText" class="muted" style="font-size:0.8rem;">–</span>
                </div>
            </div>
            <div class="chat-topbar-actions">
                <button class="btn-icon btn-innovative call-btn" data-call-type="audio" title="Audio Call"><i class="ph-bold ph-phone"></i></button>
                <button class="btn-icon btn-innovative call-btn" data-call-type="video" title="Video Call"><i class="ph-bold ph-video-camera"></i></button>
                <button class="btn-icon btn-innovative" id="chatOptionsBtn"><i class="ph-bold ph-dots-three-vertical"></i></button>
            </div>
        </div>

        <div class="chat-feed" id="chatFeed">
            <div style="text-align:center; margin: auto; color: var(--text-muted);">
                <i class="ph ph-chat-dots" style="font-size:3rem; display:block; margin-bottom: 10px;"></i>
                Select a contact to start a secure transmission
            </div>
        </div>

        <div class="chat-input-area">
            <div class="chat-input-wrapper glass-panel">
                <div class="input-actions-left">
                    <label class="btn-icon" title="Attach file">
                        <i class="ph ph-plus-circle"></i>
                        <input type="file" id="fileInput" style="display:none">
                    </label>
                    <button class="btn-icon" id="micBtn" title="Voice message">
                        <i class="ph ph-microphone"></i>
                    </button>
                </div>
                <input type="text" id="messageInput" placeholder="Type a transmission..." autocomplete="off">
                <button class="send-btn" id="sendBtn"><i class="ph ph-paper-plane-tilt"></i></button>
            </div>
        </div>
    </main>

    <!-- ═══ PROFILE OVERLAY ════════════════════════════════════ -->
    <div id="profileOverlay" class="settings-overlay glass-panel">
        <div class="settings-header">
            <h2>Profile</h2>
            <button class="btn-icon" id="closeProfileBtn"><i class="ph ph-x"></i></button>
        </div>
        <div class="settings-content" style="overflow-y:auto;">
            <form id="profileForm" enctype="multipart/form-data">
                <div style="text-align:center; padding: 20px;">
                    <label for="avatarUpload" style="cursor:pointer;">
                        <div class="profile-avatar-edit" id="profileAvatarDisplay">
                            <?php if($avatar_src): ?>
                                <img src="<?= htmlspecialchars($avatar_src) ?>" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">
                            <?php else: ?>
                                <i class="ph ph-<?= $avatar_icon ?>"></i>
                            <?php endif; ?>
                            <div class="avatar-edit-overlay"><i class="ph ph-camera"></i></div>
                        </div>
                        <input type="file" name="avatar" id="avatarUpload" accept="image/*" style="display:none">
                    </label>
                    <h3 id="profileDisplayName" style="margin-top:12px;"><?= htmlspecialchars($me_user['username'] ?? '') ?></h3>
                    <p class="muted" style="font-size:0.8rem;"><?= htmlspecialchars($me_user['phone'] ?? '') ?></p>
                </div>

                <div style="padding: 0 20px; display:flex; flex-direction:column; gap:12px;">
                    <div class="input-group" style="margin:0;position:relative;">
                        <i class="ph ph-user" style="position:absolute;top:50%;left:16px;transform:translateY(-50%);color:var(--text-muted);font-size:1.1rem;"></i>
                        <input type="text" name="username" id="profileNameInput" value="<?= htmlspecialchars($me_user['username'] ?? '') ?>" placeholder="Display Name" style="padding-left:46px;">
                    </div>
                    <div class="input-group" style="margin:0;position:relative;">
                        <i class="ph ph-phone" style="position:absolute;top:50%;left:16px;transform:translateY(-50%);color:var(--text-muted);font-size:1.1rem;"></i>
                        <input type="tel" name="phone" id="profilePhone" value="<?= htmlspecialchars($me_user['phone'] ?? '') ?>" placeholder="Phone Number" style="padding-left:46px;">
                    </div>
                    <div class="input-group" style="margin:0;position:relative;">
                        <i class="ph ph-pencil" style="position:absolute;top:16px;left:16px;color:var(--text-muted);font-size:1.1rem;"></i>
                        <textarea name="bio" id="profileBio" rows="2" placeholder="Bio..." style="padding-left:46px;resize:none;"><?= htmlspecialchars($me_user['bio'] ?? '') ?></textarea>
                    </div>

                    <details style="border:1px solid var(--glass-border);border-radius:var(--radius-sm);padding:15px;">
                        <summary style="cursor:pointer;font-weight:600;color:var(--primary);"><i class="ph ph-lock-key"></i> Change Password</summary>
                        <div style="display:flex;flex-direction:column;gap:10px;margin-top:12px;">
                            <div class="input-group" style="margin:0;position:relative;">
                                <i class="ph ph-lock" style="position:absolute;top:50%;left:16px;transform:translateY(-50%);color:var(--text-muted);"></i>
                                <input type="password" name="current_password" placeholder="Current password" style="padding-left:46px;">
                            </div>
                            <div class="input-group" style="margin:0;position:relative;">
                                <i class="ph ph-lock-open" style="position:absolute;top:50%;left:16px;transform:translateY(-50%);color:var(--text-muted);"></i>
                                <input type="password" name="new_password" placeholder="New password" style="padding-left:46px;">
                            </div>
                        </div>
                    </details>

                    <button type="submit" class="btn btn-primary" style="width:100%;margin-top:4px;">Save Changes</button>
                    <div id="profileSaveMsg" style="text-align:center;font-size:0.85rem;"></div>
                </div>
            </form>

            <hr style="border-color:var(--glass-border);margin:20px 0;">

            <h4 style="padding: 0 20px 10px;">Appearance</h4>
            <div class="theme-selector" style="padding: 0 20px;">
                <?php
                $themes = [
                    'default' => ['#00f0ff', 'Deep Space'],
                    'neon'    => ['#ff00ff', 'Neon Cyber'],
                    'solar'   => ['#ffaa00', 'Solar Flare'],
                    'hacker'  => ['#00ff00', 'Terminal'],
                    'light'   => ['#4f46e5', 'Light Mode'],
                ];
                foreach($themes as $key => [$color, $label]): ?>
                <div class="theme-option" data-theme="<?= $key ?>">
                    <div class="theme-color" style="background:<?= $color ?>;"></div>
                    <span><?= $label ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="padding: 20px; display:flex; flex-direction:column; gap:10px;">
                <a href="logout.php" class="btn" style="width:100%;text-align:center;border:1px solid #ff0055;color:#ff0055;text-decoration:none;display:block;">
                    <i class="ph ph-sign-out"></i> Sign Out
                </a>
                <button id="deleteAccountBtn" class="btn" style="width:100%;border:1px solid rgba(255,0,85,0.3);color:rgba(255,100,100,0.7);background:transparent;">
                    <i class="ph ph-trash"></i> Delete My Account
                </button>
            </div>
        </div>
    </div>

    <!-- ═══ NOTIFICATIONS / CONTACTS REQUESTS ════════════════ -->
    <div id="notificationsOverlay" class="settings-overlay glass-panel">
        <div class="settings-header">
            <h2>Alerts</h2>
            <button class="btn-icon" id="closeNotificationsBtn"><i class="ph ph-x"></i></button>
        </div>
        <div class="settings-content">
            <?php if(count($pending)): ?>
            <h4 style="padding:15px 20px 5px;">Contact Requests</h4>
            <?php foreach($pending as $req): ?>
            <div class="notification-item" style="display:flex;gap:15px;padding:15px 20px;border-bottom:1px solid var(--glass-border);">
                <div class="notif-icon" style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="ph ph-<?= htmlspecialchars($req['avatar_icon']) ?>"></i>
                </div>
                <div style="flex:1;">
                    <div style="font-weight:600;margin-bottom:4px;"><?= htmlspecialchars($req['username']) ?> wants to connect</div>
                    <div style="display:flex;gap:8px;margin-top:8px;">
                        <button class="btn btn-primary" style="padding:6px 14px;font-size:0.8rem;" onclick="acceptContact(<?= $req['id'] ?>,this)">Accept</button>
                        <button class="btn" style="padding:6px 14px;font-size:0.8rem;border:1px solid var(--glass-border);">Decline</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="text-align:center;padding:40px;color:var(--text-muted);">No pending requests</div>
            <?php endif; ?>

            <h4 style="padding:15px 20px 10px;">System Alerts</h4>
            <div style="display:flex;gap:15px;padding:15px 20px;border-bottom:1px solid var(--glass-border);">
                <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="ph ph-shield-check"></i></div>
                <div>
                    <div style="font-weight:600;margin-bottom:4px;">Encryption Active</div>
                    <div style="font-size:0.85rem;color:var(--text-muted);">All transmissions are quantum encrypted end-to-end.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══ CONTACT INFO OVERLAY ═══════════════════════════ -->
    <div id="contactOverlay" class="settings-overlay glass-panel">
        <div class="settings-header">
            <h2>Contact Info</h2>
            <button class="btn-icon" id="closeContactBtn"><i class="ph ph-x"></i></button>
        </div>
        <div class="settings-content" style="overflow-y:auto; text-align:center; padding: 20px;">
            <div class="profile-avatar-large" id="contactAvatarLarge" style="width:120px;height:120px;margin:0 auto 20px;border-radius:50%;background:rgba(255,255,255,0.05);display:flex;align-items:center;justify-content:center;font-size:3rem;border:1px solid var(--glass-border);position:relative;">
                <i class="ph ph-user"></i>
                <div id="contactStatusLarge" class="status-indicator" style="width:20px;height:20px;bottom:5px;right:5px;border-width:2px;"></div>
            </div>
            
            <h2 id="contactNameLarge" style="margin-bottom:5px;">Contact Name</h2>
            <p id="contactStatusTextLarge" class="muted" style="margin-bottom:20px;">–</p>
            
            <div style="display:flex; gap:10px; justify-content:center; margin-bottom:30px;">
                <button class="btn-icon btn-innovative call-btn" data-call-type="audio" title="Audio Call"><i class="ph ph-phone"></i></button>
                <button class="btn-icon btn-innovative call-btn" data-call-type="video" title="Video Call"><i class="ph ph-video"></i></button>
                <button class="btn-icon btn-innovative" id="goToFocusedChatBtn" title="Go to Focused Chat"><i class="ph ph-arrow-square-out"></i></button>
            </div>

            <div style="text-align:left; display:flex; flex-direction:column; gap:20px;">
                <div class="info-group">
                    <label style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px;">Phone</label>
                    <div id="contactPhoneLarge" style="font-size:1.1rem; margin-top:5px;">+00 000 000 000</div>
                </div>
                <div class="info-group">
                    <label style="font-size:0.75rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:1px;">Bio</label>
                    <div id="contactBioLarge" style="font-size:0.95rem; margin-top:5px; line-height:1.5; color:rgba(255,255,255,0.8);">No description available.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══ ADD CONTACT MODAL ══════════════════════════════════ -->
    <div id="addContactModal" class="settings-overlay glass-panel">
        <div class="settings-header">
            <h2>Add Contact</h2>
            <button class="btn-icon" id="closeAddContactBtn"><i class="ph ph-x"></i></button>
        </div>
        <div style="padding:20px;">
            <div class="search-bar" style="padding:0;margin-bottom:15px;">
                <i class="ph ph-magnifying-glass"></i>
                <input type="text" id="userSearchInput" placeholder="Search by name or phone..." style="border-radius:var(--radius-pill);padding-left:40px;">
            </div>
            <div id="searchResults" style="display:flex;flex-direction:column;gap:10px;"></div>
        </div>
    </div>

    <!-- ═══ INCOMING CALL BANNER ═══════════════════════════════ -->
    <!-- ═══ PERMISSION MODAL ══════════════════════════════════ -->
    <div id="permissionModal" class="permission-modal-overlay">
        <div class="permission-card glass-panel">
            <div class="permission-icon-wrap">
                <i id="permIcon" class="ph-bold ph-shield-check"></i>
                <div class="icon-glow"></div>
            </div>
            <h2 id="permTitle">Authorization Required</h2>
            <p id="permDesc">Space Chat requires secure access to your hardware to establish this transmission.</p>
            <div class="permission-actions">
                <button class="btn btn-secondary" id="permCancelBtn">Deny</button>
                <button class="btn btn-primary btn-innovative" id="permAllowBtn">Authorize</button>
            </div>
        </div>
    </div>

</div>

<script>
// Pass PHP session data to JS
window.SPACE_CHAT = {
    userId: <?= $_SESSION['user_id'] ?>
};
</script>
<script src="assets/js/app.js"></script>
<?php require_once 'includes/footer.php'; ?>
