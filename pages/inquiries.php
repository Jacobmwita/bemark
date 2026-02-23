<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
requireRole(['admin','clerk','supervisor']);
define('PAGE_TITLE', 'Customer Inquiries');
define('PAGE_ICON', '❓');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $code = nextCode($pdo, 'inquiries', 'inquiry_code', 'I');
        $pdo->prepare("INSERT INTO inquiries (inquiry_code,client_name,phone,email,property_type,preferred_location,budget,requirements,inquiry_date,status) VALUES (?,?,?,?,?,?,?,?,?,?)")->execute([
            $code,
            trim($_POST['client_name']),
            trim($_POST['phone']),
            trim($_POST['email'] ?? ''),
            trim($_POST['property_type'] ?? ''),
            trim($_POST['preferred_location'] ?? ''),
            (float)str_replace(',','',$_POST['budget'] ?? '0'),
            trim($_POST['requirements'] ?? ''),
            $_POST['inquiry_date'],
            'Pending'
        ]);
        setFlash('success', "Inquiry $code recorded.");
        header('Location: /bemak/pages/inquiries.php'); exit;
    }

    if ($action === 'respond') {
        $id = (int)$_POST['inq_id'];
        $pdo->prepare("UPDATE inquiries SET status='Responded', response_notes=?, responded_by=?, responded_at=NOW() WHERE id=?")->execute([
            trim($_POST['response_notes']),
            currentUser()['id'],
            $id
        ]);
        setFlash('success', 'Response recorded for inquiry.');
        header('Location: /bemak/pages/inquiries.php'); exit;
    }

    if ($action === 'convert') {
        $id = (int)$_POST['inq_id'];
        $pdo->prepare("UPDATE inquiries SET status='Converted' WHERE id=?")->execute([$id]);
        setFlash('success', 'Inquiry marked as Converted to Tenant.');
        header('Location: /bemak/pages/inquiries.php'); exit;
    }

    if ($action === 'delete') {
        requireRole(['admin']);
        $pdo->prepare("DELETE FROM inquiries WHERE id=?")->execute([(int)$_POST['inq_id']]);
        setFlash('success', 'Inquiry deleted.');
        header('Location: /bemak/pages/inquiries.php'); exit;
    }
}

$filter = $_GET['status'] ?? '';
$where = $filter ? "WHERE i.status = " . $pdo->quote($filter) : '';
$inquiries = $pdo->query("SELECT i.*, u.full_name as responded_by_name FROM inquiries i LEFT JOIN users u ON i.responded_by=u.id $where ORDER BY i.id DESC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar"><span class="ico">🔍</span><input type="text" placeholder="Search inquiries…" data-search-table="inq-table"></div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <?php foreach (['','Pending','Responded','Converted','Closed'] as $st): ?>
        <a href="?status=<?= urlencode($st) ?>" class="btn btn-sm <?= $filter===$st?'btn-primary':'btn-outline' ?>"><?= $st ?: 'All' ?></a>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addInqModal')">+ New Inquiry</button>
</div>

<div class="card">
    <div class="card-header"><h3>Customer Inquiries (<?= count($inquiries) ?>)</h3></div>
    <div class="table-responsive">
        <table class="data-table" id="inq-table">
            <thead><tr><th>Code</th><th>Client Name</th><th>Phone</th><th>Interest</th><th>Budget</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($inquiries as $i):
                $sc = ['Pending'=>'warning','Responded'=>'info','Converted'=>'success','Closed'=>'secondary'][$i['status']] ?? 'secondary';
            ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($i['inquiry_code']) ?></td>
                <td><?= h($i['client_name']) ?></td>
                <td><?= h($i['phone']) ?></td>
                <td><?= h($i['property_type'] ?? '—') ?></td>
                <td><?= $i['budget'] > 0 ? money($i['budget']) : '—' ?></td>
                <td><?= h($i['inquiry_date']) ?></td>
                <td><span class="badge badge-<?= $sc ?>"><?= h($i['status']) ?></span></td>
                <td style="white-space:nowrap">
                    <button class="btn btn-info btn-sm btn-icon" onclick="viewInq(<?= htmlspecialchars(json_encode($i), ENT_QUOTES) ?>)" title="View">👁</button>
                    <?php if ($i['status'] === 'Pending'): ?>
                    <button class="btn btn-success btn-sm btn-icon" onclick="respondModal(<?= $i['id'] ?>, '<?= h($i['client_name']) ?>')" title="Respond">✉️</button>
                    <?php endif; ?>
                    <?php if ($i['status'] === 'Responded'): ?>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="convert"><input type="hidden" name="inq_id" value="<?= $i['id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Mark as Converted to Tenant?')">✅ Convert</button>
                    </form>
                    <?php endif; ?>
                    <?php if (isRole('admin')): ?>
                    <form method="POST" style="display:inline" id="del-i-<?= $i['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="inq_id" value="<?= $i['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete this inquiry?','del-i-<?= $i['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$inquiries): ?><tr><td colspan="8" class="no-data">No inquiries found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD INQUIRY MODAL -->
<div class="modal-overlay" id="addInqModal">
    <div class="modal-box modal-lg">
        <div class="modal-header"><h4>❓ Record Customer Inquiry</h4><button class="modal-close" onclick="closeModal('addInqModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
            <div class="form-row col-2">
                <div class="form-group"><label>Client Name <span class="req">*</span></label><input name="client_name" class="form-control" required></div>
                <div class="form-group"><label>Phone <span class="req">*</span></label><input name="phone" class="form-control" type="tel" required></div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Email</label><input name="email" class="form-control" type="email"></div>
                <div class="form-group"><label>Inquiry Date</label><input name="inquiry_date" class="form-control auto-today" type="date"></div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Property Type of Interest</label>
                    <select name="property_type" class="form-control"><option value="">-- Any --</option><?php foreach (['House','Apartment','Shop','Land','Farm'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select>
                </div>
                <div class="form-group"><label>Preferred Location</label><input name="preferred_location" class="form-control" placeholder="e.g. Nanyuki Town"></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Budget (KES/month)</label><div class="input-group"><span class="input-prefix">KES</span><input name="budget" class="form-control" type="number" step="0.01"></div></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Requirements / Details</label><textarea name="requirements" class="form-control" placeholder="Client's specific requirements, preferences…"></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Save Inquiry</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addInqModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>

<!-- VIEW MODAL -->
<div class="modal-overlay" id="viewInqModal">
    <div class="modal-box"><div class="modal-header"><h4>❓ Inquiry Details</h4><button class="modal-close" onclick="closeModal('viewInqModal')">✕</button></div>
    <div class="modal-body" id="viewInqContent"></div></div>
</div>

<!-- RESPOND MODAL -->
<div class="modal-overlay" id="respondModal">
    <div class="modal-box modal-sm">
        <div class="modal-header"><h4>✉️ Respond to Inquiry</h4><button class="modal-close" onclick="closeModal('respondModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="respond">
        <input type="hidden" name="inq_id" id="resp_inq_id">
        <div class="modal-body">
            <p style="font-size:13px;margin-bottom:14px">Responding to: <strong id="resp_client_name"></strong></p>
            <div class="form-group"><label>Response Notes <span class="req">*</span></label><textarea name="response_notes" class="form-control" required placeholder="What was communicated to the client, which properties were shown…" rows="5"></textarea></div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-success">✅ Mark as Responded</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('respondModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>

<script>
function viewInq(i) {
    document.getElementById('viewInqContent').innerHTML =
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px">' +
        '<div><span class="text-muted">Code</span><br><strong class="text-primary">' + i.inquiry_code + '</strong></div>' +
        '<div><span class="text-muted">Status</span><br><strong>' + i.status + '</strong></div>' +
        '<div><span class="text-muted">Client Name</span><br><strong>' + i.client_name + '</strong></div>' +
        '<div><span class="text-muted">Phone</span><br><strong>' + i.phone + '</strong></div>' +
        '<div><span class="text-muted">Email</span><br><strong>' + (i.email||'—') + '</strong></div>' +
        '<div><span class="text-muted">Property Type</span><br><strong>' + (i.property_type||'—') + '</strong></div>' +
        '<div><span class="text-muted">Preferred Location</span><br><strong>' + (i.preferred_location||'—') + '</strong></div>' +
        '<div><span class="text-muted">Budget</span><br><strong>KES ' + parseFloat(i.budget||0).toLocaleString() + '</strong></div>' +
        '<div><span class="text-muted">Inquiry Date</span><br><strong>' + i.inquiry_date + '</strong></div>' +
        '<div><span class="text-muted">Responded By</span><br><strong>' + (i.responded_by_name||'—') + '</strong></div>' +
        '<div style="grid-column:1/-1"><span class="text-muted">Requirements</span><br>' + (i.requirements||'—') + '</div>' +
        '<div style="grid-column:1/-1"><span class="text-muted">Response Notes</span><br>' + (i.response_notes||'—') + '</div>' +
        '</div>';
    openModal('viewInqModal');
}
function respondModal(id, name) {
    document.getElementById('resp_inq_id').value = id;
    document.getElementById('resp_client_name').textContent = name;
    openModal('respondModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
