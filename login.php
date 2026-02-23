<?php
// ============================================================
//  BEMAK Real Estate — Login Page
// ============================================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

// Already logged in — redirect
if (!empty($_SESSION['user_id'])) {
    header('Location: /bemak/pages/dashboard.php');
    exit;
}

$error   = '';
$warning = '';

// ---- CHECK: are passwords set up? ----
try {
    $check = $pdo->query("SELECT password FROM users WHERE username='admin' LIMIT 1")->fetch();
    if ($check && ($check['password'] === 'NEEDS_SETUP' || !str_starts_with($check['password'], '$2y$'))) {
        $warning = 'Passwords have not been set up yet. Please <a href="/bemak/setup_passwords.php" style="color:#8a6000;font-weight:700;text-decoration:underline">run the setup script first</a>.';
    }
} catch (Exception $e) {
    $warning = 'Could not connect to the database. Please import database.sql and <a href="/bemak/setup_passwords.php">run setup</a>.';
}

// ---- PROCESS LOGIN ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($warning)) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Fetch user by username (case-insensitive)
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Username not found. Check spelling or contact your Administrator.';
        } elseif ($user['status'] !== 'active') {
            $error = 'Your account is inactive. Contact the Administrator.';
        } elseif ($user['password'] === 'NEEDS_SETUP' || !str_starts_with($user['password'], '$2y$')) {
            $error = 'Account passwords not set up. <a href="/bemak/setup_passwords.php">Run setup first &rarr;</a>';
        } elseif (!password_verify($password, $user['password'])) {
            $error = 'Incorrect password. Default password is <strong>admin123</strong> (run setup if not done).';
        } else {
            // SUCCESS — start session
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['role']      = $user['role'];

            // Update last login timestamp
            try {
                $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
                    ->execute([$user['id']]);
                logActivity($pdo, 'Logged in', 'Auth', 'Login: ' . $user['username']);
            } catch (Exception $e) { /* non-fatal */ }

            header('Location: /bemak/pages/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Bemak Real Estate Agency</title>
    <link rel="stylesheet" href="/bemak/assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0d2137 0%, #1a4060 50%, #0d2137 100%);
            padding: 20px;
        }
        .login-card {
            background: #fff;
            border-radius: 14px;
            padding: 40px 36px;
            width: 440px;
            max-width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,.3);
        }
        .login-brand {
            text-align: center;
            margin-bottom: 28px;
        }
        .brand-box {
            width: 68px; height: 68px;
            background: #c9a02c;
            border-radius: 16px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 34px;
            margin-bottom: 14px;
            box-shadow: 0 4px 16px rgba(201,160,44,.4);
        }
        .login-brand h2 { font-size: 20px; font-weight: 800; color: #0d2137; }
        .login-brand p  { font-size: 12px; color: #6c7a89; margin-top: 3px; }
        .demo-box {
            background: #f8fafc;
            border: 1px solid #dce1e9;
            border-radius: 8px;
            padding: 14px;
            margin-top: 20px;
        }
        .demo-box .title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; color: #6c7a89; margin-bottom: 8px; }
        .demo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; }
        .demo-btn {
            padding: 6px 10px; background: #fff;
            border: 1px solid #dce1e9; border-radius: 6px;
            font-size: 11px; cursor: pointer; font-family: inherit;
            color: #1a5276; font-weight: 600;
            transition: all .15s; text-align: left;
        }
        .demo-btn:hover { background: #1a5276; color: #fff; border-color: #1a5276; }
        .demo-btn span  { font-size: 10px; display: block; font-weight: 400; color: inherit; opacity: .75; }
        .error-box  { background: #fdf3f2; border: 1px solid #f5b7b1; border-left: 4px solid #e74c3c; border-radius: 8px; padding: 11px 14px; font-size: 13px; color: #922b21; margin-bottom: 16px; }
        .warn-box   { background: #fef9e7; border: 1px solid #f9e79f; border-left: 4px solid #f39c12; border-radius: 8px; padding: 11px 14px; font-size: 13px; color: #7d6608; margin-bottom: 16px; }
        .setup-link { display: block; text-align: center; margin-top: 14px; font-size: 12px; color: #6c7a89; }
        .setup-link a { color: #1a5276; font-weight: 600; }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-brand">
        <div class="brand-box">🏢</div>
        <h2>Bemak Real Estate Agency</h2>
        <p>Property Management System</p>
    </div>

    <?php if ($warning): ?>
    <div class="warn-box">⚠️ <?= $warning ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="error-box">❌ <?= $error ?></div>
    <?php endif; ?>

    <form method="POST" action="" autocomplete="off">
        <div class="form-group mb-2">
            <label>Username <span class="req">*</span></label>
            <input
                type="text"
                name="username"
                class="form-control"
                placeholder="Enter your username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                required
                autofocus
                autocomplete="username"
            >
        </div>

        <div class="form-group mb-3">
            <label>Password <span class="req">*</span></label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
            >
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg" <?= $warning ? 'disabled title="Run setup first"' : '' ?>>
            🔐 Sign In
        </button>
    </form>

    <!-- QUICK LOGIN DEMO BUTTONS -->
    <div class="demo-box">
        <div class="title">Quick Demo Login (click to fill)</div>
        <div class="demo-grid">
            <button class="demo-btn" onclick="fill('admin','admin123')">admin <span>Administrator</span></button>
            <button class="demo-btn" onclick="fill('clerk1','admin123')">clerk1 <span>Clerk</span></button>
            <button class="demo-btn" onclick="fill('finance1','admin123')">finance1 <span>Finance Officer</span></button>
            <button class="demo-btn" onclick="fill('super1','admin123')">super1 <span>Supervisor</span></button>
            <button class="demo-btn" onclick="fill('tenant1','admin123')">tenant1 <span>Tenant</span></button>
        </div>
        <div style="margin-top:8px;font-size:11px;color:#6c7a89;text-align:center">All passwords: <strong>admin123</strong></div>
    </div>

    <div class="setup-link">
        First time? &nbsp;<a href="/bemak/setup_passwords.php">⚙️ Run Setup Script</a>
    </div>

    <p style="text-align:center;font-size:11px;color:#aab;margin-top:18px">
        Bemak Real Estate Agency &copy; <?= date('Y') ?> &nbsp;|&nbsp; Meru National Polytechnic
    </p>
</div>

<script>
function fill(user, pass) {
    document.querySelector('input[name="username"]').value = user;
    document.querySelector('input[name="password"]').value = pass;
    document.querySelector('input[name="username"]').focus();
}
</script>

</body>
</html>
