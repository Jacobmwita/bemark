<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
define('PAGE_TITLE', 'Maintenance');
define('PAGE_ICON', '🔧');
$role = currentUser()['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code = nextCode($pdo, 'maintenance_requests', 'request_code', 'M');
        $stmt = $pdo->prepare("INSERT INTO maintenance_requests (request_code,property_id,reported_by,issue_title,description,priority,status,reported_date,assigned_to) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $code,
            (int)$_POST['property_id'],
            currentUser()['id'],
            trim($_POST['issue_title']),
            trim($_POST['description'] ?? ''),
            $_POST['priority'],
            'Pending',
            $_POST['reported_date'],
            trim($_POST['assigned_to'] ?? '')
        ]);
        setFlash('success', "Maintenance request $code submitted.");
        header('Location: /bemak/pages/maintenance.php'); exit;
    }

    if ($action === 'update') {
        requireRole(['admin','supervisor']);
        $id = (int)$_POST['req_id'];
        $resolved = $_POST['new_status'] === 'Resolved' ? date('Y-m-d') : null;
        $pdo->prepare("UPDATE maintenance_requests SET status=?, priority=?, resolution_notes=?, resolved_date=?, cost=?, assigned_to=? WHERE id=?")->execute([
            $_POST['new_status'],
            $_POST['priority'],
            trim($_POST['resolution_notes'] ?? ''),
            $resolved,
            (float)str_replace(',','',$_POST['cost'] ?? '0'),
            trim($_POST['assigned_to'] ?? ''),
            $id
        ]);
        setFlash('success', 'Maintenance record updated.');
        header('Location: /bemak/pages/maintenance.php'); exit;
    }

    if ($action === 'delete') {
        requireRole(['admin']);
        $pdo->prepare("DELETE FROM maintenance_requests WHERE id=?")->execute([(int)$_POST['req_id']]);
        setFlash('success', 'Maintenance record deleted.');
        header('Location: /bemak/pages/maintenance.php'); exit;
    }
}

// FETCH
$filter = $_GET['status'] ?? '';
$where = $filter ? "WHERE m.status = " . $pdo->quote($filter) : '';
$requests = $pdo->query("SELECT m.*, p.prop_code, p.location, u.full_name as reporter_name FROM maintenance_requests m JOIN properties p ON m.property_id=p.id LEFT JOIN users u ON m.reported_by=u.id $where ORDER BY FIELD(m.priority,'Urgent','High','Medium','Low'), m.id DESC")->fetchAll();

$properties = $pdo->query("SELECT id, prop_code, property_type, location FROM properties ORDER BY prop_code")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar"><span class="ico">🔍</span><input type="text" placeholder="Search maintenance…" data-search-table="maint-table"></div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <?php foreach (['','Pending','In Progress','Resolved','Cancelled'] as $st): ?>
        <a href="?status=<?= urlencode($st) ?>" class="btn btn-sm <?= $filter===$st?'btn-primary':'btn-outline' ?>"><?= $st ?: 'All' ?></a>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addMaintModal')">+ Report Issue</button>
</div>

<div class="card">
    <div class="card-header"><h3>Maintenance Requests (<?= count($requests) ?>)</h3></div>
    <div class="table-responsive">
        <table class="data-table" id="maint-table">
            <thead>
                <tr><th>Code</th><th>Property</th><th>Issue</th><th>Reported By</th><th>Date</th><th>Priority</th><th>Status</th><th>Cost</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($requests as $r):
                $pc = ['Urgent'=>'danger','High'=>'danger','Medium'=>'warning','Low'=>'info'][$r['priority']] ?? 'secondary';
                $sc = ['Pending'=>'warning','In Progress'=>'info','Resolved'=>'success','Cancelled'=>'secondary'][$r['status']] ?? 'secondary';
            ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($r['request_code']) ?></td>
                <td><?= h($r['prop_code']) ?><br><span class="text-muted fs-sm"><?= h($r['location']) ?></span></td>
                <td><?= h($r['issue_title']) ?></td>
                <td><?= h($r['reporter_name'] ?? '—') ?></td>
                <td><?= h($r['reported_date']) ?></td>
                <td><span class="badge badge-<?= $pc ?>"><?= h($r['priority']) ?></span></td>
                <td><span class="badge badge-<?= $sc ?>"><?= h($r['status']) ?></span></td>
                <td><?= $r['cost'] > 0 ? money($r['cost']) : '—' ?></td>
                <td>
                    <button class="btn btn-info btn-sm btn-icon" onclick="viewMaint(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)" title="View">👁</button>
                    <?php if (hasRole(['admin','supervisor'])): ?>
                    <button class="btn btn-warning btn-sm btn-icon" onclick="updateModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>)" title="Update">✏️</button>
                    <?php endif; ?>
                    <?php if (isRole('admin')): ?>
                    <form method="POST" style="display:inline" id="del-m-<?= $r['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="req_id" value="<?= $r['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete this maintenance record?','del-m-<?= $r['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?><tr><td colspan="9" class="no-data">No maintenance requests found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD MAINTENANCE MODAL -->
<div class="modal-overlay" id="addMaintModal">
    <div class="modal-box">
        <div class="modal-header"><h4>🔧 Report Maintenance Issue</h4><button class="modal-close" onclick="closeModal('addMaintModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
            <div class="form-row col-2">
                <div class="form-group">
                    <label>Property <span class="req">*</span></label>
                    <select name="property_id" class="form-control" required>
                        <option value="">-- Select Property --</option>
                        <?php foreach ($properties as $pr): ?>
                        <option value="<?= $pr['id'] ?>"><?= h($pr['prop_code']) ?> — <?= h($pr['property_type']) ?> @ <?= h($pr['location']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Priority <span class="req">*</span></label>
                    <select name="priority" class="form-control">
                        <?php foreach (['Low','Medium','High','Urgent'] as $p): ?><option><?= $p ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Issue Title <span class="req">*</span></label><input name="issue_title" class="form-control" required placeholder="Brief description of issue"></div>
                <div class="form-group"><label>Reported Date <span class="req">*</span></label><input name="reported_date" class="form-control auto-today" type="date" required></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Assigned To</label><input name="assigned_to" class="form-control" placeholder="Technician / Service provider name"></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Full Description</label><textarea name="description" class="form-control" placeholder="Describe the maintenance issue in detail…"></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">📩 Submit Request</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addMaintModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>

<!-- VIEW MODAL -->
<div class="modal-overlay" id="viewMaintModal">
    <div class="modal-box"><div class="modal-header"><h4>🔧 Maintenance Details</h4><button class="modal-close" onclick="closeModal('viewMaintModal')">✕</button></div>
    <div class="modal-body" id="viewMaintContent"></div></div>
</div>

<!-- UPDATE MODAL -->
<?php if (hasRole(['admin','supervisor'])): ?>
<div class="modal-overlay" id="updateMaintModal">
    <div class="modal-box">
        <div class="modal-header"><h4>✏️ Update Maintenance</h4><button class="modal-close" onclick="closeModal('updateMaintModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="req_id" id="upd_req_id">
        <div class="modal-body">
            <div class="form-row col-2">
                <div class="form-group"><label>Status</label>
                    <select name="new_status" id="upd_status" class="form-control">
                        <?php foreach (['Pending','In Progress','Resolved','Cancelled'] as $s): ?><option><?= $s ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Priority</label>
                    <select name="priority" id="upd_priority" class="form-control">
                        <?php foreach (['Low','Medium','High','Urgent'] as $p): ?><option><?= $p ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Repair Cost (KES)</label><input name="cost" id="upd_cost" class="form-control" type="number" step="0.01" value="0"></div>
                <div class="form-group"><label>Assigned To</label><input name="assigned_to" id="upd_assigned" class="form-control"></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Resolution Notes</label><textarea name="resolution_notes" id="upd_notes" class="form-control"></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Save Update</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('updateMaintModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function viewMaint(r) {
    document.getElementById('viewMaintContent').innerHTML =
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px">' +
        '<div><span class="text-muted">Code</span><br><strong class="text-primary">' + r.request_code + '</strong></div>' +
        '<div><span class="text-muted">Property</span><br><strong>' + r.prop_code + '</strong></div>' +
        '<div><span class="text-muted">Issue</span><br><strong>' + r.issue_title + '</strong></div>' +
        '<div><span class="text-muted">Priority</span><br><strong>' + r.priority + '</strong></div>' +
        '<div><span class="text-muted">Status</span><br><strong>' + r.status + '</strong></div>' +
        '<div><span class="text-muted">Reported Date</span><br><strong>' + r.reported_date + '</strong></div>' +
        '<div><span class="text-muted">Resolved Date</span><br><strong>' + (r.resolved_date||'—') + '</strong></div>' +
        '<div><span class="text-muted">Repair Cost</span><br><strong>KES ' + parseFloat(r.cost||0).toLocaleString() + '</strong></div>' +
        '<div><span class="text-muted">Assigned To</span><br><strong>' + (r.assigned_to||'—') + '</strong></div>' +
        '<div><span class="text-muted">Reported By</span><br><strong>' + (r.reporter_name||'—') + '</strong></div>' +
        '<div style="grid-column:1/-1"><span class="text-muted">Description</span><br>' + (r.description||'—') + '</div>' +
        '<div style="grid-column:1/-1"><span class="text-muted">Resolution Notes</span><br>' + (r.resolution_notes||'—') + '</div>' +
        '</div>';
    openModal('viewMaintModal');
}
function updateModal(r) {
    document.getElementById('upd_req_id').value   = r.id;
    document.getElementById('upd_status').value   = r.status;
    document.getElementById('upd_priority').value = r.priority;
    document.getElementById('upd_cost').value     = r.cost||'0';
    document.getElementById('upd_notes').value    = r.resolution_notes||'';
    document.getElementById('upd_assigned').value = r.assigned_to||'';
    openModal('updateMaintModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
