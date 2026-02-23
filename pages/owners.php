<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
requireRole(['admin','clerk','supervisor']);
define('PAGE_TITLE', 'Property Owners');
define('PAGE_ICON', '👤');

// ---- HANDLE ACTIONS ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'add') {
        requireRole(['admin','clerk']);
        $code = nextCode($pdo, 'property_owners', 'owner_code', 'O');
        $stmt = $pdo->prepare("INSERT INTO property_owners (owner_code,full_name,national_id,phone,email,citizenship,marital_status,address,created_by) VALUES (?,?,?,?,?,?,?,?,?)");
        try {
            $stmt->execute([
                $code,
                trim($_POST['full_name']),
                trim($_POST['national_id']),
                trim($_POST['phone']),
                trim($_POST['email'] ?? ''),
                trim($_POST['citizenship'] ?? 'Kenyan'),
                $_POST['marital_status'],
                trim($_POST['address'] ?? ''),
                currentUser()['id']
            ]);
            setFlash('success', "Owner $code ({$_POST['full_name']}) registered successfully.");
        } catch (PDOException $e) {
            setFlash('error', 'National ID or details already exist for another owner.');
        }
        header('Location: /bemak/pages/owners.php'); exit;
    }
    if ($_POST['action'] === 'delete') {
        requireRole(['admin']);
        $id = (int)$_POST['owner_id'];
        $check = $pdo->prepare("SELECT COUNT(*) FROM properties WHERE owner_id=?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            setFlash('error', 'Cannot delete owner with registered properties.');
        } else {
            $pdo->prepare("DELETE FROM property_owners WHERE id=?")->execute([$id]);
            setFlash('success', 'Owner record deleted.');
        }
        header('Location: /bemak/pages/owners.php'); exit;
    }
}

$owners = $pdo->query("SELECT po.*, COUNT(p.id) as prop_count FROM property_owners po LEFT JOIN properties p ON po.id=p.owner_id GROUP BY po.id ORDER BY po.id DESC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar">
        <span class="ico">🔍</span>
        <input type="text" placeholder="Search owners…" data-search-table="owners-table">
    </div>
    <?php if (hasRole(['admin','clerk'])): ?>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addOwnerModal')">+ Register Owner</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h3>Property Owners (<?= count($owners) ?>)</h3></div>
    <div class="table-responsive">
        <table class="data-table" id="owners-table">
            <thead>
                <tr><th>Code</th><th>Full Name</th><th>National ID</th><th>Phone</th><th>Email</th><th>Citizenship</th><th>Marital</th><th>Properties</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($owners as $o): ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($o['owner_code']) ?></td>
                <td><?= h($o['full_name']) ?></td>
                <td><?= h($o['national_id']) ?></td>
                <td><?= h($o['phone']) ?></td>
                <td><?= h($o['email'] ?? '—') ?></td>
                <td><?= h($o['citizenship']) ?></td>
                <td><?= h($o['marital_status']) ?></td>
                <td><span class="badge badge-primary"><?= $o['prop_count'] ?></span></td>
                <td>
                    <button class="btn btn-info btn-sm btn-icon" onclick="viewOwner(<?= htmlspecialchars(json_encode($o), ENT_QUOTES) ?>)" title="View">👁</button>
                    <?php if (isRole('admin')): ?>
                    <form method="POST" style="display:inline" id="del-o-<?= $o['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="owner_id" value="<?= $o['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete owner <?= h($o['full_name']) ?>?','del-o-<?= $o['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$owners): ?><tr><td colspan="9" class="no-data">No property owners registered yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD OWNER MODAL -->
<?php if (hasRole(['admin','clerk'])): ?>
<div class="modal-overlay" id="addOwnerModal">
    <div class="modal-box">
        <div class="modal-header">
            <h4>👤 Register Property Owner</h4>
            <button class="modal-close" onclick="closeModal('addOwnerModal')">✕</button>
        </div>
        <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
            <div class="form-row col-2">
                <div class="form-group"><label>Full Name <span class="req">*</span></label><input name="full_name" class="form-control" required></div>
                <div class="form-group"><label>National ID No. <span class="req">*</span></label><input name="national_id" class="form-control" required></div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Phone Number <span class="req">*</span></label><input name="phone" class="form-control" type="tel" required></div>
                <div class="form-group"><label>Email Address</label><input name="email" class="form-control" type="email"></div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Citizenship</label><input name="citizenship" class="form-control" value="Kenyan"></div>
                <div class="form-group"><label>Marital Status</label>
                    <select name="marital_status" class="form-control">
                        <?php foreach (['Single','Married','Divorced','Widowed'] as $m): ?><option><?= $m ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Physical Address</label><textarea name="address" class="form-control" placeholder="Street, Town, County"></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Register Owner</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addOwnerModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- VIEW OWNER MODAL -->
<div class="modal-overlay" id="viewOwnerModal">
    <div class="modal-box">
        <div class="modal-header"><h4>👤 Owner Details</h4><button class="modal-close" onclick="closeModal('viewOwnerModal')">✕</button></div>
        <div class="modal-body" id="viewOwnerContent"></div>
    </div>
</div>

<script>
function viewOwner(o) {
    document.getElementById('viewOwnerContent').innerHTML =
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px">' +
        '<div><span class="text-muted">Code</span><br><strong class="text-primary">' + o.owner_code + '</strong></div>' +
        '<div><span class="text-muted">Full Name</span><br><strong>' + o.full_name + '</strong></div>' +
        '<div><span class="text-muted">National ID</span><br><strong>' + o.national_id + '</strong></div>' +
        '<div><span class="text-muted">Phone</span><br><strong>' + o.phone + '</strong></div>' +
        '<div><span class="text-muted">Email</span><br><strong>' + (o.email||'—') + '</strong></div>' +
        '<div><span class="text-muted">Citizenship</span><br><strong>' + o.citizenship + '</strong></div>' +
        '<div><span class="text-muted">Marital Status</span><br><strong>' + (o.marital_status||'—') + '</strong></div>' +
        '<div><span class="text-muted">Properties</span><br><strong>' + o.prop_count + '</strong></div>' +
        '<div style="grid-column:1/-1"><span class="text-muted">Address</span><br>' + (o.address||'—') + '</div>' +
        '</div>';
    openModal('viewOwnerModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
