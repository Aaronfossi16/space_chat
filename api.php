<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
header('Content-Type: application/json');
// Temproary debug checkpoint
if(isset($_GET['debug'])) { die("API REACHED OK"); }

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']); exit;
}

require_once __DIR__ . '/includes/db.php';
$action  = $_GET['action'] ?? '';
$me      = (int)$_SESSION['user_id'];
$UPLOADS = __DIR__ . '/uploads/';

// Update heartbeat (last_login) for current user
$db->prepare("UPDATE users SET last_login=CURRENT_TIMESTAMP, status='online' WHERE id=?")->execute([$me]);

// Mark stale users as offline (no activity in 30s)
// Use SQLite datetime syntax for interval subtraction
$db->exec("UPDATE users SET status='offline' 
           WHERE status='online' 
           AND last_login < datetime('now', '-30 seconds')");

/* ───────────────────────────────── MESSAGES ─────────────────────────────── */

if ($action === 'get_messages') {
    $contact = (int)($_GET['contact_id'] ?? 0);
    $stmt = $db->prepare("SELECT m.*, u.username AS sender_name
        FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.created_at ASC");
    $stmt->execute([$me, $contact, $contact, $me]);

    $cS = $db->prepare("SELECT id,username,status,avatar_icon,avatar_path,bio,last_login FROM users WHERE id=?");
    $cS->execute([$contact]);

    echo json_encode([
        'messages'        => $stmt->fetchAll(PDO::FETCH_ASSOC),
        'contact'         => $cS->fetch(PDO::FETCH_ASSOC),
        'current_user_id' => $me
    ]); exit;
}

if ($action === 'send_message') {
    $data       = json_decode(file_get_contents('php://input'), true);
    $receiver   = (int)($data['receiver_id'] ?? 0);
    $msg        = trim($data['message'] ?? '');
    if ($receiver && $msg) {
        $db->prepare("INSERT INTO messages (sender_id,receiver_id,message,type) VALUES (?,?,?,'text')")
           ->execute([$me, $receiver, $msg]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Invalid']);
    }
    exit;
}

/* ─────────────────────────────── FILE / AUDIO UPLOAD ───────────────────── */

if ($action === 'send_file') {
    $receiver = (int)($_POST['receiver_id'] ?? 0);
    $type     = $_POST['type'] ?? 'file'; // 'file' or 'audio'
    $file     = $_FILES['file'] ?? null;

    if (!$receiver || !$file || $file['error'] !== 0) {
        echo json_encode(['error' => 'Upload failed']); exit;
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safe     = ($type === 'audio') ? 'audio_' . time() . '_' . $me . '.webm' : time() . '_' . basename($file['name']);
    $dir      = ($type === 'audio') ? $UPLOADS . 'audio/' : $UPLOADS . 'files/';
    $dest     = $dir . $safe;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        echo json_encode(['error' => 'Save failed']); exit;
    }

    $relPath  = 'uploads/' . ($type === 'audio' ? 'audio/' : 'files/') . $safe;
    $msg      = trim($_POST['message'] ?? '');
    
    $db->prepare("INSERT INTO messages (sender_id,receiver_id,message,type,file_path,file_name) VALUES (?,?,?,?,?,?)")
       ->execute([$me, $receiver, $msg, $type, $relPath, ($type === 'audio' ? 'Voice Note' : $file['name'])]);

    echo json_encode(['success' => true]); exit;
}

/* ─────────────────────────────── PROFILE ───────────────────────────────── */

if ($action === 'update_profile') {
    $username    = trim($_POST['username'] ?? '');
    $bio         = trim($_POST['bio'] ?? '');
    $new_phone   = trim($_POST['phone'] ?? '');
    $current_pw  = $_POST['current_password'] ?? '';
    $new_pw      = $_POST['new_password'] ?? '';
    $avatar      = $_FILES['avatar'] ?? null;

    // Fetch current user for pw verification
    $cur = $db->prepare("SELECT * FROM users WHERE id=?");
    $cur->execute([$me]);
    $cur_user = $cur->fetch(PDO::FETCH_ASSOC);

    $avatarPath = null;
    if ($avatar && $avatar['error'] === 0) {
        $ext     = strtolower(pathinfo($avatar['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif','webp'];
        if (!in_array($ext, $allowed)) { echo json_encode(['error' => 'Invalid image type']); exit; }
        $filename = 'avatar_' . $me . '_' . time() . '.' . $ext;
        move_uploaded_file($avatar['tmp_name'], $UPLOADS . 'avatars/' . $filename);
        $avatarPath = 'uploads/avatars/' . $filename;
    }

    // Build update fields
    $fields = []; $params = [];
    if ($username) { $fields[] = 'username=?'; $params[] = $username; }
    if ($bio !== '') { $fields[] = 'bio=?'; $params[] = $bio; }
    if ($avatarPath) { $fields[] = 'avatar_path=?'; $params[] = $avatarPath; }

    // Phone update
    if ($new_phone && $new_phone !== $cur_user['phone']) {
        // Check uniqueness
        $chk = $db->prepare("SELECT id FROM users WHERE phone=? AND id!=?");
        $chk->execute([$new_phone, $me]);
        if ($chk->fetch()) { echo json_encode(['error' => 'Phone already in use by another member']); exit; }
        $fields[] = 'phone=?'; $params[] = $new_phone;
    }

    // Password change
    if ($new_pw) {
        if (!password_verify($current_pw, $cur_user['password'])) {
            echo json_encode(['error' => 'Current password is incorrect']); exit;
        }
        $fields[] = 'password=?'; $params[] = password_hash($new_pw, PASSWORD_DEFAULT);
    }

    if ($fields) {
        $params[] = $me;
        $db->prepare('UPDATE users SET ' . implode(',', $fields) . ' WHERE id=?')->execute($params);
    }

    if ($username) $_SESSION['username'] = $username;

    $stmt = $db->prepare("SELECT id,username,phone,bio,avatar_icon,avatar_path,status FROM users WHERE id=?");
    $stmt->execute([$me]);
    echo json_encode(['success' => true, 'user' => $stmt->fetch(PDO::FETCH_ASSOC)]); exit;
}

if ($action === 'delete_account') {
    $data = json_decode(file_get_contents('php://input'), true);
    $pw   = $data['password'] ?? '';

    $cur = $db->prepare("SELECT password FROM users WHERE id=?");
    $cur->execute([$me]);
    $u = $cur->fetch();

    if (!$u || !password_verify($pw, $u['password'])) {
        echo json_encode(['error' => 'Incorrect password']); exit;
    }

    // Delete all user data
    $db->prepare("DELETE FROM messages  WHERE sender_id=? OR receiver_id=?")->execute([$me,$me]);
    $db->prepare("DELETE FROM contacts  WHERE user_id=?   OR contact_id=?" )->execute([$me,$me]);
    $db->prepare("DELETE FROM calls     WHERE caller_id=? OR callee_id=?"  )->execute([$me,$me]);
    $db->prepare("DELETE FROM users     WHERE id=?")->execute([$me]);

    session_unset(); session_destroy();
    echo json_encode(['success' => true]); exit;
}

if ($action === 'get_profile') {
    $stmt = $db->prepare("SELECT id,username,phone,bio,avatar_icon,avatar_path,status FROM users WHERE id=?");
    $stmt->execute([$me]);
    echo json_encode($stmt->fetch(PDO::FETCH_ASSOC)); exit;
}

/* ─────────────────────────────── CONTACTS ──────────────────────────────── */

if ($action === 'get_contacts') {
    $stmt = $db->prepare("SELECT id,username,phone,status,avatar_icon,avatar_path,last_login,c.status AS contact_status
        FROM contacts c JOIN users u ON u.id = c.contact_id
        WHERE c.user_id=? AND c.status='accepted'");
    $stmt->execute([$me]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC)); exit;
}

if ($action === 'get_pending') {
    $stmt = $db->prepare("SELECT u.id,u.username,u.phone,u.avatar_icon,c.id AS contact_row_id
        FROM contacts c JOIN users u ON u.id = c.user_id
        WHERE c.contact_id=? AND c.status='pending'");
    $stmt->execute([$me]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC)); exit;
}

if ($action === 'search_users') {
    $q = '%' . trim($_GET['q'] ?? '') . '%';
    $stmt = $db->prepare("SELECT id,username,phone,avatar_icon,avatar_path,status,last_login FROM users WHERE (username LIKE ? OR phone LIKE ?) AND id!=? LIMIT 10");
    $stmt->execute([$q, $q, $me]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC)); exit;
}

if ($action === 'add_contact') {
    $data = json_decode(file_get_contents('php://input'), true);
    $cid  = (int)($data['contact_id'] ?? 0);
    if (!$cid) { echo json_encode(['error' => 'Invalid']); exit; }
    try {
        $db->prepare("INSERT OR IGNORE INTO contacts (user_id,contact_id,status) VALUES (?,?,'pending')")->execute([$me, $cid]);
        echo json_encode(['success' => true]);
    } catch(Exception $e) { echo json_encode(['error' => $e->getMessage()]); }
    exit;
}

if ($action === 'accept_contact') {
    $data = json_decode(file_get_contents('php://input'), true);
    $cid  = (int)($data['contact_id'] ?? 0);
    $db->prepare("UPDATE contacts SET status='accepted' WHERE user_id=? AND contact_id=?")->execute([$cid, $me]);
    $db->prepare("INSERT OR IGNORE INTO contacts (user_id,contact_id,status) VALUES (?,?,'accepted')")->execute([$me, $cid]);
    echo json_encode(['success' => true]); exit;
}

/* ─────────────────────────────── CALL SIGNALING ────────────────────────── */

if ($action === 'initiate_call') {
    $data    = json_decode(file_get_contents('php://input'), true);
    $callee  = (int)($data['callee_id'] ?? 0);
    $type    = $data['type'] ?? 'audio';
    $offer   = $data['offer'] ?? null;

    // End any stale calls
    $db->prepare("UPDATE calls SET status='ended' WHERE (caller_id=? OR callee_id=?) AND status IN ('ringing','active')")->execute([$me, $me]);

    $db->prepare("INSERT INTO calls (caller_id,callee_id,type,status,offer) VALUES (?,?,?,'ringing',?)")
       ->execute([$me, $callee, $type, json_encode($offer)]);

    echo json_encode(['success' => true, 'call_id' => $db->lastInsertId()]); exit;
}

if ($action === 'get_incoming_call') {
    $stmt = $db->prepare("SELECT c.*,u.username AS caller_name,u.avatar_icon FROM calls c
        JOIN users u ON u.id=c.caller_id
        WHERE c.callee_id=? AND c.status='ringing' ORDER BY c.created_at DESC LIMIT 1");
    $stmt->execute([$me]);
    $call = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($call ?: null); exit;
}

if ($action === 'get_call_state') {
    $call_id = (int)($_GET['call_id'] ?? 0);
    $stmt    = $db->prepare("SELECT * FROM calls WHERE id=?");
    $stmt->execute([$call_id]);
    $call = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($call) {
        $cands = $db->prepare("SELECT * FROM call_candidates WHERE call_id=? AND user_id!=?");
        $cands->execute([$call_id, $me]);
        $call['candidates'] = $cands->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode($call ?: null); exit;
}

if ($action === 'answer_call') {
    $data    = json_decode(file_get_contents('php://input'), true);
    $call_id = (int)($data['call_id'] ?? 0);
    $answer  = $data['answer'] ?? null;
    $db->prepare("UPDATE calls SET status='active', answer=? WHERE id=? AND callee_id=?")
       ->execute([json_encode($answer), $call_id, $me]);
    echo json_encode(['success' => true]); exit;
}

if ($action === 'send_candidate') {
    $data      = json_decode(file_get_contents('php://input'), true);
    $call_id   = (int)($data['call_id'] ?? 0);
    $candidate = $data['candidate'] ?? null;
    if ($call_id && $candidate) {
        $db->prepare("INSERT INTO call_candidates (call_id,user_id,candidate) VALUES (?,?,?)")
           ->execute([$call_id, $me, json_encode($candidate)]);
    }
    echo json_encode(['success' => true]); exit;
}

if ($action === 'end_call') {
    $data    = json_decode(file_get_contents('php://input'), true);
    $call_id = (int)($data['call_id'] ?? 0);
    $db->prepare("UPDATE calls SET status='ended' WHERE id=? AND (caller_id=? OR callee_id=?)")
       ->execute([$call_id, $me, $me]);
    echo json_encode(['success' => true]); exit;
}

echo json_encode(['error' => 'Invalid action']);
?>
