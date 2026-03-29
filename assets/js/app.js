// Space Chat — Phase 4 Application Logic

// ─── State ───────────────────────────────────────────────────────────────────
let activeContactId   = null;
let activeGroupId     = null;
let lastMessageId     = 0;
let pollTimer         = null;
let mediaRecorder     = null;
let audioChunks       = [];
let isRecording       = false;
let recordingTimer    = null;
let recordingSeconds  = 0;
let callPollTimer     = null;

const ME = window.SPACE_CHAT?.userId;

// ─── Init ─────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {

    // ─ Service Worker + Notifications ────────────────────────────────────────
    if ('serviceWorker' in navigator) {
        try { await navigator.serviceWorker.register('sw.js'); } catch(e) {}
    }
    if ('Notification' in window && Notification.permission === 'default') {
        setTimeout(async () => {
            const confirmed = await requestPermissionUI('notifications');
            if (confirmed) Notification.requestPermission();
        }, 5000); // Wait 5s after splash for a better UX
    }

    // ─ Theming ───────────────────────────────────────────────────────────────
    const saved = localStorage.getItem('spaceChatTheme') || 'default';
    applyTheme(saved);
    document.querySelectorAll('.theme-option').forEach(btn => {
        if (btn.dataset.theme === saved) btn.classList.add('active');
        btn.addEventListener('click', () => {
            document.querySelectorAll('.theme-option').forEach(o => o.classList.remove('active'));
            btn.classList.add('active');
            applyTheme(btn.dataset.theme);
            localStorage.setItem('spaceChatTheme', btn.dataset.theme);
        });
    });

    // ─ Overlays ──────────────────────────────────────────────────────────────
    overlay('openProfileBtn',       'profileOverlay',       'closeProfileBtn');
    overlay('openNotificationsBtn', 'notificationsOverlay', 'closeNotificationsBtn');
    overlay('addContactBtn',        'addContactModal',      'closeAddContactBtn');
    overlay('chatTopbarInfo',       'contactOverlay',       'closeContactBtn');
    overlay('createNewGroupBtn',    'newGroupModal',        'closeGroupModalBtn');

    // Group Finalize
    document.getElementById('finalizeGroupBtn')?.addEventListener('click', createGroup);

    // Upload Menu Toggle
    document.getElementById('uploadBtn')?.addEventListener('click', (e) => {
        const menu = document.getElementById('uploadMenu');
        if (menu) menu.style.display = menu.style.display === 'none' ? 'flex' : 'none';
        e.stopPropagation();
    });
    document.addEventListener('click', () => {
        const menu = document.getElementById('uploadMenu');
        if (menu) menu.style.display = 'none';
    });
    document.getElementById('cancelUploadBtn')?.addEventListener('click', cancelUpload);

    // Focused Chat Redirect
    document.getElementById('goToFocusedChatBtn')?.addEventListener('click', () => {
        if (activeContactId) window.location.href = `chat.php?contact_id=${activeContactId}`;
    });

    // ─ Chat Search ───────────────────────────────────────────────────────────
    document.getElementById('chatSearch')?.addEventListener('input', e => {
        const q = e.target.value.toLowerCase();
        document.querySelectorAll('.chat-item').forEach(item => {
            item.style.display = item.dataset.name?.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    // ─ Chat Item Clicks ───────────────────────────────────────────────────────
    document.querySelectorAll('.chat-item').forEach(item => {
        item.addEventListener('click', () => {
            activeGroupId = null; // Clear group when selecting contact
            selectContact(item);
        });
    });

    loadGroups();

    const first = document.querySelector('.chat-item');
    if (first) selectContact(first);

    // ─ Mobile Back ───────────────────────────────────────────────────────────
    document.querySelector('.back-btn.mobile-only')?.addEventListener('click', () =>
        document.querySelector('.app-sidebar')?.classList.remove('hide-mobile'));

    // ─ Send Message ──────────────────────────────────────────────────────────
    document.getElementById('sendBtn')?.addEventListener('click', sendMessage);
    document.getElementById('messageInput')?.addEventListener('keypress', e => {
        if (e.key === 'Enter') sendMessage();
    });

    // ─ Call Buttons ──────────────────────────────────────────────────────────
    document.querySelectorAll('.call-btn').forEach(btn =>
        btn.addEventListener('click', () => initiateCall(btn.dataset.callType)));

    // ─ Microphone — Voice Note with Timer ───────────────────────────────────
    document.getElementById('micBtn')?.addEventListener('click', toggleVoiceRecording);

    // ─ File Attachment ────────────────────────────────────────────────────────
    document.getElementById('fileInput')?.addEventListener('change', async e => {
        const file = e.target.files[0];
        if (!file || !activeContactId) return;
        e.target.value = '';
        await uploadFile(file, activeContactId, 'file');
    });

    // ─ Profile Form ──────────────────────────────────────────────────────────
    document.getElementById('profileForm')?.addEventListener('submit', async e => {
        e.preventDefault();
        const form = new FormData(e.target);
        const res  = await fetch('api.php?action=update_profile', { method: 'POST', body: form });
        const data = await res.json();
        const msg  = document.getElementById('profileSaveMsg');
        if (data.success) {
            msg.textContent = '✓ Profile saved!';
            msg.style.color = '#00ff88';
            if (data.user?.avatar_path) {
                document.getElementById('profileAvatarDisplay').innerHTML =
                    `<img src="${data.user.avatar_path}?v=${Date.now()}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"><div class="avatar-edit-overlay"><i class="ph ph-camera"></i></div>`;
            }
            document.getElementById('profileDisplayName').textContent = data.user?.username || '';
            document.querySelector('input[name="new_password"]').value     = '';
            document.querySelector('input[name="current_password"]').value = '';
        } else {
            msg.textContent = '✗ ' + (data.error || 'Save failed');
            msg.style.color = '#ff0055';
        }
        setTimeout(() => msg.textContent = '', 4000);
    });

    // Avatar preview
    document.getElementById('avatarUpload')?.addEventListener('change', e => {
        const file = e.target.files[0]; if (!file) return;
        const reader = new FileReader();
        reader.onload = ev => {
            document.getElementById('profileAvatarDisplay').innerHTML =
                `<img src="${ev.target.result}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"><div class="avatar-edit-overlay"><i class="ph ph-camera"></i></div>`;
        };
        reader.readAsDataURL(file);
    });

    // ─ Delete Account ────────────────────────────────────────────────────────
    document.getElementById('deleteAccountBtn')?.addEventListener('click', async () => {
        const pw = prompt('To delete your account permanently, enter your current password:');
        if (!pw) return;
        if (!confirm('⚠️ This will delete ALL your messages, contacts, and your account. This cannot be undone!')) return;

        const res  = await fetch('api.php?action=delete_account', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ password: pw })
        });
        const data = await res.json();
        if (data.success) {
            alert('Account deleted. Goodbye, Commander.');
            window.location = 'index.php';
        } else {
            showToast('✗ ' + (data.error || 'Deletion failed'), 'ph-warning');
        }
    });

    // ─ Contact Search ─────────────────────────────────────────────────────────
    // Device contacts API (Chrome Android)
    document.getElementById('deviceContactsBtn')?.addEventListener('click', async () => {
        if ('contacts' in navigator && 'ContactsManager' in window) {
            try {
                const contacts = await navigator.contacts.select(['name','tel'], { multiple: true });
                contacts.forEach(c => {
                    const phone = c.tel?.[0] || '';
                    if (phone) { document.getElementById('userSearchInput').value = phone; searchUsers(phone); }
                });
            } catch(e) { showToast('Device contacts unavailable', 'ph-warning'); }
        } else {
            showToast('Device contacts only available on Chrome for Android', 'ph-info');
        }
    });

    let searchTimeout;
    document.getElementById('userSearchInput')?.addEventListener('input', e => {
        clearTimeout(searchTimeout);
        const q = e.target.value.trim();
        if (q.length < 2) { document.getElementById('searchResults').innerHTML = ''; return; }
        searchTimeout = setTimeout(() => searchUsers(q), 400);
    });

    // ─ Incoming Call Poll ────────────────────────────────────────────────────
    callPollTimer = setInterval(checkIncomingCall, 3000);

    document.getElementById('chatOptionsBtn')?.addEventListener('click',
        () => showToast('Contact options matrix opened', 'ph-list'));

    // ─ Splash Screen Dismissal ───────────────────────────────────────────────
    window.addEventListener('load', () => {
        const splash = document.getElementById('splashScreen');
        if (splash) {
            setTimeout(() => {
                splash.classList.add('fade-out');
            }, 2500);
        }
    });
});

// ─── Theming ──────────────────────────────────────────────────────────────────
function applyTheme(theme) {
    const classes = document.body.className.split(' ').filter(c => !c.startsWith('theme-'));
    document.body.className = classes.join(' ').trim();
    if (theme !== 'default') document.body.classList.add('theme-' + theme);
}

// ─── Overlay Helper ───────────────────────────────────────────────────────────
function overlay(openId, overlayId, closeId) {
    document.getElementById(openId)?.addEventListener('click',  () => document.getElementById(overlayId)?.classList.add('open'));
    document.getElementById(closeId)?.addEventListener('click', () => document.getElementById(overlayId)?.classList.remove('open'));
}

// ─── Group Management ─────────────────────────────────────────────────────────
async function loadGroups() {
    const res = await fetch('api.php?action=get_groups');
    const groups = await res.json();
    const container = document.getElementById('groupListContainer');
    if (!container) return;

    if (groups.length === 0) {
        container.innerHTML = '<div class="empty-state">No group hubs yet.</div>';
        return;
    }

    container.innerHTML = groups.map(g => `
        <div class="chat-item" data-group-id="${g.id}" data-name="${escapeHtml(g.name)}">
            <div class="avatar">
                <i class="ph ph-users-three"></i>
            </div>
            <div class="chat-details">
                <div class="chat-header"><span class="chat-name">${escapeHtml(g.name)}</span></div>
                <span class="chat-message-preview">Group Channel</span>
            </div>
        </div>
    `).join('');

    container.querySelectorAll('.chat-item').forEach(item => {
        item.addEventListener('click', () => selectGroup(item));
    });
}

function selectGroup(item) {
    document.querySelectorAll('.chat-item').forEach(i => i.classList.remove('active'));
    item.classList.add('active');

    activeGroupId   = parseInt(item.dataset.groupId);
    activeContactId = null;
    const name      = item.dataset.name;

    document.getElementById('activeChatName').textContent       = name;
    document.getElementById('activeChatStatusText').textContent = 'Group Hub';
    document.getElementById('activeChatStatus').className       = 'status-indicator online';
    document.getElementById('activeChatAvatar').className       = 'ph ph-users-three';

    // Hide contact-specific buttons in groups (optional)
    document.getElementById('goToFocusedChatBtn').style.display = 'none';

    if (window.innerWidth <= 768) document.querySelector('.app-sidebar')?.classList.add('hide-mobile');

    lastMessageId = 0;
    const feed = document.getElementById('chatFeed');
    if (feed) feed.innerHTML = '';

    stopPolling();
    loadMessages(true);
    startPolling();
}

async function createGroup() {
    const nameInput = document.getElementById('groupNameInput');
    const name = nameInput.value.trim();
    if (!name) return showToast('Group name required', 'ph-warning');

    const checkboxes = document.querySelectorAll('input[name="group_members"]:checked');
    const members = Array.from(checkboxes).map(cb => cb.value);
    
    if (members.length === 0) return showToast('Select at least one member', 'ph-warning');

    const res = await fetch('api.php?action=create_group', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name, members })
    });
    const data = await res.json();
    
    if (data.success) {
        nameInput.value = '';
        checkboxes.forEach(cb => cb.checked = false);
        document.getElementById('newGroupModal').classList.remove('open');
        showToast('Group Hub Created!', 'ph-check-circle');
        loadGroups();
    } else {
        showToast('Failed to create group', 'ph-warning');
    }
}

// ─── Contact Selection ────────────────────────────────────────────────────────
function selectContact(item) {
    document.querySelectorAll('.chat-item').forEach(i => i.classList.remove('active'));
    item.classList.add('active');

    activeContactId  = parseInt(item.dataset.userId);
    const name      = item.dataset.name;
    const status    = item.dataset.status;
    const avatar    = item.dataset.avatar;
    const avatarPath = item.dataset.avatarPath;

    document.getElementById('activeChatName').textContent       = name;
    document.getElementById('activeChatStatusText').textContent = status === 'online' ? 'Online' : 'Offline';
    document.getElementById('activeChatStatus').className       = 'status-indicator ' + status;

    const topWrap = document.getElementById('topbarAvatarWrap');
    if (avatarPath) {
        topWrap.innerHTML = `<img src="${avatarPath}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"><div id="activeChatStatus" class="status-indicator ${status}" style="width:10px;height:10px;border-width:1px;"></div>`;
    } else {
        document.getElementById('activeChatAvatar').className = 'ph ph-' + avatar;
    }

    // Update Contact Overlay
    document.getElementById('contactNameLarge').textContent = name;
    document.getElementById('contactPhoneLarge').textContent = item.dataset.phone || '–';
    document.getElementById('contactBioLarge').textContent = item.dataset.bio || 'No description available.';
    document.getElementById('contactStatusTextLarge').textContent = status === 'online' ? 'Online' : 'Offline';
    document.getElementById('contactStatusLarge').className = 'status-indicator ' + status;

    const overlayAvTarget = document.getElementById('contactAvatarLarge');
    if (avatarPath) {
        overlayAvTarget.innerHTML = `<img src="${avatarPath}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;"><div id="contactStatusLarge" class="status-indicator ${status}" style="width:20px;height:20px;bottom:5px;right:5px;border-width:2px;"></div>`;
    } else {
        overlayAvTarget.innerHTML = `<i class="ph ph-${avatar}"></i><div id="contactStatusLarge" class="status-indicator ${status}" style="width:20px;height:20px;bottom:5px;right:5px;border-width:2px;"></div>`;
    }

    if (window.innerWidth <= 768) document.querySelector('.app-sidebar')?.classList.add('hide-mobile');

    lastMessageId = 0;
    const feed = document.getElementById('chatFeed');
    if (feed) feed.innerHTML = '';

    stopPolling();
    loadMessages(true);
    startPolling();
}

// ─── Advanced File Upload Logic ────────────────────────────────────────────────
let pendingFile = null;

function triggerUpload(accept) {
    const input = document.getElementById('fileInput');
    if (!input) return;
    input.accept = accept;
    input.click();
    document.getElementById('uploadMenu').style.display = 'none';
}

function handleFileSelect(event) {
    const file = event.target.files[0];
    if (!file) return;
    pendingFile = file;
    
    const bar     = document.getElementById('uploadPreviewBar');
    const content = document.getElementById('previewContent');
    if (!bar || !content) return;

    bar.style.display = 'flex';
    content.innerHTML = '';

    if (file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = e => {
            content.innerHTML = `<img src="${e.target.result}" class="preview-thumb"> <span>${escapeHtml(file.name)}</span>`;
        };
        reader.readAsDataURL(file);
    } else {
        const icon = file.type.startsWith('video/') ? 'ph-video-camera' : 'ph-file';
        content.innerHTML = `<i class="ph ${icon}" style="font-size:1.5rem;"></i> <span>${escapeHtml(file.name)}</span>`;
    }
}

function cancelUpload() {
    pendingFile = null;
    document.getElementById('fileInput').value = '';
    document.getElementById('uploadPreviewBar').style.display = 'none';
}

// ─── Send Message ─────────────────────────────────────────────────────────────
async function sendMessage() {
    const input = document.getElementById('messageInput');
    const text  = input?.value.trim();
    if (!text && !pendingFile) return;
    if (!activeContactId && !activeGroupId) return;

    input.value = '';
    input.disabled = true;
    
    if (pendingFile) {
        await uploadFileWithText(pendingFile, activeContactId, text, activeGroupId);
        cancelUpload();
    } else {
        try {
            await fetch('api.php?action=send_message', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    receiver_id: activeContactId, 
                    group_id: activeGroupId,
                    message: text 
                })
            });
            loadMessages(false);
        } catch(e) {}
    }

    input.disabled = false;
    input.focus();
}

async function uploadFileWithText(file, receiverId, text, groupId = null) {
    showToast('Uploading ' + file.name + '...', 'ph-upload-simple');
    const form = new FormData();
    form.append('file', file);
    if (receiverId) form.append('receiver_id', receiverId);
    if (groupId) form.append('group_id', groupId);
    form.append('message', text);
    form.append('type', file.type.startsWith('image/') ? 'image' : (file.type.startsWith('video/') ? 'video' : 'file'));
    
    const res  = await fetch('api.php?action=send_file', { method: 'POST', body: form });
    const data = await res.json();
    if (data.success) loadMessages(false);
    else showToast('Upload failed: ' + (data.error || ''), 'ph-warning');
}

// ─── Load Messages ────────────────────────────────────────────────────────────
async function loadMessages(scroll = true) {
    if (!activeContactId && !activeGroupId) return;
    
    const url = `api.php?action=get_messages&${activeGroupId ? 'group_id='+activeGroupId : 'contact_id='+activeContactId}&since=${lastMessageId}`;
    const res = await fetch(url);
    const msgs = await res.json();
    
    if (msgs.length > 0) {
        const feed = document.getElementById('chatFeed');
        msgs.forEach(m => {
            const isMe = parseInt(m.sender_id) === currentUserId;
            const div = document.createElement('div');
            div.className = `message ${isMe ? 'message-out' : 'message-in'}`;
            
            let content = '';
            // Show sender name in groups
            if (activeGroupId && !isMe) {
                content += `<div class="msg-sender">${escapeHtml(m.sender_name)}</div>`;
            }

            if (m.type === 'text') content += `<div class="msg-bubble">${escapeHtml(m.message)}</div>`;
            else if (m.type === 'image') content += `<div class="msg-bubble media-bubble"><img src="${m.file_path}" onclick="window.open('${m.file_path}')"> ${m.message ? '<p>'+escapeHtml(m.message)+'</p>' : ''}</div>`;
            // ... (other types)
            
            div.innerHTML = content;
            feed.appendChild(div);
            lastMessageId = m.id;
        });
        if (scroll) feed.scrollTop = feed.scrollHeight;
    }
}

// ─── Permission Manager ──────────────────────────────────────────────────────
async function requestPermissionUI(type) {
    const modal = document.getElementById('permissionModal');
    const title = document.getElementById('permTitle');
    const desc  = document.getElementById('permDesc');
    const icon  = document.getElementById('permIcon');
    const allowBtn = document.getElementById('permAllowBtn');
    const denyBtn  = document.getElementById('permCancelBtn');

    if (!modal) return false;

    // Configure modal based on type
    if (type === 'notifications') {
        title.textContent = 'Notification Sync';
        desc.textContent  = 'Space Chat needs permission to alert you of incoming transmissions while the app is in the background.';
        icon.className    = 'ph-bold ph-bell-ringing';
    } else if (type === 'media') {
        title.textContent = 'Hardware Access';
        desc.textContent  = 'Microphone and Camera access is required for real-time voice and video transmissions.';
        icon.className    = 'ph-bold ph-microphone-stage';
    }

    modal.classList.add('open');

    return new Promise((resolve) => {
        const handleAllow = () => {
            modal.classList.remove('open');
            cleanup();
            resolve(true);
        };
        const handleDeny = () => {
            modal.classList.remove('open');
            cleanup();
            resolve(false);
        };
        const cleanup = () => {
            allowBtn.removeEventListener('click', handleAllow);
            denyBtn.removeEventListener('click', handleDeny);
        };
        allowBtn.addEventListener('click', handleAllow);
        denyBtn.addEventListener('click', handleDeny);
    });
}

// ─── Voice Recording with Timer ──────────────────────────────────────────────
async function toggleVoiceRecording() {
    const micBtn   = document.getElementById('micBtn');
    const micIcon  = micBtn.querySelector('i');

    if (!isRecording) {
        // Step 1: Request Permission via UI
        const confirmed = await requestPermissionUI('media');
        if (!confirmed) return;

        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('SECURE_CONTEXT_REQUIRED');
            }

            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            mediaRecorder = new MediaRecorder(stream);
            audioChunks   = [];
            recordingSeconds = 0;

            // Start live timer display
            micIcon.className = 'ph ph-record';
            micBtn.style.color = 'var(--accent)';
            micBtn.title = '00:00';

            recordingTimer = setInterval(() => {
                recordingSeconds++;
                const m = String(Math.floor(recordingSeconds / 60)).padStart(2, '0');
                const s = String(recordingSeconds % 60).padStart(2, '0');
                micBtn.title = `${m}:${s}`;
                micBtn.setAttribute('aria-label', `Recording ${m}:${s}`);
                const timerEl = document.getElementById('recTimer');
                if (timerEl) timerEl.textContent = `● ${m}:${s}`;
            }, 1000);

            const inputArea = document.querySelector('.chat-input-area');
            if (inputArea) {
                const timer = document.createElement('span');
                timer.id = 'recTimer';
                timer.style.cssText = 'color:var(--accent);font-size:0.85rem;font-weight:600;min-width:60px;text-align:center;';
                timer.textContent = '● 00:00';
                inputArea.insertBefore(timer, document.getElementById('messageInput'));
            }

            mediaRecorder.ondataavailable = e => audioChunks.push(e.data);
            mediaRecorder.onstop = async () => {
                clearInterval(recordingTimer);
                stream.getTracks().forEach(t => t.stop());
                document.getElementById('recTimer')?.remove();
                micBtn.style.color = '';
                micIcon.className = 'ph ph-microphone';
                micBtn.title = 'Voice message';

                if (!activeContactId) return;
                const duration = recordingSeconds;
                const blob = new Blob(audioChunks, { type: 'audio/webm' });
                const file = new File([blob], `voice_${duration}s.webm`, { type: 'audio/webm' });
                await uploadFile(file, activeContactId, 'audio');
            };

            mediaRecorder.start();
            isRecording = true;
        } catch(e) {
            if (e.message === 'SECURE_CONTEXT_REQUIRED') {
                showToast('Hardware access requires HTTPS. Please check the Deployment Guide.', 'ph-mask-sad');
                console.error('Media access requires a secure context (HTTPS or localhost).');
            } else {
                showToast('Microphone access denied', 'ph-warning');
            }
        }
    } else {
        mediaRecorder?.stop();
        isRecording = false;
    }
}

// ─── Polling ──────────────────────────────────────────────────────────────────
async function loadMessages(scrollToBottom = false) {
    if (!activeContactId) return;
    try {
        const res  = await fetch(`api.php?action=get_messages&contact_id=${activeContactId}`);
        const data = await res.json();
        const feed = document.getElementById('chatFeed');
        if (!feed || data.error) return;

        // Update active contact status if it changed
        if (data.contact) {
            updateStatusDisplay(data.contact.status, data.contact.last_login);
            // Also update the sidebar item
            const item = document.querySelector(`.chat-item[data-user-id="${activeContactId}"]`);
            if (item) {
                item.dataset.status = data.contact.status;
                item.dataset.lastLogin = data.contact.last_login;
                const ind = item.querySelector('.status-indicator');
                if (ind) ind.className = 'status-indicator ' + data.contact.status;
            }
        }

        const newMsgs = (data.messages || []).filter(m => parseInt(m.id) > lastMessageId);

        newMsgs.forEach(msg => {
            const isOut  = parseInt(msg.sender_id) === parseInt(ME);
            const time   = formatTime(msg.created_at);
            const bubble = buildBubble(msg, isOut, time);
            feed.appendChild(bubble);

            // Browser notification for incoming messages when tab is blurred
            if (!isOut && document.visibilityState === 'hidden' && Notification.permission === 'granted') {
                new Notification(`New message from ${msg.sender_name || 'Contact'}`, {
                    body: msg.type === 'text' ? msg.message : (msg.type === 'audio' ? '🎤 Voice message' : '📎 ' + msg.file_name),
                    icon: 'assets/img/icon.png',
                    tag: 'msg-' + msg.id
                });
            }
        });

        if (newMsgs.length) lastMessageId = parseInt(newMsgs[newMsgs.length - 1].id);
        if (scrollToBottom || newMsgs.length) feed.scrollTop = feed.scrollHeight;
    } catch(e) {}
}

function buildBubble(msg, isOut, time) {
    const div = document.createElement('div');
    div.className = `message-bubble ${isOut ? 'message-outgoing' : 'message-incoming'}`;
    div.style.animation = 'slideUp 0.3s ease';

    if (msg.type === 'audio') {
        const durMatch = (msg.file_name || '').match(/voice_(\d+)s/);
        const dur = durMatch ? `${durMatch[1]}s` : '';
        div.innerHTML = `
            <div class="audio-bubble-wrap">
                <audio controls src="${escapeHtml(msg.file_path)}" style="max-width:220px;"></audio>
                ${dur ? `<span class="audio-duration">${dur}</span>` : ''}
            </div>
            <span class="msg-time">${time}</span>`;
    } else if (msg.type === 'file') {
        div.innerHTML = `
            <div class="file-bubble">
                <i class="ph ph-file-arrow-down"></i>
                <a href="${escapeHtml(msg.file_path)}" download="${escapeHtml(msg.file_name)}" target="_blank">${escapeHtml(msg.file_name)}</a>
            </div>
            <span class="msg-time">${time}</span>`;
    } else {
        div.innerHTML = `<p>${escapeHtml(msg.message)}</p><span class="msg-time">${time}</span>`;
    }
    return div;
}

function startPolling() { stopPolling(); pollTimer = setInterval(() => loadMessages(false), 2000); }
function stopPolling()  { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

// ─── WebRTC Call ──────────────────────────────────────────────────────────────
async function initiateCall(type) {
    if (!activeContactId) { showToast('Select a contact first', 'ph-warning'); return; }

    const confirmed = await requestPermissionUI('media');
    if (!confirmed) return;

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        showToast('Calls require HTTPS. Check Deployment Guide.', 'ph-warning');
        return;
    }

    const res  = await fetch('api.php?action=initiate_call', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ callee_id: activeContactId, type })
    });
    const data = await res.json();
    if (data.call_id) {
        window.open(`call.php?call_id=${data.call_id}&callee_id=${activeContactId}&type=${type}&is_caller=1`, '_blank', 'width=900,height=700');
    }
}

// (Rest of the file remains unchanged below...)

// ─── Incoming Call Banner ─────────────────────────────────────────────────────
async function checkIncomingCall() {
    try {
        const res  = await fetch('api.php?action=get_incoming_call');
        const call = await res.json();
        const banner = document.getElementById('incomingCallBanner');
        if (!banner) return;

        if (call?.id) {
            document.getElementById('incomingCallerName').textContent = call.caller_name;
            document.getElementById('incomingCallType').textContent   = call.type === 'video' ? 'Video Call' : 'Audio Call';
            document.getElementById('incomingCallerAvatar').innerHTML = `<i class="ph ph-${call.avatar_icon}"></i>`;
            banner.style.display = 'flex';

            // Browser notification for calls
            if (Notification.permission === 'granted') {
                new Notification(`📞 Incoming ${call.type} call`, {
                    body: `${call.caller_name} is calling you`,
                    icon: 'assets/img/icon.png', tag: 'call-' + call.id, requireInteraction: true
                });
            }

            document.getElementById('answerCallBtn').onclick = () => {
                banner.style.display = 'none';
                window.open(`call.php?call_id=${call.id}&callee_id=${call.caller_id}&type=${call.type}&is_caller=0`, '_blank', 'width=900,height=700');
            };
            document.getElementById('rejectCallBtn').onclick = async () => {
                banner.style.display = 'none';
                await fetch('api.php?action=end_call', { method: 'POST', headers: {'Content-Type':'application/json'}, body: JSON.stringify({ call_id: call.id }) });
            };
        } else {
            banner.style.display = 'none';
        }
    } catch(e) {}
}

// ─── Accept Contact ───────────────────────────────────────────────────────────
async function acceptContact(contactId, btn) {
    btn.disabled = true;
    const res  = await fetch('api.php?action=accept_contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ contact_id: contactId })
    });
    const data = await res.json();
    if (data.success) {
        btn.closest('.notification-item').innerHTML = '<div style="padding:10px;color:#00ff88;">✓ Connected — reload to start chatting!</div>';
    }
}

// ─── Search Users ──────────────────────────────────────────────────────────────
async function searchUsers(q) {
    const res     = await fetch(`api.php?action=search_users&q=${encodeURIComponent(q)}`);
    const users   = await res.json();
    const results = document.getElementById('searchResults');
    if (!results) return;
    results.innerHTML = users.length === 0 ? '<p class="muted" style="text-align:center;padding:20px;">No users found</p>' : '';
    users.forEach(u => {
        const div = document.createElement('div');
        div.className = 'chat-item glass-panel';
        div.style.cssText = 'cursor:default;transform:none;';
        div.innerHTML = `
            <div class="avatar">${u.avatar_path ? `<img src="${escapeHtml(u.avatar_path)}" style="width:100%;height:100%;border-radius:50%;object-fit:cover;">` : `<i class="ph ph-${escapeHtml(u.avatar_icon)}"></i>`}</div>
            <div class="chat-details">
                <span class="chat-name">${escapeHtml(u.username)}</span>
                <span class="chat-message-preview">${escapeHtml(u.phone)}</span>
            </div>
            <button class="btn btn-primary" style="padding:8px 14px;font-size:0.8rem;" onclick="sendContactRequest(${u.id},this)">Connect</button>`;
        results.appendChild(div);
    });
}

async function sendContactRequest(contactId, btn) {
    btn.disabled = true; btn.textContent = 'Sending...';
    const res  = await fetch('api.php?action=add_contact', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ contact_id: contactId })
    });
    const data = await res.json();
    btn.textContent      = data.success ? '✓ Request Sent' : '✗ Failed';
    btn.style.background = data.success ? 'rgba(0,255,136,0.15)' : 'rgba(255,0,85,0.15)';
}

// ─── Utilities ─────────────────────────────────────────────────────────────────
function escapeHtml(str) {
    if (!str) return '';
    const d = document.createElement('div');
    d.appendChild(document.createTextNode(String(str)));
    return d.innerHTML;
}

function formatTime(ts) {
    if (!ts) return '';
    const d = new Date(ts.includes('T') ? ts : ts + 'Z');
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
}

function formatLastSeen(ts) {
    if (!ts) return 'Never';
    const d = new Date(ts.includes('T') ? ts : ts + 'Z');
    const now = new Date();
    const diff = Math.floor((now - d) / 1000); // seconds

    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 172800) return 'Yesterday';
    return d.toLocaleDateString([], { day: 'numeric', month: 'short' });
}

function updateStatusDisplay(status, lastLogin) {
    const textEl = document.getElementById('activeChatStatusText');
    const indEl = document.getElementById('activeChatStatus');
    if (!textEl) return;

    if (status === 'online') {
        textEl.textContent = 'Online';
        if (indEl) indEl.className = 'status-indicator online';
    } else {
        textEl.textContent = 'Last seen ' + formatLastSeen(lastLogin);
        if (indEl) indEl.className = 'status-indicator offline';
    }
}

// ─── Toast ─────────────────────────────────────────────────────────────────────
let toastContainer = null;
function showToast(message, icon = 'ph-info') {
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'app-toast-container';
        document.body.appendChild(toastContainer);
    }
    const t = document.createElement('div');
    t.className = 'app-toast';
    t.innerHTML = `<i class="ph ${icon}"></i> <span>${message}</span>`;
    toastContainer.appendChild(t);
    setTimeout(() => { t.classList.add('toast-out'); setTimeout(() => t.remove(), 400); }, 3500);
}
