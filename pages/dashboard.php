<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
define('PAGE_TITLE', 'Dashboard');
define('PAGE_ICON', '📊');
$u = currentUser();
$role = $u['role'];

// ---- STATS ----
$totalProps    = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn();
$occupied      = $pdo->query("SELECT COUNT(*) FROM properties WHERE status='Occupied'")->fetchColumn();
$available     = $pdo->query("SELECT COUNT(*) FROM properties WHERE status='Available'")->fetchColumn();
$activeTenants = $pdo->query("SELECT COUNT(*) FROM tenants WHERE status='Active'")->fetchColumn();
$pendingInq    = $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status='Pending'")->fetchColumn();
$pendingMaint  = $pdo->query("SELECT COUNT(*) FROM maintenance_requests WHERE status IN ('Pending','In Progress')")->fetchColumn();

// Finance stats
$monthRevenue = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='Approved' AND MONTH(payment_date)=MONTH(NOW()) AND YEAR(payment_date)=YEAR(NOW())")->fetchColumn();
$pendingPayments = $pdo->query("SELECT COUNT(*) FROM rent_payments WHERE status='Pending'")->fetchColumn();
$totalRevenue  = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='Approved'")->fetchColumn();

// Tenant-specific: get their property
$myProp = null; $myPayments = [];
if ($role === 'tenant') {
    $ts = $pdo->prepare("SELECT t.*, p.prop_code, p.location, p.property_type, p.monthly_rent FROM tenants t LEFT JOIN properties p ON t.property_id=p.id WHERE t.user_id=?");
    $ts->execute([$u['id']]);
    $myProp = $ts->fetch();
    if ($myProp) {
        $ps = $pdo->prepare("SELECT rp.*, p.prop_code FROM rent_payments rp JOIN properties p ON rp.property_id=p.id WHERE rp.tenant_id=? ORDER BY rp.payment_date DESC LIMIT 5");
        $ps->execute([$myProp['id']]);
        $myPayments = $ps->fetchAll();
    }
}

// Recent payments
$recentPayments = $pdo->query("SELECT rp.*, t.full_name as tenant_name, p.prop_code FROM rent_payments rp JOIN tenants t ON rp.tenant_id=t.id JOIN properties p ON rp.property_id=p.id ORDER BY rp.created_at DESC LIMIT 6")->fetchAll();

// Monthly revenue for chart (last 7 months)
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $y = date('Y', strtotime("-$i months"));
    $m = date('m', strtotime("-$i months"));
    $lbl = date('M', strtotime("-$i months"));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='Approved' AND YEAR(payment_date)=? AND MONTH(payment_date)=?");
    $stmt->execute([$y, $m]);
    $chartData[] = ['label' => $lbl, 'value' => (float)$stmt->fetchColumn()];
}
$maxVal = max(array_column($chartData, 'value') ?: [1]);

include __DIR__ . '/../includes/header.php';
?>

<?php if ($role === 'tenant' && $myProp): ?>
<!-- TENANT DASHBOARD -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">🏠</div>
        <div class="stat-info">
            <div class="label">My Property</div>
            <div class="value" style="font-size:16px"><?= h($myProp['prop_code']) ?></div>
            <div class="sub"><?= h($myProp['property_type']) ?> — <?= h($myProp['location']) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">💰</div>
        <div class="stat-info">
            <div class="label">Monthly Rent</div>
            <div class="value"><?= money($myProp['monthly_rent']) ?></div>
            <div class="sub">Per month</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow">📅</div>
        <div class="stat-info">
            <div class="label">Move-In Date</div>
            <div class="value" style="font-size:16px"><?= h($myProp['move_in_date']) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon <?= $myProp['status']==='Active'?'green':'red' ?>">👤</div>
        <div class="stat-info">
            <div class="label">My Status</div>
            <div class="value" style="font-size:18px"><?= h($myProp['status']) ?></div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header"><h3>My Recent Payments</h3></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Receipt</th><th>Amount</th><th>Date</th><th>Method</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($myPayments as $p): ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($p['receipt_no']) ?></td>
                <td><?= money($p['amount']) ?></td>
                <td><?= h($p['payment_date']) ?></td>
                <td><?= h($p['method']) ?></td>
                <td><span class="badge badge-<?= $p['status']==='Approved'?'success':($p['status']==='Pending'?'warning':'danger') ?>"><?= h($p['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$myPayments): ?><tr><td colspan="5" class="no-data">No payments recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<!-- STAFF DASHBOARD -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue">🏠</div>
        <div class="stat-info">
            <div class="label">Total Properties</div>
            <div class="value"><?= $totalProps ?></div>
            <div class="sub"><?= $occupied ?> Occupied · <?= $available ?> Available</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">👥</div>
        <div class="stat-info">
            <div class="label">Active Tenants</div>
            <div class="value"><?= $activeTenants ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon yellow">💰</div>
        <div class="stat-info">
            <div class="label">This Month Revenue</div>
            <div class="value" style="font-size:18px"><?= money($monthRevenue) ?></div>
            <div class="sub"><?= $pendingPayments ?> pending approvals</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon red">🔔</div>
        <div class="stat-info">
            <div class="label">Pending Inquiries</div>
            <div class="value"><?= $pendingInq ?></div>
            <div class="sub"><?= $pendingMaint ?> maintenance open</div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:20px">
    <!-- Monthly Revenue Chart -->
    <div class="card mb-0">
        <div class="card-header"><h3>Monthly Rent Collection</h3><span class="fs-sm text-muted">Last 7 months</span></div>
        <div class="card-body">
            <div class="chart-bar-wrap">
                <?php foreach ($chartData as $d):
                    $pct = $maxVal > 0 ? round(($d['value']/$maxVal)*100) : 0;
                ?>
                <div class="chart-bar-col">
                    <div class="bar" style="height:<?= $pct ?>%"></div>
                    <div class="lbl"><?= $d['label'] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;justify-content:space-between;margin-top:10px;font-size:11px;color:var(--text-muted)">
                <span>Total All Time: <strong><?= money($totalRevenue) ?></strong></span>
                <span>This Month: <strong style="color:var(--success-lt)"><?= money($monthRevenue) ?></strong></span>
            </div>
        </div>
    </div>
    <!-- Property Status -->
    <div class="card mb-0">
        <div class="card-header"><h3>Property Status</h3></div>
        <div class="card-body">
            <?php
            $statuses = [
                ['label'=>'Occupied',    'count'=>$occupied,                'color'=>'#f39c12','icon'=>'🔑'],
                ['label'=>'Available',   'count'=>$available,               'color'=>'#27ae60','icon'=>'✅'],
                ['label'=>'Maintenance', 'count'=>$totalProps-$occupied-$available,'color'=>'#e74c3c','icon'=>'🔧'],
            ];
            foreach ($statuses as $s):
                $pct = $totalProps > 0 ? round($s['count']/$totalProps*100) : 0;
            ?>
            <div style="margin-bottom:16px">
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px">
                    <span><?= $s['icon'] ?> <?= $s['label'] ?></span>
                    <span class="fw-bold"><?= $s['count'] ?> (<?= $pct ?>%)</span>
                </div>
                <div style="height:8px;background:#eee;border-radius:4px;overflow:hidden">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $s['color'] ?>;border-radius:4px;transition:width .6s"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:20px;font-size:12px;color:var(--text-muted)">Total: <strong><?= $totalProps ?> properties</strong></div>
        </div>
    </div>
</div>

<!-- Recent Payments -->
<div class="card">
    <div class="card-header">
        <h3>Recent Payments</h3>
        <?php if (hasRole(['admin','finance','supervisor'])): ?>
        <a href="/bemak/pages/payments.php" class="btn btn-outline btn-sm">View All</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Receipt No.</th><th>Tenant</th><th>Property</th><th>Amount</th><th>Date</th><th>Method</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recentPayments as $p): ?>
            <tr>
                <td class="fw-bold text-primary"><?= h($p['receipt_no']) ?></td>
                <td><?= h($p['tenant_name']) ?></td>
                <td><?= h($p['prop_code']) ?></td>
                <td><?= money($p['amount']) ?></td>
                <td><?= h($p['payment_date']) ?></td>
                <td><?= h($p['method']) ?></td>
                <td><span class="badge badge-<?= $p['status']==='Approved'?'success':($p['status']==='Pending'?'warning':'danger') ?>"><?= h($p['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$recentPayments): ?><tr><td colspan="7" class="no-data">No payments yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
