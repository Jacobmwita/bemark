<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
requireRole(['admin']);
define('PAGE_TITLE', 'User Management');
define('PAGE_ICON', '⚙️');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $pass = trim($_POST['password'] ?? '');
        if (strlen($pass) < 6) { setFlash('error', 'Password must be at least 6 characters.'); header('Location: /bemak/pages/users.php'); exit; }
        try {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO users (full_name,username,email,password,role,status) VALUES (?,?,?,?,?,?)")->execute([
                trim($_POST['full_name']),
                trim($_POST['username']),
                trim($_POST['email']),
                $hash,
                $_POST['role'],
                'active'
            ]);
            setFlash('success', "User '{$_POST['username']}' created successfully.");
        } catch (PDOException $e) {
            setFlash('error', 'Username or email already exists.');
        }
        header('Location: /bemak/pages/users.php'); exit;
    }

    if ($action === 'toggle') {
        $id = (int)$_POST['user_id'];
        if ($id === currentUser()['id']) { setFlash('error', 'You cannot disable your own account.'); header('Location: /bemak/pages/users.php'); exit; }
        $pdo->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$id]);
        setFlash('success', 'User status updated.');
        header('Location: /bemak/pages/users.php'); exit;
    }

    if ($action === 'reset_password') {
        $id = (int)$_POST['user_id'];
        $pass = trim($_POST['new_password'] ?? '');
        if (strlen($pass) < 6) { setFlash('error', 'Password must be at least 6 characters.'); header('Location: /bemak/pages/users.php'); exit; }
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($pass, PASSWORD_BCRYPT), $id]);
        setFlash('success', 'Password reset successfully.');
        header('Location: /bemak/pages/users.php'); exit;
    }

    if ($action === 'delete') {
        $id = (int)$_POST['user_id'];
        if ($id === currentUser()['id']) { setFlash('error', 'Cannot delete your own account.'); header('Location: /bemak/pages/users.php'); exit; }
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        setFlash('success', 'User deleted.');
        header('Location: /bemak/pages/users.php'); exit;
    }
}

$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM activity_log a WHERE a.user_id=u.id) as log_count FROM users u ORDER BY u.role, u.full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar"><span class="ico">🔍</span><input type="text" placeholder="Search users…" data-search-table="users-table"></div>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addUserModal')">+ Add User</button>
</div>

<div class="card">
    <div class="card-header"><h3>System Users (<?= count($users) ?>)</h3></div>
    <div class="table-responsive">
        <table class="data-table" id="users-table">
            <thead><tr><th>Full Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Activity</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u):
                $roleCls = ['admin'=>'danger','clerk'=>'info','finance'=>'success','supervisor'=>'warning','tenant'=>'secondary'];
                $rc = $roleCls[$u['role']] ?? 'secondary';
            ?>
            <tr>
                <td class="fw-bold"><?= h($u['full_name']) ?></td>
                <td><?= h($u['username']) ?></td>
                <td><?= h($u['email']) ?></td>
                <td><span class="badge badge-<?= $rc ?>"><?= roleLabel($u['role']) ?></span></td>
                <td><span class="badge badge-<?= $u['status']==='active'?'success':'secondary' ?>"><?= ucfirst($u['status']) ?></span></td>
                <td><?= $u['last_login'] ? h(substr($u['last_login'],0,16)) : '<span class="text-muted">Never</span>' ?></td>
                <td><span class="badge badge-primary"><?= $u['log_count'] ?> actions</span></td>
                <td style="white-space:nowrap">
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-<?= $u['status']==='active'?'warning':'success' ?> btn-sm btn-icon" title="<?= $u['status']==='active'?'Disable':'Enable' ?>" <?= $u['id']==currentUser()['id']?'disabled':'' ?>><?= $u['status']==='active'?'🔒':'🔓' ?></button>
                    </form>
                    <button class="btn btn-info btn-sm btn-icon" onclick="resetPassModal(<?= $u['id'] ?>, '<?= h($u['username']) ?>')" title="Reset Password">🔑</button>
                    <?php if ($u['id'] !== currentUser()['id']): ?>
                    <form method="POST" style="display:inline" id="del-u-<?= $u['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete user <?= h($u['username']) ?>?','del-u-<?= $u['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD USER MODAL -->
<div class="modal-overlay" id="addUserModal">
    <div class="modal-box">
        <div class="modal-header"><h4>⚙️ Add System User</h4><button class="modal-close" onclick="closeModal('addUserModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
            <div class="form-row col-2">
                <div class="form-group"><label>Full Name <span class="req">*</span></label><input name="full_name" class="form-control" required></div>
                <div class="form-group"><label>Username <span class="req">*</span></label><input name="username" class="form-control" required></div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Email <span class="req">*</span></label><input name="email" class="form-control" type="email" required></div>
                <div class="form-group"><label>Role <span class="req">*</span></label>
                    <select name="role" class="form-control" required>
                        <?php foreach (['admin'=>'Administrator','clerk'=>'Clerk','finance'=>'Finance Officer','supervisor'=>'Supervisor','tenant'=>'Tenant'] as $v=>$l): ?>
                        <option value="<?= $v ?>"><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Password <span class="req">*</span></label><input name="password" class="form-control" type="password" required minlength="6"></div>
                <div class="form-group"><label>Confirm Password</label><input class="form-control" type="password" oninput="this.setCustomValidity(this.value !== document.querySelector('input[name=password]').value ? 'Passwords do not match' : '')"></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Create User</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>

<!-- RESET PASSWORD MODAL -->
<div class="modal-overlay" id="resetPassModal">
    <div class="modal-box modal-sm">
        <div class="modal-header"><h4>🔑 Reset Password</h4><button class="modal-close" onclick="closeModal('resetPassModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="user_id" id="rp_user_id">
        <div class="modal-body">
            <p style="font-size:13px;margin-bottom:14px">Resetting password for: <strong id="rp_username"></strong></p>
            <div class="form-group"><label>New Password <span class="req">*</span></label><input name="new_password" class="form-control" type="password" required minlength="6"></div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-warning">🔑 Reset Password</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('resetPassModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>

<script>
function resetPassModal(id, username) {
    document.getElementById('rp_user_id').value = id;
    document.getElementById('rp_username').textContent = username;
    openModal('resetPassModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
