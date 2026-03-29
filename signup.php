<?php
require_once 'includes/header.php';

// If already logged in, go to app
if (isset($_SESSION['user_id'])) {
    header('Location: app.php');
    exit;
}

// DB session setup when form submitted
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/db.php';
    $phone = $_POST['phone'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
    
    try {
        $stmt = $db->prepare("INSERT INTO users (username, phone, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $phone, $password]);
        
        $_SESSION['user_id'] = $db->lastInsertId();
        $_SESSION['username'] = $username;
        header('Location: app.php');
        exit;
    } catch(PDOException $e) {
        $error = "Registration failed. Comm link might already exist.";
    }
}
?>

<div class="app-container login-wrapper">
    <div class="login-panel glass-panel">
        <div class="logo-icon" style="color: var(--secondary); background: linear-gradient(135deg, var(--secondary), var(--accent)); background-clip: text; -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
            <i class="ph ph-user-plus"></i>
        </div>
        <h1 class="text-gradient">Join Fleet</h1>
        <p class="muted">Initialize your spatial matrix profile</p>

        <?php if($error): ?>
            <p style="color: #ff0055; margin-top: 10px; font-size: 0.9rem; text-align: center;"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <div class="input-group">
                <i class="ph ph-phone"></i>
                <input type="tel" name="phone" placeholder="Comm Link (Phone Number)" required autofocus>
            </div>
            <div class="input-group">
                <i class="ph ph-user"></i>
                <input type="text" name="username" placeholder="Choose a Codename" required>
            </div>
            <div class="input-group">
                <i class="ph ph-lock-key"></i>
                <input type="password" name="password" placeholder="Create Passcode" required>
            </div>
            <button type="submit" class="btn btn-primary login-btn">Initialize Connection</button>
        </form>
        
        <div style="margin-top: 20px;">
            <p class="muted" style="font-size: 0.9rem;">Already have access? <a href="index.php" style="color: var(--primary); text-decoration: none; font-weight: 500;">Login here</a></p>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
