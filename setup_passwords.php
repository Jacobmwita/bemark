<?php
// ============================================================
//  BEMAK - First-Time Setup & Password Initializer
//  Visit: http://localhost/bemak/setup_passwords.php
//  This sets ALL user passwords to: admin123
//  Run this ONCE after importing database.sql
// ============================================================
require_once __DIR__ . '/config/db.php';

$done    = false;
$errors  = [];
$results = [];

if (isset($_POST['run_setup'])) {
    $password = 'admin123';
    $hash     = password_hash($password, PASSWORD_BCRYPT);

    $accounts = [
        ['admin',    'System Administrator', 'admin@bemak.co.ke',      'admin'],
        ['clerk1',   'Jane Clerk',           'clerk@bemak.co.ke',      'clerk'],
        ['finance1', 'Tom Finance',          'finance@bemak.co.ke',    'finance'],
        ['super1',   'Sue Supervisor',       'supervisor@bemak.co.ke', 'supervisor'],
        ['tenant1',  'Brian Tenant',         'tenant@bemak.co.ke',     'tenant'],
    ];

    foreach ($accounts as $acc) {
        try {
            // Try update first (user already exists)
            $stmt = $pdo->prepare("UPDATE users SET password=?, full_name=?, email=?, role=?, status='active' WHERE username=?");
            $stmt->execute([$hash, $acc[1], $acc[2], $acc[3], $acc[0]]);

            if ($stmt->rowCount() === 0) {
                // User does not exist — insert fresh
                $pdo->prepare("INSERT INTO users (full_name, username, email, password, role, status) VALUES (?,?,?,?,?,'active')")->execute([
                    $acc[1], $acc[0], $acc[2], $hash, $acc[3]
                ]);
            }
            $results[] = $acc[0];
        } catch (PDOException $e) {
            $errors[] = $acc[0] . ': ' . $e->getMessage();
        }
    }
    $done = empty($errors);
}

// Check DB status
$db_ok    = false;
$table_ok = false;
$cnt      = 0;
try {
    $pdo->query("SELECT 1");
    $db_ok = true;
    $cnt   = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $table_ok = true;
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bemak — First-Time Setup</title>
    <link rel="stylesheet" href="/bemak/assets/css/style.css">
    <style>
        body { background: linear-gradient(135deg,#0d2137 0%,#1a3d5e 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; }
        .setup-card { background:#fff; border-radius:14px; padding:36px; width:520px; max-width:100%; box-shadow:0 20px 60px rgba(0,0,0,.3); }
        .logo-area { text-align:center; margin-bottom:24px; }
        .logo-area .ico { font-size:52px; display:block; margin-bottom:10px; }
        .logo-area h2 { font-size:20px; font-weight:800; color:#0d2137; }
        .logo-area p  { font-size:12px; color:#6c7a89; margin-top:3px; }
        .chk { display:flex; align-items:center; gap:10px; padding:10px 14px; border-radius:8px; margin-bottom:8px; font-size:13px; }
        .chk.ok  { background:#eafaf1; color:#1a6b3a; border:1px solid #a9dfbf; }
        .chk.bad { background:#fdf3f2; color:#922b21; border:1px solid #f5b7b1; }
        .acct-tbl { width:100%; border-collapse:collapse; font-size:13px; margin:14px 0; }
        .acct-tbl th { background:#f0f4f8; padding:9px 12px; text-align:left; font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:#3d5166; }
        .acct-tbl td { padding:9px 12px; border-top:1px solid #eee; }
        .success-box { background:#eafaf1; border:1px solid #a9dfbf; border-radius:10px; padding:18px; text-align:center; margin:16px 0; }
        .success-box h3 { color:#1a6b3a; font-size:20px; margin-bottom:4px; }
        .success-box p { color:#1e8449; font-size:13px; }
    </style>
</head>
<body>
<div class="setup-card">
    <div class="logo-area">
        <span class="ico">🏢</span>
        <h2>Bemak Real Estate Agency</h2>
        <p>Management System — First-Time Setup</p>
    </div>

    <!-- STATUS CHECKS -->
    <div class="chk <?= $db_ok ? 'ok' : 'bad' ?>">
        <?= $db_ok ? '✅' : '❌' ?>
        <span>Database: <strong><?= $db_ok ? 'Connected to bemak_db' : 'Connection FAILED — check config/db.php' ?></strong></span>
    </div>
    <div class="chk <?= $table_ok ? 'ok' : 'bad' ?>">
        <?= $table_ok ? '✅' : '❌' ?>
        <span>Users Table: <strong><?= $table_ok ? "$cnt user record(s) found" : 'Table MISSING — import database.sql first' ?></strong></span>
    </div>

    <?php if (!$db_ok || !$table_ok): ?>
        <div class="alert alert-danger" style="margin-top:16px">
            <strong>Cannot continue. Fix these issues first:</strong><br><br>
            <?php if (!$db_ok): ?>
            1. Open XAMPP → Start <strong>MySQL</strong><br>
            2. Edit <code>bemak/config/db.php</code> — set correct DB_USER and DB_PASS<br>
            3. Go to <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a> → Import <code>database.sql</code>
            <?php else: ?>
            The <strong>users</strong> table is missing. Please:<br>
            → Go to <a href="http://localhost/phpmyadmin" target="_blank">phpMyAdmin</a><br>
            → Select <strong>bemak_db</strong> → Click <strong>Import</strong> → Choose <code>database.sql</code> → Click <strong>Go</strong>
            <?php endif; ?>
        </div>

    <?php elseif ($done): ?>
        <div class="success-box">
            <h3>✅ Setup Complete!</h3>
            <p>All passwords have been set to <strong>admin123</strong></p>
        </div>

        <table class="acct-tbl">
            <thead><tr><th>Username</th><th>Role</th><th>Password</th><th>Status</th></tr></thead>
            <tbody>
            <?php
            $labels = ['admin'=>'Administrator','clerk1'=>'Clerk','finance1'=>'Finance Officer','super1'=>'Supervisor','tenant1'=>'Tenant'];
            foreach ($results as $u): ?>
            <tr>
                <td><strong><?= htmlspecialchars($u) ?></strong></td>
                <td><?= $labels[$u] ?? $u ?></td>
                <td><code style="background:#eafaf1;padding:2px 8px;border-radius:4px;color:#1a6b3a;font-weight:700">admin123</code></td>
                <td><span class="badge badge-success">✅ Ready</span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($errors): ?>
        <div class="alert alert-warning">⚠️ Some issues occurred:<br><?php foreach($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
        <?php endif; ?>

        <a href="/bemak/login.php" class="btn btn-primary btn-block btn-lg" style="margin-top:16px;display:flex;align-items:center;justify-content:center;gap:8px">
            🔐 Go to Login Page
        </a>

        <div class="alert alert-warning" style="margin-top:14px;font-size:12px">
            ⚠️ <strong>Security:</strong> After confirming login works, delete <code>setup_passwords.php</code> from your server.
        </div>

    <?php else: ?>
        <div style="background:#f8fafc;border:1px solid #dce1e9;border-radius:8px;padding:16px;margin:16px 0;font-size:13px">
            <strong>This setup will:</strong>
            <ul style="margin:8px 0 0 18px;line-height:2.2">
                <li>Create or reset all <strong>5 system user accounts</strong></li>
                <li>Set all passwords to: <code style="background:#e8f4fd;padding:2px 8px;border-radius:4px;font-weight:700">admin123</code></li>
                <li>Use PHP's secure <code>password_hash()</code> (bcrypt)</li>
            </ul>
        </div>

        <?php if ($errors): ?>
        <div class="alert alert-danger">❌ Previous attempt had errors:<br><?php foreach($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <button type="submit" name="run_setup" value="1" class="btn btn-primary btn-block btn-lg" style="display:flex;align-items:center;justify-content:center;gap:8px">
                ⚙️ Run Setup — Set All Passwords to admin123
            </button>
        </form>

        <div class="alert alert-info" style="margin-top:12px;font-size:12px">
            ℹ️ You can safely re-run this page anytime to reset all passwords back to <strong>admin123</strong>.
        </div>
    <?php endif; ?>
</div>
</body>
</html>
