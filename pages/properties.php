<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
define('PAGE_TITLE', 'Properties');
define('PAGE_ICON', '🏠');
$role = currentUser()['role'];

// ---- HANDLE ACTIONS ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['admin','clerk','finance','supervisor']);

    if (isset($_POST['action'])) {
        // ADD PROPERTY
        if ($_POST['action'] === 'add') {
            requireRole(['admin','clerk']);
            $code = nextCode($pdo, 'properties', 'prop_code', 'P');
            $stmt = $pdo->prepare("INSERT INTO properties (prop_code,owner_id,property_type,location,size_desc,monthly_rent,bedrooms,title_deed,status,description,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $code,
                (int)$_POST['owner_id'],
                $_POST['property_type'],
                trim($_POST['location']),
                trim($_POST['size_desc']),
                (float)str_replace(',','',$_POST['monthly_rent']),
                (int)($_POST['bedrooms'] ?? 0),
                trim($_POST['title_deed'] ?? ''),
                $_POST['status'],
                trim($_POST['description'] ?? ''),
                currentUser()['id']
            ]);
            logActivity($pdo, 'Added property', 'Properties', "Code: $code");
            setFlash('success', "Property $code added successfully.");
            header('Location: /bemak/pages/properties.php'); exit;
        }
        // DELETE PROPERTY
        if ($_POST['action'] === 'delete') {
            requireRole(['admin']);
            $id = (int)$_POST['prop_id'];
            // Check no active tenants
            $check = $pdo->prepare("SELECT COUNT(*) FROM tenants WHERE property_id=? AND status='Active'");
            $check->execute([$id]);
            if ($check->fetchColumn() > 0) {
                setFlash('error', 'Cannot delete property with active tenants.');
            } else {
                $pdo->prepare("DELETE FROM properties WHERE id=?")->execute([$id]);
                setFlash('success', 'Property deleted.');
            }
            header('Location: /bemak/pages/properties.php'); exit;
        }
        // UPDATE STATUS
        if ($_POST['action'] === 'update_status') {
            requireRole(['admin','supervisor']);
            $pdo->prepare("UPDATE properties SET status=? WHERE id=?")->execute([$_POST['new_status'], (int)$_POST['prop_id']]);
            setFlash('success', 'Property status updated.');
            header('Location: /bemak/pages/properties.php'); exit;
        }
    }
}

// ---- FETCH DATA ----
$owners = $pdo->query("SELECT id, full_name, owner_code FROM property_owners ORDER BY full_name")->fetchAll();
$filter_status = $_GET['status'] ?? '';
$where = '';
if ($filter_status) $where = "WHERE p.status = " . $pdo->quote($filter_status);
if ($role === 'tenant') {
    $tid = currentUser()['id'];
    $where = "WHERE t.user_id = $tid";
    $properties = $pdo->query("SELECT p.*, po.full_name as owner_name, t.full_name as tenant_name FROM properties p LEFT JOIN property_owners po ON p.owner_id=po.id LEFT JOIN tenants t ON p.id=t.property_id AND t.status='Active' WHERE t.user_id=$tid ORDER BY p.id DESC")->fetchAll();
} else {
    $properties = $pdo->query("SELECT p.*, po.full_name as owner_name, t.full_name as tenant_name FROM properties p LEFT JOIN property_owners po ON p.owner_id=po.id LEFT JOIN tenants t ON p.id=t.property_id AND t.status='Active' $where ORDER BY p.id DESC")->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar">
        <span class="ico">🔍</span>
        <input type="text" placeholder="Search properties…" data-search-table="prop-table">
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <?php foreach (['','Available','Occupied','Maintenance','Reserved'] as $st): ?>
        <a href="?status=<?= urlencode($st) ?>" class="btn btn-sm <?= $filter_status===$st?'btn-primary':'btn-outline' ?>"><?= $st ?: 'All' ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (hasRole(['admin','clerk'])): ?>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addPropertyModal')">+ Add Property</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="data-table" id="prop-table">
            <thead>
                <tr>
                    <th>Code</th><th>Owner</th><th>Type</th><th>Location</th>
                    <th>Size</th><th>Rent/Mo</th><th>Tenant</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($properties as $p): ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($p['prop_code']) ?></td>
                <td><?= h($p['owner_name'] ?? '—') ?></td>
                <td><?= h($p['property_type']) ?></td>
                <td><?= h($p['location']) ?></td>
                <td><?= h($p['size_desc'] ?? '—') ?></td>
                <td><?= $p['monthly_rent'] > 0 ? money($p['monthly_rent']) : '—' ?></td>
                <td><?= $p['tenant_name'] ? '<span class="badge badge-info">' . h($p['tenant_name']) . '</span>' : '<span class="text-muted fs-sm">Vacant</span>' ?></td>
                <td>
                    <?php
                    $sc = ['Available'=>'success','Occupied'=>'warning','Maintenance'=>'danger','Reserved'=>'secondary'];
                    $cls = $sc[$p['status']] ?? 'secondary';
                    ?>
                    <span class="badge badge-<?= $cls ?>"><?= h($p['status']) ?></span>
                </td>
                <td>
                    <button class="btn btn-info btn-sm btn-icon" onclick="viewPropModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)" title="View">👁</button>
                    <?php if (hasRole(['admin','supervisor'])): ?>
                    <button class="btn btn-warning btn-sm btn-icon" onclick="statusModal(<?= $p['id'] ?>, '<?= h($p['status']) ?>')" title="Change Status">✏️</button>
                    <?php endif; ?>
                    <?php if (isRole('admin')): ?>
                    <form method="POST" style="display:inline" id="del-p-<?= $p['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="prop_id" value="<?= $p['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete property <?= h($p['prop_code']) ?>?','del-p-<?= $p['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$properties): ?><tr><td colspan="9" class="no-data">No properties found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ===== ADD PROPERTY MODAL ===== -->
<?php if (hasRole(['admin','clerk'])): ?>
<div class="modal-overlay" id="addPropertyModal">
    <div class="modal-box">
        <div class="modal-header">
            <h4>🏠 Add New Property</h4>
            <button class="modal-close" onclick="closeModal('addPropertyModal')">✕</button>
        </div>
        <form method="POST" action="">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
            <div class="form-row col-2">
                <div class="form-group">
                    <label>Property Owner <span class="req">*</span></label>
                    <select name="owner_id" class="form-control" required>
                        <option value="">-- Select Owner --</option>
                        <?php foreach ($owners as $o): ?>
                        <option value="<?= $o['id'] ?>"><?= h($o['owner_code']) ?> — <?= h($o['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Property Type <span class="req">*</span></label>
                    <select name="property_type" class="form-control" required>
                        <?php foreach (['House','Apartment','Shop','Land','Farm','Other'] as $t): ?>
                        <option><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group">
                    <label>Location <span class="req">*</span></label>
                    <input name="location" class="form-control" required placeholder="e.g. Nanyuki Town">
                </div>
                <div class="form-group">
                    <label>Size / Description</label>
                    <input name="size_desc" class="form-control" placeholder="e.g. 3 Bedrooms, 0.5 Acres">
                </div>
            </div>
            <div class="form-row col-3">
                <div class="form-group">
                    <label>Monthly Rent (KES)</label>
                    <input name="monthly_rent" class="form-control" type="number" step="0.01" value="0">
                </div>
                <div class="form-group">
                    <label>Bedrooms</label>
                    <input name="bedrooms" class="form-control" type="number" value="0" min="0">
                </div>
                <div class="form-group">
                    <label>Initial Status</label>
                    <select name="status" class="form-control">
                        <?php foreach (['Available','Occupied','Maintenance','Reserved'] as $s): ?>
                        <option><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-1">
                <div class="form-group">
                    <label>Title Deed No.</label>
                    <input name="title_deed" class="form-control" placeholder="Title deed reference number">
                </div>
            </div>
            <div class="form-row col-1">
                <div class="form-group">
                    <label>Description / Notes</label>
                    <textarea name="description" class="form-control" placeholder="Additional details about the property…"></textarea>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Save Property</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addPropertyModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- VIEW PROPERTY MODAL -->
<div class="modal-overlay" id="viewPropModal">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <h4>🏠 Property Details</h4>
            <button class="modal-close" onclick="closeModal('viewPropModal')">✕</button>
        </div>
        <div class="modal-body" id="viewPropContent"></div>
    </div>
</div>

<!-- STATUS MODAL -->
<?php if (hasRole(['admin','supervisor'])): ?>
<div class="modal-overlay" id="statusModal">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <h4>✏️ Update Property Status</h4>
            <button class="modal-close" onclick="closeModal('statusModal')">✕</button>
        </div>
        <form method="POST">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="prop_id" id="status_prop_id">
        <div class="modal-body">
            <div class="form-group">
                <label>New Status</label>
                <select name="new_status" id="new_status_sel" class="form-control">
                    <?php foreach (['Available','Occupied','Maintenance','Reserved'] as $s): ?>
                    <option value="<?= $s ?>"><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Update</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('statusModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function viewPropModal(p) {
    document.getElementById('viewPropContent').innerHTML =
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px">' +
        '<div><span class="text-muted">Property Code</span><br><strong class="text-primary">' + p.prop_code + '</strong></div>' +
        '<div><span class="text-muted">Owner</span><br><strong>' + (p.owner_name||'—') + '</strong></div>' +
        '<div><span class="text-muted">Type</span><br><strong>' + p.property_type + '</strong></div>' +
        '<div><span class="text-muted">Location</span><br><strong>' + p.location + '</strong></div>' +
        '<div><span class="text-muted">Size</span><br><strong>' + (p.size_desc||'—') + '</strong></div>' +
        '<div><span class="text-muted">Bedrooms</span><br><strong>' + (p.bedrooms||'—') + '</strong></div>' +
        '<div><span class="text-muted">Monthly Rent</span><br><strong>KES ' + parseFloat(p.monthly_rent).toLocaleString() + '</strong></div>' +
        '<div><span class="text-muted">Title Deed</span><br><strong>' + (p.title_deed||'—') + '</strong></div>' +
        '<div><span class="text-muted">Status</span><br><strong>' + p.status + '</strong></div>' +
        '<div><span class="text-muted">Current Tenant</span><br><strong>' + (p.tenant_name||'Vacant') + '</strong></div>' +
        '<div style="grid-column:1/-1"><span class="text-muted">Description</span><br>' + (p.description||'—') + '</div>' +
        '</div>';
    openModal('viewPropModal');
}
function statusModal(id, current) {
    document.getElementById('status_prop_id').value = id;
    document.getElementById('new_status_sel').value = current;
    openModal('statusModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
