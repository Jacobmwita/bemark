<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
define('PAGE_TITLE', 'Tenants');
define('PAGE_ICON', '🏘️');
$role = currentUser()['role'];

// ---- HANDLE ACTIONS ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ADD TENANT
    if (($_POST['action'] ?? '') === 'add') {
        requireRole(['admin','clerk']);
        $code = nextCode($pdo, 'tenants', 'tenant_code', 'T');
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO tenants (tenant_code,full_name,national_id,phone,email,property_id,move_in_date,lease_end_date,deposit_amount,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $code,
                trim($_POST['full_name']),
                trim($_POST['national_id']),
                trim($_POST['phone']),
                trim($_POST['email'] ?? ''),
                (int)$_POST['property_id'],
                $_POST['move_in_date'],
                $_POST['lease_end_date'] ?: null,
                (float)str_replace(',','',$_POST['deposit_amount'] ?? '0'),
                'Active',
                currentUser()['id']
            ]);
            // Mark property occupied
            $pdo->prepare("UPDATE properties SET status='Occupied' WHERE id=?")->execute([(int)$_POST['property_id']]);
            $pdo->commit();
            setFlash('success', "Tenant $code ({$_POST['full_name']}) registered successfully.");
        } catch (PDOException $e) {
            $pdo->rollBack();
            setFlash('error', 'National ID already exists or property unavailable. ' . $e->getMessage());
        }
        header('Location: /bemak/pages/tenants.php'); exit;
    }
    // CHECKOUT TENANT
    if (($_POST['action'] ?? '') === 'checkout') {
        requireRole(['admin','clerk','supervisor']);
        $tid = (int)$_POST['tenant_id'];
        $pid = (int)$_POST['property_id'];
        $pdo->beginTransaction();
        // Insert move-out record
        $pdo->prepare("INSERT INTO move_outs (tenant_id,property_id,move_out_date,property_condition,outstanding_balance,deposit_refunded,reason,notes,cleared_by) VALUES (?,?,?,?,?,?,?,?,?)")->execute([
            $tid, $pid,
            $_POST['move_out_date'],
            $_POST['condition'],
            (float)str_replace(',','',$_POST['outstanding'] ?? '0'),
            (float)str_replace(',','',$_POST['refund'] ?? '0'),
            trim($_POST['reason'] ?? ''),
            trim($_POST['notes'] ?? ''),
            currentUser()['id']
        ]);
        // Update tenant & property
        $pdo->prepare("UPDATE tenants SET status='Cleared' WHERE id=?")->execute([$tid]);
        $pdo->prepare("UPDATE properties SET status='Available' WHERE id=?")->execute([$pid]);
        $pdo->commit();
        setFlash('success', 'Tenant checked out successfully. Property is now available.');
        header('Location: /bemak/pages/tenants.php'); exit;
    }
    // DELETE
    if (($_POST['action'] ?? '') === 'delete') {
        requireRole(['admin']);
        $pdo->prepare("DELETE FROM tenants WHERE id=? AND status != 'Active'")->execute([(int)$_POST['tenant_id']]);
        setFlash('success', 'Tenant record removed.');
        header('Location: /bemak/pages/tenants.php'); exit;
    }
}

// ---- FETCH DATA ----
$available_props = $pdo->query("SELECT id, prop_code, property_type, location, monthly_rent FROM properties WHERE status='Available' ORDER BY prop_code")->fetchAll();

$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE t.status = " . $pdo->quote($filter) : '';
if ($role === 'tenant') {
    $uid = currentUser()['id'];
    $tenants = $pdo->query("SELECT t.*, p.prop_code, p.location, p.monthly_rent FROM tenants t LEFT JOIN properties p ON t.property_id=p.id WHERE t.user_id=$uid")->fetchAll();
} else {
    $tenants = $pdo->query("SELECT t.*, p.prop_code, p.location, p.monthly_rent FROM tenants t LEFT JOIN properties p ON t.property_id=p.id $where ORDER BY t.id DESC")->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar">
        <span class="ico">🔍</span>
        <input type="text" placeholder="Search tenants…" data-search-table="tenants-table">
    </div>
    <div style="display:flex;gap:6px">
        <?php foreach (['','Active','Cleared','Suspended'] as $st): ?>
        <a href="?status=<?= urlencode($st) ?>" class="btn btn-sm <?= $filter===$st?'btn-primary':'btn-outline' ?>"><?= $st ?: 'All' ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (hasRole(['admin','clerk'])): ?>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addTenantModal')">+ Register Tenant</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h3>Tenants (<?= count($tenants) ?>)</h3></div>
    <div class="table-responsive">
        <table class="data-table" id="tenants-table">
            <thead>
                <tr><th>Code</th><th>Full Name</th><th>ID No.</th><th>Phone</th><th>Property</th><th>Move-In</th><th>Monthly Rent</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($tenants as $t): ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($t['tenant_code']) ?></td>
                <td><?= h($t['full_name']) ?></td>
                <td><?= h($t['national_id']) ?></td>
                <td><?= h($t['phone']) ?></td>
                <td><?= h($t['prop_code'] ?? '—') ?></td>
                <td><?= h($t['move_in_date'] ?? '—') ?></td>
                <td><?= $t['monthly_rent'] ? money($t['monthly_rent']) : '—' ?></td>
                <td><span class="badge badge-<?= $t['status']==='Active'?'success':($t['status']==='Cleared'?'secondary':'danger') ?>"><?= h($t['status']) ?></span></td>
                <td>
                    <button class="btn btn-info btn-sm btn-icon" onclick="viewTenant(<?= htmlspecialchars(json_encode($t), ENT_QUOTES) ?>)" title="View">👁</button>
                    <?php if ($t['status'] === 'Active' && hasRole(['admin','clerk','supervisor'])): ?>
                    <button class="btn btn-warning btn-sm btn-icon" onclick="checkoutModal(<?= $t['id'] ?>, <?= $t['property_id'] ?>, '<?= h($t['full_name']) ?>')" title="Checkout">🚪</button>
                    <?php endif; ?>
                    <?php if ($t['status'] !== 'Active' && isRole('admin')): ?>
                    <form method="POST" style="display:inline" id="del-t-<?= $t['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="tenant_id" value="<?= $t['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete tenant record?','del-t-<?= $t['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$tenants): ?><tr><td colspan="9" class="no-data">No tenants found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD TENANT MODAL -->
<?php if (hasRole(['admin','clerk'])): ?>
<div class="modal-overlay" id="addTenantModal">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <h4>🏘️ Register New Tenant</h4>
            <button class="modal-close" onclick="closeModal('addTenantModal')">✕</button>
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
            <div class="form-row col-1">
                <div class="form-group">
                    <label>Assign Property <span class="req">*</span></label>
                    <select name="property_id" class="form-control" required>
                        <option value="">-- Select Available Property --</option>
                        <?php foreach ($available_props as $ap): ?>
                        <option value="<?= $ap['id'] ?>"><?= h($ap['prop_code']) ?> — <?= h($ap['property_type']) ?> @ <?= h($ap['location']) ?> (KES <?= number_format($ap['monthly_rent'],0) ?>/mo)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$available_props): ?><div class="form-text text-danger">⚠️ No available properties. Add or free up a property first.</div><?php endif; ?>
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Move-In Date <span class="req">*</span></label><input name="move_in_date" class="form-control auto-today" type="date" required></div>
                <div class="form-group"><label>Lease End Date</label><input name="lease_end_date" class="form-control" type="date"></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group">
                    <label>Security Deposit (KES)</label>
                    <div class="input-group"><span class="input-prefix">KES</span><input name="deposit_amount" class="form-control" type="number" step="0.01" value="0"></div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Register Tenant</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addTenantModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- VIEW TENANT MODAL -->
<div class="modal-overlay" id="viewTenantModal">
    <div class="modal-box"><div class="modal-header"><h4>🏘️ Tenant Details</h4><button class="modal-close" onclick="closeModal('viewTenantModal')">✕</button></div>
    <div class="modal-body" id="viewTenantContent"></div></div>
</div>

<!-- CHECKOUT MODAL -->
<?php if (hasRole(['admin','clerk','supervisor'])): ?>
<div class="modal-overlay" id="checkoutModal">
    <div class="modal-box">
        <div class="modal-header"><h4>🚪 Tenant Checkout</h4><button class="modal-close" onclick="closeModal('checkoutModal')">✕</button></div>
        <form method="POST">
        <input type="hidden" name="action" value="checkout">
        <input type="hidden" name="tenant_id" id="co_tenant_id">
        <input type="hidden" name="property_id" id="co_property_id">
        <div class="modal-body">
            <div class="alert alert-warning">⚠️ You are checking out: <strong id="co_tenant_name"></strong>. This will mark the property as Available.</div>
            <div class="form-row col-2">
                <div class="form-group"><label>Move-Out Date <span class="req">*</span></label><input name="move_out_date" class="form-control auto-today" type="date" required></div>
                <div class="form-group"><label>Property Condition</label>
                    <select name="condition" class="form-control">
                        <?php foreach (['Good','Fair','Poor','Needs Repair'] as $c): ?><option><?= $c ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group"><label>Outstanding Balance (KES)</label><input name="outstanding" class="form-control" type="number" step="0.01" value="0"></div>
                <div class="form-group"><label>Deposit Refunded (KES)</label><input name="refund" class="form-control" type="number" step="0.01" value="0"></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Reason for Leaving</label><input name="reason" class="form-control" placeholder="e.g. Relocation, End of lease"></div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Notes / Remarks</label><textarea name="notes" class="form-control"></textarea></div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-danger">✅ Confirm Checkout</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('checkoutModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function viewTenant(t) {
    document.getElementById('viewTenantContent').innerHTML =
        '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px">' +
        '<div><span class="text-muted">Tenant Code</span><br><strong class="text-primary">' + t.tenant_code + '</strong></div>' +
        '<div><span class="text-muted">Status</span><br><strong>' + t.status + '</strong></div>' +
        '<div><span class="text-muted">Full Name</span><br><strong>' + t.full_name + '</strong></div>' +
        '<div><span class="text-muted">National ID</span><br><strong>' + t.national_id + '</strong></div>' +
        '<div><span class="text-muted">Phone</span><br><strong>' + t.phone + '</strong></div>' +
        '<div><span class="text-muted">Email</span><br><strong>' + (t.email||'—') + '</strong></div>' +
        '<div><span class="text-muted">Property</span><br><strong>' + (t.prop_code||'—') + '</strong></div>' +
        '<div><span class="text-muted">Location</span><br><strong>' + (t.location||'—') + '</strong></div>' +
        '<div><span class="text-muted">Move-In Date</span><br><strong>' + (t.move_in_date||'—') + '</strong></div>' +
        '<div><span class="text-muted">Monthly Rent</span><br><strong>KES ' + parseFloat(t.monthly_rent||0).toLocaleString() + '</strong></div>' +
        '<div><span class="text-muted">Deposit</span><br><strong>KES ' + parseFloat(t.deposit_amount||0).toLocaleString() + '</strong></div>' +
        '</div>';
    openModal('viewTenantModal');
}
function checkoutModal(tid, pid, name) {
    document.getElementById('co_tenant_id').value = tid;
    document.getElementById('co_property_id').value = pid;
    document.getElementById('co_tenant_name').textContent = name;
    openModal('checkoutModal');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
