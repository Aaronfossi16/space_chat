<?php
// admin.php — Space Chat Admin Panel
session_start();

// ─── Admin credentials (change these!) ──────────────────────────────────────
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'SpaceChatAdmin2026!');

// Auth logic
$error = '';
if (isset($_POST['admin_logout'])) {
    unset($_SESSION['is_admin']); header('Location: admin.php'); exit;
}
if (isset($_POST['admin_login'])) {
    if ($_POST['a_user'] === ADMIN_USER && $_POST['a_pass'] === ADMIN_PASS) {
        $_SESSION['is_admin'] = true; header('Location: admin.php'); exit;
    } else { $error = 'Invalid credentials.'; }
}
$is_admin = $_SESSION['is_admin'] ?? false;

// DB actions (only when logged in)
$stats = [];
$users = [];
if ($is_admin) {
    require_once __DIR__ . '/includes/db.php';
    // $db is now available from db.php
    
    $db_file = __DIR__ . '/space_chat.sqlite';
    if (file_exists($db_file)) {
        // Migration is handled in db.php

        // Delete user
        if (isset($_POST['delete_user'])) {
            $uid = (int)$_POST['delete_user'];
            $db->prepare("DELETE FROM messages WHERE sender_id=? OR receiver_id=?")->execute([$uid,$uid]);
            $db->prepare("DELETE FROM contacts WHERE user_id=? OR contact_id=?")->execute([$uid,$uid]);
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            header('Location: admin.php?msg=deleted'); exit;
        }

        // Edit user
        if (isset($_POST['edit_user'])) {
            $uid      = (int)$_POST['edit_user'];
            $username = trim($_POST['edit_username'] ?? '');
            $status   = $_POST['edit_status'] ?? 'online';
            $new_pw   = $_POST['edit_password'] ?? '';
            $fields = []; $params = [];
            if ($username) { $fields[] = 'username=?'; $params[] = $username; }
            $fields[] = 'status=?'; $params[] = $status;
            if ($new_pw) { $fields[] = 'password=?'; $params[] = password_hash($new_pw, PASSWORD_DEFAULT); }
            if ($fields) {
                $params[] = $uid;
                $db->prepare('UPDATE users SET ' . implode(',', $fields) . ' WHERE id=?')->execute($params);
            }
            header('Location: admin.php?msg=updated'); exit;
        }

        // Delete all users
        if (isset($_POST['delete_all'])) {
            $db->exec("DELETE FROM messages"); $db->exec("DELETE FROM contacts");
            $db->exec("DELETE FROM users"); $db->exec("DELETE FROM calls");
            header('Location: admin.php'); exit;
        }

        // Export DB download
        if (isset($_GET['export'])) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="space_chat_backup_' . date('Ymd_His') . '.sqlite"');
            readfile($db_file); exit;
        }

        $stats['users']    = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $stats['messages'] = $db->query("SELECT COUNT(*) FROM messages")->fetchColumn();
        $stats['calls']    = $db->query("SELECT COUNT(*) FROM calls")->fetchColumn();
        $stats['db_size']  = round(filesize($db_file) / 1024, 1) . ' KB';
        $stats['online']   = $db->query("SELECT COUNT(*) FROM users WHERE status='online'")->fetchColumn();
        $users = $db->query("SELECT id,username,phone,status,avatar_icon,registered_at,last_login FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stats['info'] = 'Database not found. Open the app first to generate it.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Space Chat — Admin Panel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
<script src="https://unpkg.com/@phosphor-icons/web"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Outfit',sans-serif;background:#050510;color:#fff;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.admin-wrap{width:100%;max-width:960px}
.card{background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:16px;padding:30px;margin-bottom:20px;backdrop-filter:blur(20px)}
h1{font-size:2rem;background:linear-gradient(135deg,#00f0ff,#7000ff);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-bottom:6px}
h2{font-size:1.2rem;margin-bottom:20px;color:rgba(255,255,255,0.7)}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:15px;margin-bottom:25px}
.stat{background:rgba(0,240,255,0.06);border:1px solid rgba(0,240,255,0.15);border-radius:12px;padding:20px;text-align:center}
.stat-n{font-size:2rem;font-weight:700;color:#00f0ff}
.stat-l{font-size:0.8rem;color:rgba(255,255,255,0.5);text-transform:uppercase;margin-top:4px}
table{width:100%;border-collapse:collapse}
th{text-align:left;padding:12px 15px;font-size:0.8rem;text-transform:uppercase;color:rgba(255,255,255,0.4);border-bottom:1px solid rgba(255,255,255,0.06)}
td{padding:12px 15px;border-bottom:1px solid rgba(255,255,255,0.04);font-size:0.9rem;vertical-align:middle}
tr:hover td{background:rgba(255,255,255,0.02)}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.75rem}
.badge.online{background:rgba(0,255,136,0.15);color:#00ff88}
.badge.offline{background:rgba(255,255,255,0.06);color:rgba(255,255,255,0.4)}
input[type=text],input[type=password]{width:100%;padding:14px 18px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.12);border-radius:10px;color:#fff;font-family:'Outfit',sans-serif;font-size:1rem;margin-bottom:12px}
input:focus{outline:none;border-color:#00f0ff}
.btn{display:inline-flex;align-items:center;gap:8px;padding:12px 22px;border-radius:10px;border:none;font-family:'Outfit',sans-serif;font-size:0.9rem;font-weight:600;cursor:pointer;text-decoration:none;transition:all 0.2s}
.btn-primary{background:linear-gradient(135deg,#00f0ff,#7000ff);color:#fff}
.btn-danger{background:linear-gradient(135deg,#ff0055,#7000ff);color:#fff}
.btn-ghost{background:rgba(255,255,255,0.06);color:rgba(255,255,255,0.7);border:1px solid rgba(255,255,255,0.1)}
.btn-sm{padding:6px 14px;font-size:0.8rem}
.confirm-section{border:1px solid rgba(255,0,85,0.3);border-radius:12px;padding:20px;margin-top:20px;background:rgba(255,0,85,0.05)}
</style>
</head>
<body>
<div class="admin-wrap">

<?php if(!$is_admin): ?>
<div class="card" style="max-width:420px;margin:auto">
    <div style="text-align:center;margin-bottom:24px">
        <i class="ph ph-shield-check" style="font-size:3rem;color:#00f0ff;display:block;margin-bottom:10px"></i>
        <h1>Admin Access</h1>
        <h2>Space Chat Control Panel</h2>
    </div>
    <?php if($error): ?><div style="background:rgba(255,0,85,0.1);border:1px solid rgba(255,0,85,0.3);border-radius:8px;padding:12px;margin-bottom:15px;color:#ff0055"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="POST">
        <input type="text"     name="a_user" placeholder="Admin username" required>
        <input type="password" name="a_pass" placeholder="Admin password" required>
        <button class="btn btn-primary" type="submit" name="admin_login" style="width:100%">
            <i class="ph ph-sign-in"></i> Access Control Panel
        </button>
    </form>
</div>

<?php else: ?>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
    <div>
        <h1>⚡ Admin Panel</h1>
        <p style="color:rgba(255,255,255,0.5);font-size:0.9rem">Space Chat — Full Control</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="?export=1" class="btn btn-ghost btn-sm"><i class="ph ph-download"></i> Export DB</a>
        <a href="app.php" class="btn btn-ghost btn-sm"><i class="ph ph-arrow-left"></i> Back to App</a>
        <form method="POST" style="display:inline">
            <button class="btn btn-ghost btn-sm" name="admin_logout"><i class="ph ph-sign-out"></i> Logout</button>
        </form>
    </div>
</div>

<?php if(isset($stats['info'])): ?>
<div class="card"><p><?= $stats['info'] ?></p></div>
<?php else: ?>

<!-- Stats -->
<div class="stats">
    <div class="stat"><div class="stat-n"><?= $stats['users'] ?></div><div class="stat-l">Total Users</div></div>
    <div class="stat"><div class="stat-n" style="color:#00ff88"><?= $stats['online'] ?></div><div class="stat-l">Online Now</div></div>
    <div class="stat"><div class="stat-n"><?= $stats['messages'] ?></div><div class="stat-l">Messages</div></div>
    <div class="stat"><div class="stat-n"><?= $stats['calls'] ?></div><div class="stat-l">Calls</div></div>
    <div class="stat"><div class="stat-n"><?= $stats['db_size'] ?></div><div class="stat-l">DB Size</div></div>
</div>

<!-- Users table -->
<div class="card">
    <?php if(isset($_GET['msg'])): ?>
        <div style="background:rgba(0,255,136,0.1);border:1px solid rgba(0,255,136,0.3);border-radius:8px;padding:12px;margin-bottom:16px;color:#00ff88;">
            <?= $_GET['msg']==='deleted' ? '✓ User deleted successfully' : '✓ User updated — changes are live in the app!' ?>
        </div>
    <?php endif; ?>
    <h2 style="margin-bottom:20px"><i class="ph ph-users-three"></i> Registered Users</h2>
    <?php if(empty($users)): ?>
        <p style="color:rgba(255,255,255,0.4)">No users yet.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>#</th><th>User</th><th>Phone</th><th>Status</th><th>Registered</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($users as $u): ?>
        <tr>
            <td style="color:rgba(255,255,255,0.3)"><?= $u['id'] ?></td>
            <td><i class="ph ph-<?= htmlspecialchars($u['avatar_icon']) ?>" style="color:#00f0ff;margin-right:8px"></i><?= htmlspecialchars($u['username']) ?></td>
            <td style="color:rgba(255,255,255,0.6);font-family:monospace"><?= htmlspecialchars($u['phone']) ?></td>
            <td><span class="badge <?= $u['status'] ?>"><?= $u['status'] ?></span></td>
            <td style="color:rgba(255,255,255,0.4);font-size:0.8rem"><?= $u['registered_at'] ? date('d M Y', strtotime($u['registered_at'])) : '–' ?></td>
            <td style="color:rgba(255,255,255,0.4);font-size:0.8rem"><?= $u['last_login'] ? date('d M Y H:i', strtotime($u['last_login'])) : 'Never' ?></td>
            <td style="display:flex;gap:6px;flex-wrap:wrap;">
                <button class="btn btn-ghost btn-sm" onclick="toggleEdit(<?= $u['id'] ?>)"><i class="ph ph-pencil"></i> Edit</button>
                <form method="POST" onsubmit="return confirm('Delete <?= htmlspecialchars($u['username']) ?>? This is permanent.')" style="display:inline">
                    <input type="hidden" name="delete_user" value="<?= $u['id'] ?>">
                    <button class="btn btn-danger btn-sm"><i class="ph ph-trash"></i> Delete</button>
                </form>
            </td>
        </tr>
        <tr id="edit-row-<?= $u['id'] ?>" style="display:none;background:rgba(0,240,255,0.03);">
            <td colspan="7" style="padding:15px;">
                <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                    <input type="hidden" name="edit_user" value="<?= $u['id'] ?>">
                    <div style="flex:1;min-width:140px;">
                        <label style="font-size:0.75rem;color:rgba(255,255,255,0.4);display:block;margin-bottom:4px;">Username</label>
                        <input type="text" name="edit_username" value="<?= htmlspecialchars($u['username']) ?>" style="margin:0;padding:10px 14px;">
                    </div>
                    <div style="flex:1;min-width:120px;">
                        <label style="font-size:0.75rem;color:rgba(255,255,255,0.4);display:block;margin-bottom:4px;">Status</label>
                        <select name="edit_status" style="width:100%;padding:10px 14px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.12);border-radius:10px;color:#fff;font-family:'Outfit',sans-serif;">
                            <option value="online"  <?= $u['status']==='online'  ? 'selected':'' ?>>Online</option>
                            <option value="offline" <?= $u['status']==='offline' ? 'selected':'' ?>>Offline</option>
                        </select>
                    </div>
                    <div style="flex:1;min-width:160px;">
                        <label style="font-size:0.75rem;color:rgba(255,255,255,0.4);display:block;margin-bottom:4px;">New Password (optional)</label>
                        <input type="password" name="edit_password" placeholder="Leave blank to keep" style="margin:0;padding:10px 14px;">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm" style="padding:10px 18px;"><i class="ph ph-check"></i> Save Changes</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<script>
function toggleEdit(id) {
    const row = document.getElementById('edit-row-' + id);
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}
</script>

<!-- Danger Zone -->
<div class="card confirm-section">
    <h2 style="color:#ff0055"><i class="ph ph-warning"></i> Danger Zone</h2>
    <p style="color:rgba(255,255,255,0.5);margin-bottom:16px">These actions are irreversible. All user data, messages, and contacts will be permanently deleted.</p>
    <form method="POST" onsubmit="return confirm('DELETE ALL USERS AND DATA? This cannot be undone!')">
        <button class="btn btn-danger" name="delete_all"><i class="ph ph-trash"></i> Delete All Users & Reset Database</button>
    </form>
</div>

<?php endif; endif; ?>
</div>
</body>
</html>
