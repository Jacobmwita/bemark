<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
define('PAGE_TITLE', 'Rent Payments');
define('PAGE_ICON', '💰');
$role = currentUser()['role'];

// ---- HANDLE ACTIONS ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // RECORD PAYMENT
    if ($action === 'add') {
        requireRole(['admin','finance','clerk']);
        $receipt = nextCode($pdo, 'rent_payments', 'receipt_no', 'RCT');
        $stmt = $pdo->prepare("INSERT INTO rent_payments (receipt_no,tenant_id,property_id,amount,payment_date,period_month,method,reference_no,status,notes,recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $receipt,
            (int)$_POST['tenant_id'],
            (int)$_POST['property_id'],
            (float)str_replace(',','',$_POST['amount']),
            $_POST['payment_date'],
            trim($_POST['period_month']),
            $_POST['method'],
            trim($_POST['reference_no'] ?? ''),
            'Pending',
            trim($_POST['notes'] ?? ''),
            currentUser()['id']
        ]);
        logActivity($pdo, 'Recorded payment', 'Payments', "Receipt: $receipt");
        setFlash('success', "Payment recorded ($receipt). Awaiting approval by Finance/Admin.");
        header('Location: /bemak/pages/payments.php'); exit;
    }

    // APPROVE PAYMENT
    if ($action === 'approve') {
        requireRole(['admin','finance','supervisor']);
        $id = (int)$_POST['pay_id'];
        $pdo->prepare("UPDATE rent_payments SET status='Approved', approved_by=?, approved_at=NOW() WHERE id=?")->execute([currentUser()['id'], $id]);
        logActivity($pdo, 'Approved payment', 'Payments', "ID: $id");
        setFlash('success', 'Payment approved successfully.');
        header('Location: /bemak/pages/payments.php'); exit;
    }

    // REJECT PAYMENT
    if ($action === 'reject') {
        requireRole(['admin','finance']);
        $id = (int)$_POST['pay_id'];
        $pdo->prepare("UPDATE rent_payments SET status='Rejected' WHERE id=?")->execute([$id]);
        setFlash('success', 'Payment rejected.');
        header('Location: /bemak/pages/payments.php'); exit;
    }

    // DELETE
    if ($action === 'delete') {
        requireRole(['admin']);
        $pdo->prepare("DELETE FROM rent_payments WHERE id=?")->execute([(int)$_POST['pay_id']]);
        setFlash('success', 'Payment record deleted.');
        header('Location: /bemak/pages/payments.php'); exit;
    }
}

// FETCH for receipt view
$receipt_data = null;
if (isset($_GET['receipt'])) {
    $stmt = $pdo->prepare("SELECT rp.*, t.full_name as tenant_name, t.national_id, t.phone as tenant_phone, p.prop_code, p.property_type, p.location, u.full_name as recorded_by_name, a.full_name as approved_by_name FROM rent_payments rp JOIN tenants t ON rp.tenant_id=t.id JOIN properties p ON rp.property_id=p.id LEFT JOIN users u ON rp.recorded_by=u.id LEFT JOIN users a ON rp.approved_by=a.id WHERE rp.id=?");
    $stmt->execute([(int)$_GET['receipt']]);
    $receipt_data = $stmt->fetch();
}

// ---- FETCH PAYMENTS ----
$filter = $_GET['status'] ?? '';
$where = '';
if ($filter) $where = "WHERE rp.status = " . $pdo->quote($filter);
if ($role === 'tenant') {
    $ts = $pdo->prepare("SELECT id FROM tenants WHERE user_id=?"); $ts->execute([currentUser()['id']]); $tr = $ts->fetch();
    if ($tr) $where = "WHERE rp.tenant_id = " . $tr['id'];
}
$payments = $pdo->query("SELECT rp.*, t.full_name as tenant_name, p.prop_code, p.location FROM rent_payments rp JOIN tenants t ON rp.tenant_id=t.id JOIN properties p ON rp.property_id=p.id $where ORDER BY rp.created_at DESC")->fetchAll();

// Summary stats
$approved = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='Approved'")->fetchColumn();
$pending_cnt = $pdo->query("SELECT COUNT(*) FROM rent_payments WHERE status='Pending'")->fetchColumn();
$this_month  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='Approved' AND MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetchColumn();

// For add form
$active_tenants = $pdo->query("SELECT t.id, t.tenant_code, t.full_name, t.property_id, p.prop_code, p.monthly_rent FROM tenants t JOIN properties p ON t.property_id=p.id WHERE t.status='Active' ORDER BY t.full_name")->fetchAll();

include __DIR__ . '/../includes/header.php';

// ---- RECEIPT VIEW ----
if ($receipt_data):
?>
<div class="no-print" style="margin-bottom:16px;display:flex;gap:10px">
    <a href="/bemak/pages/payments.php" class="btn btn-outline btn-sm">← Back to Payments</a>
    <button onclick="printReceipt()" class="btn btn-primary btn-sm">🖨️ Print Receipt</button>
</div>

<div class="card" style="max-width:500px;margin:0 auto">
    <div class="card-body">
        <div id="receipt-content">
            <div class="receipt-header">
                <h2>BEMAK REAL ESTATE AGENCY</h2>
                <div>P.O Box 54, Nanyuki Town, Kenya</div>
                <div>Tel: +254 700 000000</div>
                <div style="margin-top:10px;font-size:16px;font-weight:800">OFFICIAL RENT RECEIPT</div>
                <?php if ($receipt_data['status'] !== 'Approved'): ?>
                <div style="color:red;font-weight:700;font-size:12px">*** <?= h($receipt_data['status']) ?> — NOT VALID ***</div>
                <?php endif; ?>
            </div>
            <div class="receipt-row"><span>Receipt No:</span> <strong><?= h($receipt_data['receipt_no']) ?></strong></div>
            <div class="receipt-row"><span>Date:</span> <span><?= h($receipt_data['payment_date']) ?></span></div>
            <div class="receipt-row"><span>Period:</span> <span><?= h($receipt_data['period_month']) ?></span></div>
            <hr style="border:none;border-top:1px dashed #ccc;margin:8px 0">
            <div class="receipt-row"><span>Tenant Name:</span> <span><?= h($receipt_data['tenant_name']) ?></span></div>
            <div class="receipt-row"><span>National ID:</span> <span><?= h($receipt_data['national_id']) ?></span></div>
            <div class="receipt-row"><span>Phone:</span> <span><?= h($receipt_data['tenant_phone']) ?></span></div>
            <hr style="border:none;border-top:1px dashed #ccc;margin:8px 0">
            <div class="receipt-row"><span>Property Code:</span> <span><?= h($receipt_data['prop_code']) ?></span></div>
            <div class="receipt-row"><span>Property Type:</span> <span><?= h($receipt_data['property_type']) ?></span></div>
            <div class="receipt-row"><span>Location:</span> <span><?= h($receipt_data['location']) ?></span></div>
            <hr style="border:none;border-top:1px dashed #ccc;margin:8px 0">
            <div class="receipt-row"><span>Payment Method:</span> <span><?= h($receipt_data['method']) ?></span></div>
            <?php if ($receipt_data['reference_no']): ?>
            <div class="receipt-row"><span>Reference No:</span> <span><?= h($receipt_data['reference_no']) ?></span></div>
            <?php endif; ?>
            <div class="receipt-row total"><span>AMOUNT PAID:</span> <strong>KES <?= number_format($receipt_data['amount'], 2) ?></strong></div>
            <div class="receipt-footer">
                <div>Recorded by: <?= h($receipt_data['recorded_by_name'] ?? '—') ?></div>
                <?php if ($receipt_data['approved_by_name']): ?>
                <div>Approved by: <?= h($receipt_data['approved_by_name']) ?> on <?= h(substr($receipt_data['approved_at'],0,10)) ?></div>
                <?php endif; ?>
                <div style="margin-top:10px;font-weight:700">✅ Thank you for your payment!</div>
                <div style="margin-top:4px">This is an official receipt from Bemak Real Estate Agency.</div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>

<!-- STATS -->
<div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:18px">
    <div class="stat-card"><div class="stat-icon green">💰</div><div class="stat-info"><div class="label">Total Approved</div><div class="value" style="font-size:17px"><?= money($approved) ?></div></div></div>
    <div class="stat-card"><div class="stat-icon yellow">⏳</div><div class="stat-info"><div class="label">Pending Approval</div><div class="value"><?= $pending_cnt ?></div></div></div>
    <div class="stat-card"><div class="stat-icon blue">📅</div><div class="stat-info"><div class="label">This Month</div><div class="value" style="font-size:17px"><?= money($this_month) ?></div></div></div>
</div>

<div class="card-header" style="background:#fff;border-radius:8px;border:1px solid var(--border);padding:14px 20px;margin-bottom:16px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="search-bar"><span class="ico">🔍</span><input type="text" placeholder="Search payments…" data-search-table="pay-table"></div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
        <?php foreach (['','Pending','Approved','Rejected'] as $st): ?>
        <a href="?status=<?= urlencode($st) ?>" class="btn btn-sm <?= $filter===$st?'btn-primary':'btn-outline' ?>"><?= $st ?: 'All' ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (hasRole(['admin','finance','clerk'])): ?>
    <button class="btn btn-primary btn-sm" style="margin-left:auto" onclick="openModal('addPayModal')">+ Record Payment</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><h3>Payment Records (<?= count($payments) ?>)</h3></div>
    <div class="table-responsive">
        <table class="data-table" id="pay-table">
            <thead>
                <tr><th>Receipt No.</th><th>Tenant</th><th>Property</th><th>Amount</th><th>Period</th><th>Date</th><th>Method</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($p['receipt_no']) ?></td>
                <td><?= h($p['tenant_name']) ?></td>
                <td><?= h($p['prop_code']) ?></td>
                <td class="fw-bold"><?= money($p['amount']) ?></td>
                <td><?= h($p['period_month']) ?></td>
                <td><?= h($p['payment_date']) ?></td>
                <td><?= h($p['method']) ?></td>
                <td><span class="badge badge-<?= $p['status']==='Approved'?'success':($p['status']==='Pending'?'warning':'danger') ?>"><?= h($p['status']) ?></span></td>
                <td style="white-space:nowrap">
                    <?php if ($p['status'] === 'Approved'): ?>
                    <a href="?receipt=<?= $p['id'] ?>" class="btn btn-success btn-sm btn-icon" title="View Receipt">🧾</a>
                    <?php endif; ?>
                    <?php if ($p['status'] === 'Pending' && hasRole(['admin','finance','supervisor'])): ?>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="approve"><input type="hidden" name="pay_id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm btn-icon" title="Approve" onclick="return confirm('Approve this payment?')">✅</button>
                    </form>
                    <form method="POST" style="display:inline"><input type="hidden" name="action" value="reject"><input type="hidden" name="pay_id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Reject" onclick="return confirm('Reject this payment?')">❌</button>
                    </form>
                    <?php endif; ?>
                    <?php if (isRole('admin')): ?>
                    <form method="POST" style="display:inline" id="del-pay-<?= $p['id'] ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="pay_id" value="<?= $p['id'] ?>">
                        <button type="button" class="btn btn-danger btn-sm btn-icon" onclick="confirmDelete('Delete this payment record?','del-pay-<?= $p['id'] ?>')" title="Delete">🗑</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?><tr><td colspan="9" class="no-data">No payments found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; // end receipt check ?>

<!-- ADD PAYMENT MODAL -->
<?php if (hasRole(['admin','finance','clerk'])): ?>
<div class="modal-overlay" id="addPayModal">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <h4>💰 Record Rent Payment</h4>
            <button class="modal-close" onclick="closeModal('addPayModal')">✕</button>
        </div>
        <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="modal-body">
            <div class="form-row col-1">
                <div class="form-group">
                    <label>Tenant <span class="req">*</span></label>
                    <select name="tenant_id" id="tenant_sel" class="form-control" required onchange="setPropertyFromTenant(this)">
                        <option value="">-- Select Tenant --</option>
                        <?php foreach ($active_tenants as $t): ?>
                        <option value="<?= $t['id'] ?>" data-propid="<?= $t['property_id'] ?>" data-rent="<?= $t['monthly_rent'] ?>" data-propcode="<?= h($t['prop_code']) ?>">
                            <?= h($t['tenant_code']) ?> — <?= h($t['full_name']) ?> (<?= h($t['prop_code']) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <input type="hidden" name="property_id" id="prop_id_hidden">
            <div class="form-row col-2">
                <div class="form-group">
                    <label>Amount (KES) <span class="req">*</span></label>
                    <div class="input-group"><span class="input-prefix">KES</span><input name="amount" id="amount_field" class="form-control" type="number" step="0.01" required></div>
                </div>
                <div class="form-group">
                    <label>Period <span class="req">*</span></label>
                    <input name="period_month" class="form-control" placeholder="e.g. August 2025" required value="<?= date('F Y') ?>">
                </div>
            </div>
            <div class="form-row col-2">
                <div class="form-group">
                    <label>Payment Date <span class="req">*</span></label>
                    <input name="payment_date" class="form-control auto-today" type="date" required>
                </div>
                <div class="form-group">
                    <label>Payment Method <span class="req">*</span></label>
                    <select name="method" class="form-control" onchange="togglePaymentRef(this)" required>
                        <option value="Cash">Cash</option>
                        <option value="Mpesa">Mpesa</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Cheque">Cheque</option>
                    </select>
                </div>
            </div>
            <div class="form-row col-1" id="ref-row" style="display:none">
                <div class="form-group">
                    <label id="ref-label">Reference No.</label>
                    <input name="reference_no" class="form-control" placeholder="Transaction reference number">
                </div>
            </div>
            <div class="form-row col-1">
                <div class="form-group"><label>Notes (Optional)</label><textarea name="notes" class="form-control" placeholder="Any additional notes…"></textarea></div>
            </div>
            <div class="alert alert-info" style="font-size:12px">ℹ️ Payment will be submitted as <strong>Pending</strong> and must be approved by Finance Officer or Admin before a receipt can be printed.</div>
        </div>
        <div class="modal-footer">
            <button type="submit" class="btn btn-primary">💾 Record Payment</button>
            <button type="button" class="btn btn-outline" onclick="closeModal('addPayModal')">Cancel</button>
        </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function setPropertyFromTenant(sel) {
    var opt = sel.options[sel.selectedIndex];
    document.getElementById('prop_id_hidden').value = opt.getAttribute('data-propid') || '';
    var rent = opt.getAttribute('data-rent') || '';
    if (rent) document.getElementById('amount_field').value = parseFloat(rent).toFixed(2);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
