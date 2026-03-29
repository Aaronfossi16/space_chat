<?php
require_once 'includes/header.php';
require_once 'includes/db.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) { header('Location: app.php'); exit; }

$error   = '';
$success = '';
$tab     = $_GET['tab'] ?? 'register'; // 'login' or 'register'

// ─── LOGIN ────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_login'])) {
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $db->prepare("SELECT * FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $db->prepare("UPDATE users SET status='online', last_login=CURRENT_TIMESTAMP WHERE id=?")->execute([$user['id']]);
        header('Location: app.php'); exit;
    } else {
        $error = 'Incorrect phone number or password.';
        $tab   = 'login';
    }
}

// ─── REGISTER ─────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_register'])) {
    $username  = trim($_POST['username'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $tab       = 'register';

    if (!$username || !$phone || !$password) {
        $error = 'All fields are required.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $chk = $db->prepare("SELECT id FROM users WHERE phone=?");
        $chk->execute([$phone]);
        if ($chk->fetch()) {
            $error = 'That phone number is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (username,phone,password) VALUES (?,?,?)")
               ->execute([$username, $phone, $hash]);
            $uid = $db->lastInsertId();
            $_SESSION['user_id']  = $uid;
            $_SESSION['username'] = $username;
            header('Location: app.php'); exit;
        }
    }
}
?>

<div class="app-container login-wrapper">
    <div class="login-panel glass-panel" style="max-width:420px;">

        <div class="logo-icon"><i class="ph ph-planet"></i></div>
        <h1 class="text-gradient">Space Chat</h1>
        <p class="muted">Secure · Real-Time · Encrypted</p>

        <!-- ─ Tabs ─────────────────────────────────────────────── -->
        <div class="auth-tabs" style="display:flex;border-radius:var(--radius-pill);background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);padding:4px;gap:4px;margin:24px 0 20px;">
            <a href="?tab=login"
               class="auth-tab <?= $tab==='login' ? 'active' : '' ?>"
               style="flex:1;text-align:center;padding:10px;border-radius:var(--radius-pill);text-decoration:none;font-weight:600;font-size:0.9rem;
                      color:<?= $tab==='login' ? 'var(--bg-dark)' : 'var(--text-muted)' ?>;
                      background:<?= $tab==='login' ? 'var(--primary)' : 'transparent' ?>;
                      transition:all 0.3s;">
                <i class="ph ph-sign-in"></i> Login
            </a>
            <a href="?tab=register"
               class="auth-tab <?= $tab==='register' ? 'active' : '' ?>"
               style="flex:1;text-align:center;padding:10px;border-radius:var(--radius-pill);text-decoration:none;font-weight:600;font-size:0.9rem;
                      color:<?= $tab==='register' ? 'var(--bg-dark)' : 'var(--text-muted)' ?>;
                      background:<?= $tab==='register' ? 'var(--primary)' : 'transparent' ?>;
                      transition:all 0.3s;">
                <i class="ph ph-user-plus"></i> Sign Up
            </a>
        </div>

        <?php if($error): ?>
            <div style="background:rgba(255,0,85,0.1);border:1px solid rgba(255,0,85,0.4);border-radius:var(--radius-sm);padding:12px;margin-bottom:16px;color:#ff4477;font-size:0.9rem;text-align:center;">
                <i class="ph ph-warning"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- ─ LOGIN FORM ──────────────────────────────────────── -->
        <?php if($tab === 'login'): ?>
        <form method="POST" class="login-form">
            <input type="hidden" name="do_login" value="1">
            <div class="input-group">
                <i class="ph ph-phone"></i>
                <input type="tel" name="phone" placeholder="Phone Number" required autofocus>
            </div>
            <div class="input-group">
                <i class="ph ph-lock-key"></i>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn btn-primary login-btn" style="width:100%;margin-top:8px;">
                <i class="ph ph-sign-in"></i> Login
            </button>
        </form>
        <p class="muted" style="text-align:center;font-size:0.85rem;margin-top:16px;">
            No account yet? <a href="?tab=register" style="color:var(--primary);font-weight:600;">Sign Up</a>
        </p>

        <!-- ─ REGISTER FORM ──────────────────────────────────── -->
        <?php else: ?>
        <form method="POST" class="login-form">
            <input type="hidden" name="do_register" value="1">
            <div class="input-group">
                <i class="ph ph-user"></i>
                <input type="text" name="username" placeholder="Display Name" required autofocus>
            </div>
            <div class="input-group">
                <i class="ph ph-phone"></i>
                <input type="tel" name="phone" placeholder="Phone Number" required>
            </div>

            <div class="input-group">
                <i class="ph ph-lock-key"></i>
                <input type="password" name="password" placeholder="Password (min 6 chars)" required>
            </div>
            <div class="input-group">
                <i class="ph ph-lock-key"></i>
                <input type="password" name="password2" placeholder="Confirm Password" required>
            </div>
            <button type="submit" class="btn btn-primary login-btn" style="width:100%;margin-top:8px;">
                <i class="ph ph-user-plus"></i> Create Account
            </button>
        </form>
        <p class="muted" style="text-align:center;font-size:0.85rem;margin-top:16px;">
            Already registered? <a href="?tab=login" style="color:var(--primary);font-weight:600;">Login</a>
        </p>
        <?php endif; ?>

    <hr style="border:none; border-top:1px solid var(--glass-border); margin: 24px 0 16px;">
    <div style="text-align:center;">
        <a href="admin.php" class="btn btn-ghost" style="font-size:0.8rem; padding:8px 16px; border:1px solid var(--glass-border);">
            <i class="ph ph-shield-check"></i> Admin Portal
        </a>
    </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
