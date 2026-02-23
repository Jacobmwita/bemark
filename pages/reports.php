<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireLogin();
requireRole(['admin','finance','supervisor']);
define('PAGE_TITLE', 'Reports');
define('PAGE_ICON', '📈');

$type   = $_GET['type']  ?? 'payments';
$month  = $_GET['month'] ?? date('m');
$year   = $_GET['year']  ?? date('Y');

// ---- REPORT DATA ----
$report_data = [];
$report_title = '';
$totals = [];

if ($type === 'payments') {
    $report_title = "Rent Collection Report — " . date('F Y', mktime(0,0,0,$month,1,$year));
    $stmt = $pdo->prepare("SELECT rp.receipt_no, t.full_name as tenant, t.national_id, p.prop_code, p.location, rp.amount, rp.payment_date, rp.period_month, rp.method, rp.status, u.full_name as recorded_by FROM rent_payments rp JOIN tenants t ON rp.tenant_id=t.id JOIN properties p ON rp.property_id=p.id LEFT JOIN users u ON rp.recorded_by=u.id WHERE MONTH(rp.payment_date)=? AND YEAR(rp.payment_date)=? ORDER BY rp.payment_date");
    $stmt->execute([$month, $year]);
    $report_data = $stmt->fetchAll();
    $totals['total']    = array_sum(array_column(array_filter($report_data, fn($r) => $r['status']==='Approved'), 'amount'));
    $totals['pending']  = array_sum(array_column(array_filter($report_data, fn($r) => $r['status']==='Pending'), 'amount'));
    $totals['count']    = count($report_data);
}
elseif ($type === 'occupancy') {
    $report_title = "Property Occupancy Report — " . date('F Y', mktime(0,0,0,$month,1,$year));
    $report_data = $pdo->query("SELECT p.prop_code, p.property_type, p.location, p.size_desc, p.monthly_rent, p.status, po.full_name as owner, t.full_name as tenant, t.move_in_date FROM properties p LEFT JOIN property_owners po ON p.owner_id=po.id LEFT JOIN tenants t ON p.id=t.property_id AND t.status='Active' ORDER BY p.status, p.prop_code")->fetchAll();
    $totals['total']    = count($report_data);
    $totals['occupied'] = count(array_filter($report_data, fn($r) => $r['status']==='Occupied'));
    $totals['available']= count(array_filter($report_data, fn($r) => $r['status']==='Available'));
    $totals['maint']    = count(array_filter($report_data, fn($r) => $r['status']==='Maintenance'));
}
elseif ($type === 'tenants') {
    $report_title = "Tenant Summary Report — " . date('F Y', mktime(0,0,0,$month,1,$year));
    $report_data = $pdo->query("SELECT t.tenant_code, t.full_name, t.national_id, t.phone, t.email, p.prop_code, p.location, p.monthly_rent, t.move_in_date, t.deposit_amount, t.status FROM tenants t LEFT JOIN properties p ON t.property_id=p.id ORDER BY t.status, t.full_name")->fetchAll();
    $totals['total']    = count($report_data);
    $totals['active']   = count(array_filter($report_data, fn($r) => $r['status']==='Active'));
    $totals['cleared']  = count(array_filter($report_data, fn($r) => $r['status']==='Cleared'));
    $totals['deposits'] = array_sum(array_column(array_filter($report_data, fn($r) => $r['status']==='Active'), 'deposit_amount'));
}
elseif ($type === 'maintenance') {
    $report_title = "Maintenance Report — " . date('F Y', mktime(0,0,0,$month,1,$year));
    $stmt = $pdo->prepare("SELECT m.request_code, p.prop_code, p.location, m.issue_title, m.priority, m.status, m.reported_date, m.resolved_date, m.cost, m.assigned_to FROM maintenance_requests m JOIN properties p ON m.property_id=p.id WHERE MONTH(m.reported_date)=? AND YEAR(m.reported_date)=? ORDER BY FIELD(m.priority,'Urgent','High','Medium','Low')");
    $stmt->execute([$month, $year]);
    $report_data = $stmt->fetchAll();
    $totals['total']    = count($report_data);
    $totals['resolved'] = count(array_filter($report_data, fn($r) => $r['status']==='Resolved'));
    $totals['cost']     = array_sum(array_column($report_data, 'cost'));
}
elseif ($type === 'financial') {
    $report_title = "Financial Summary — " . date('F Y', mktime(0,0,0,$month,1,$year));
    // Monthly revenue for each month in selected year
    $report_data = [];
    for ($m = 1; $m <= 12; $m++) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM rent_payments WHERE status='Approved' AND MONTH(payment_date)=? AND YEAR(payment_date)=?");
        $stmt->execute([$m, $year]);
        $amt = (float)$stmt->fetchColumn();
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM rent_payments WHERE status='Approved' AND MONTH(payment_date)=? AND YEAR(payment_date)=?");
        $cnt->execute([$m, $year]);
        $report_data[] = ['month' => date('F', mktime(0,0,0,$m,1,$year)), 'amount' => $amt, 'count' => $cnt->fetchColumn()];
    }
    $totals['annual'] = array_sum(array_column($report_data, 'amount'));
}

$months = [];
for ($m = 1; $m <= 12; $m++) $months[$m] = date('F', mktime(0,0,0,$m,1,2000));
$years = range(date('Y')-2, date('Y')+1);

include __DIR__ . '/../includes/header.php';
?>

<!-- REPORT FILTER BAR -->
<div class="card mb-3" style="margin-bottom:18px">
    <div class="card-body">
        <form method="GET" style="display:flex;align-items:flex-end;gap:14px;flex-wrap:wrap">
            <div class="form-group mb-0">
                <label>Report Type</label>
                <select name="type" class="form-control" style="min-width:220px">
                    <?php foreach (['payments'=>'Rent Collection','occupancy'=>'Property Occupancy','tenants'=>'Tenant Summary','maintenance'=>'Maintenance Report','financial'=>'Financial Summary (Annual)'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= $type===$v?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-0">
                <label>Month</label>
                <select name="month" class="form-control">
                    <?php foreach ($months as $n=>$name): ?><option value="<?= $n ?>" <?= $month==$n?'selected':'' ?>><?= $name ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group mb-0">
                <label>Year</label>
                <select name="year" class="form-control">
                    <?php foreach ($years as $y): ?><option value="<?= $y ?>" <?= $year==$y?'selected':'' ?>><?= $y ?></option><?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">📊 Generate</button>
            <button type="button" class="btn btn-outline" onclick="printPage()">🖨️ Print Report</button>
        </form>
    </div>
</div>

<!-- REPORT OUTPUT -->
<div class="card" id="report-area">
    <div class="card-header">
        <h3><?= h($report_title) ?></h3>
        <span class="text-muted fs-sm">Generated: <?= date('d/m/Y H:i') ?> by <?= h(currentUser()['name']) ?></span>
    </div>
    <div class="card-body">
        <!-- REPORT HEADER -->
        <div style="text-align:center;margin-bottom:20px" class="no-print-header">
            <h2 style="font-size:18px;color:var(--primary-dk)">BEMAK REAL ESTATE AGENCY</h2>
            <div style="font-size:13px;color:var(--text-muted)">P.O Box 54, Nanyuki Town, Kenya &nbsp;|&nbsp; <?= h($report_title) ?></div>
        </div>

        <!-- SUMMARY CARDS -->
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px">
            <?php if ($type === 'payments'): ?>
                <div style="background:#eafaf1;border:1px solid #abebc6;border-radius:8px;padding:12px 20px;min-width:150px"><div style="font-size:11px;color:#1a6b3a;font-weight:700">APPROVED AMOUNT</div><div style="font-size:22px;font-weight:800;color:#1a6b3a"><?= money($totals['total']) ?></div></div>
                <div style="background:#fef9e7;border:1px solid #f9e79f;border-radius:8px;padding:12px 20px;min-width:150px"><div style="font-size:11px;color:#8a6000;font-weight:700">PENDING AMOUNT</div><div style="font-size:22px;font-weight:800;color:#8a6000"><?= money($totals['pending']) ?></div></div>
                <div style="background:#eaf4fb;border:1px solid #aed6f1;border-radius:8px;padding:12px 20px;min-width:150px"><div style="font-size:11px;color:#1a5276;font-weight:700">TOTAL RECORDS</div><div style="font-size:22px;font-weight:800;color:#1a5276"><?= $totals['count'] ?></div></div>
            <?php elseif ($type === 'occupancy'): ?>
                <div style="background:#eaf4fb;border:1px solid #aed6f1;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a5276;font-weight:700">TOTAL</div><div style="font-size:22px;font-weight:800;color:#1a5276"><?= $totals['total'] ?></div></div>
                <div style="background:#fef9e7;border:1px solid #f9e79f;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#8a6000;font-weight:700">OCCUPIED</div><div style="font-size:22px;font-weight:800;color:#8a6000"><?= $totals['occupied'] ?></div></div>
                <div style="background:#eafaf1;border:1px solid #abebc6;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a6b3a;font-weight:700">AVAILABLE</div><div style="font-size:22px;font-weight:800;color:#1a6b3a"><?= $totals['available'] ?></div></div>
                <div style="background:#fdf3f2;border:1px solid #f5b7b1;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#922b21;font-weight:700">MAINTENANCE</div><div style="font-size:22px;font-weight:800;color:#922b21"><?= $totals['maint'] ?></div></div>
            <?php elseif ($type === 'tenants'): ?>
                <div style="background:#eaf4fb;border:1px solid #aed6f1;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a5276;font-weight:700">TOTAL</div><div style="font-size:22px;font-weight:800;color:#1a5276"><?= $totals['total'] ?></div></div>
                <div style="background:#eafaf1;border:1px solid #abebc6;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a6b3a;font-weight:700">ACTIVE</div><div style="font-size:22px;font-weight:800;color:#1a6b3a"><?= $totals['active'] ?></div></div>
                <div style="background:#eafaf1;border:1px solid #abebc6;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a6b3a;font-weight:700">TOTAL DEPOSITS</div><div style="font-size:22px;font-weight:800;color:#1a6b3a"><?= money($totals['deposits']) ?></div></div>
            <?php elseif ($type === 'financial'): ?>
                <div style="background:#eafaf1;border:1px solid #abebc6;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a6b3a;font-weight:700">ANNUAL TOTAL (<?= $year ?>)</div><div style="font-size:22px;font-weight:800;color:#1a6b3a"><?= money($totals['annual']) ?></div></div>
            <?php elseif ($type === 'maintenance'): ?>
                <div style="background:#eaf4fb;border:1px solid #aed6f1;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a5276;font-weight:700">TOTAL REQUESTS</div><div style="font-size:22px;font-weight:800"><?= $totals['total'] ?></div></div>
                <div style="background:#eafaf1;border:1px solid #abebc6;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#1a6b3a;font-weight:700">RESOLVED</div><div style="font-size:22px;font-weight:800;color:#1a6b3a"><?= $totals['resolved'] ?></div></div>
                <div style="background:#fef9e7;border:1px solid #f9e79f;border-radius:8px;padding:12px 20px"><div style="font-size:11px;color:#8a6000;font-weight:700">TOTAL COST</div><div style="font-size:22px;font-weight:800;color:#8a6000"><?= money($totals['cost']) ?></div></div>
            <?php endif; ?>
        </div>

        <!-- REPORT TABLE -->
        <div class="table-responsive">
        <?php if ($type === 'payments'): ?>
        <table class="report-table">
            <thead><tr><th>#</th><th>Receipt No.</th><th>Tenant</th><th>National ID</th><th>Property</th><th>Period</th><th>Amount (KES)</th><th>Method</th><th>Status</th></tr></thead>
            <tbody>
            <?php $n=0; foreach ($report_data as $r): $n++; ?>
            <tr><td><?= $n ?></td><td><?= h($r['receipt_no']) ?></td><td><?= h($r['tenant']) ?></td><td><?= h($r['national_id']) ?></td><td><?= h($r['prop_code']) ?></td><td><?= h($r['period_month']) ?></td><td style="text-align:right"><?= number_format($r['amount'],2) ?></td><td><?= h($r['method']) ?></td><td><?= h($r['status']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="6"><strong>TOTALS</strong></td><td style="text-align:right"><strong><?= number_format($totals['total'],2) ?></strong></td><td colspan="2"></td></tr></tfoot>
        </table>
        <?php elseif ($type === 'occupancy'): ?>
        <table class="report-table">
            <thead><tr><th>#</th><th>Code</th><th>Type</th><th>Location</th><th>Size</th><th>Monthly Rent (KES)</th><th>Status</th><th>Owner</th><th>Current Tenant</th></tr></thead>
            <tbody>
            <?php $n=0; foreach ($report_data as $r): $n++; ?>
            <tr><td><?= $n ?></td><td><?= h($r['prop_code']) ?></td><td><?= h($r['property_type']) ?></td><td><?= h($r['location']) ?></td><td><?= h($r['size_desc']??'—') ?></td><td style="text-align:right"><?= number_format($r['monthly_rent'],2) ?></td><td><?= h($r['status']) ?></td><td><?= h($r['owner']??'—') ?></td><td><?= h($r['tenant']??'Vacant') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php elseif ($type === 'tenants'): ?>
        <table class="report-table">
            <thead><tr><th>#</th><th>Code</th><th>Full Name</th><th>National ID</th><th>Phone</th><th>Property</th><th>Monthly Rent</th><th>Deposit</th><th>Move-In</th><th>Status</th></tr></thead>
            <tbody>
            <?php $n=0; foreach ($report_data as $r): $n++; ?>
            <tr><td><?= $n ?></td><td><?= h($r['tenant_code']) ?></td><td><?= h($r['full_name']) ?></td><td><?= h($r['national_id']) ?></td><td><?= h($r['phone']) ?></td><td><?= h($r['prop_code']??'—') ?></td><td style="text-align:right"><?= number_format($r['monthly_rent']??0,2) ?></td><td style="text-align:right"><?= number_format($r['deposit_amount'],2) ?></td><td><?= h($r['move_in_date']??'—') ?></td><td><?= h($r['status']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php elseif ($type === 'financial'): ?>
        <table class="report-table">
            <thead><tr><th>Month</th><th>Payments Count</th><th>Amount Collected (KES)</th></tr></thead>
            <tbody>
            <?php foreach ($report_data as $r): ?>
            <tr><td><?= h($r['month']) ?></td><td><?= $r['count'] ?></td><td style="text-align:right"><?= number_format($r['amount'],2) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td><strong>ANNUAL TOTAL <?= $year ?></strong></td><td></td><td style="text-align:right"><strong><?= number_format($totals['annual'],2) ?></strong></td></tr></tfoot>
        </table>
        <?php elseif ($type === 'maintenance'): ?>
        <table class="report-table">
            <thead><tr><th>#</th><th>Code</th><th>Property</th><th>Issue</th><th>Priority</th><th>Status</th><th>Reported</th><th>Resolved</th><th>Cost (KES)</th></tr></thead>
            <tbody>
            <?php $n=0; foreach ($report_data as $r): $n++; ?>
            <tr><td><?= $n ?></td><td><?= h($r['request_code']) ?></td><td><?= h($r['prop_code']) ?></td><td><?= h($r['issue_title']) ?></td><td><?= h($r['priority']) ?></td><td><?= h($r['status']) ?></td><td><?= h($r['reported_date']) ?></td><td><?= h($r['resolved_date']??'—') ?></td><td style="text-align:right"><?= number_format($r['cost'],2) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="8"><strong>TOTAL REPAIR COST</strong></td><td style="text-align:right"><strong><?= number_format($totals['cost'],2) ?></strong></td></tr></tfoot>
        </table>
        <?php endif; ?>
        </div>

        <?php if (!$report_data && $type !== 'financial'): ?>
        <div class="no-data">No data found for the selected period.</div>
        <?php endif; ?>

        <div style="margin-top:24px;font-size:11px;color:var(--text-muted);border-top:1px solid var(--border);padding-top:12px">
            Generated by <?= h(currentUser()['name']) ?> on <?= date('d F Y, H:i') ?> &nbsp;|&nbsp; Bemak Real Estate Agency Management System
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
