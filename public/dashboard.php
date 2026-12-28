<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_login();
$pageTitle = 'Dashboard';
$pdo = db();
$companyId = (int) current_user()['company_id'];

$propertyCounts = $pdo->prepare(
    'SELECT COUNT(*) total,
            COALESCE(SUM(status IN ("Available","For Sale","For Rent")),0) available,
            COALESCE(SUM(status="Reserved"),0) reserved,
            COALESCE(SUM(status="Sold"),0) sold,
            COALESCE(SUM(status="Rented"),0) rented,
            COALESCE(SUM(status="Under Maintenance"),0) maintenance
     FROM properties WHERE company_id=?'
);
$propertyCounts->execute([$companyId]);
$counts = $propertyCounts->fetch() ?: [];

$salesStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(CASE WHEN sale_status!="Cancelled" THEN selling_price ELSE 0 END),0) gross,
            COALESCE(SUM(CASE WHEN sale_status!="Cancelled" THEN remaining_balance ELSE 0 END),0) receivable,
            COUNT(*) transactions
     FROM sales WHERE company_id=?'
);
$salesStmt->execute([$companyId]);
$sales = $salesStmt->fetch() ?: [];

$collectionsStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(amount),0) FROM payments
     WHERE company_id=? AND status="Posted"
       AND payment_date>=DATE_FORMAT(CURDATE(),"%Y-%m-01")
       AND payment_date<DATE_ADD(DATE_FORMAT(CURDATE(),"%Y-%m-01"),INTERVAL 1 MONTH)'
);
$collectionsStmt->execute([$companyId]);
$monthlyCollections = (float) $collectionsStmt->fetchColumn();

$overdueStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(remaining_balance),0) amount, COUNT(*) overdue_count
     FROM payment_schedules
     WHERE company_id=? AND remaining_balance>0 AND due_date<CURDATE()'
);
$overdueStmt->execute([$companyId]);
$overdue = $overdueStmt->fetch() ?: [];

$leasesStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(CASE WHEN lease_status="Active" THEN monthly_rent ELSE 0 END),0) monthly_rent,
            COUNT(CASE WHEN lease_status="Active" THEN 1 END) active_leases
     FROM lease_contracts WHERE company_id=?'
);
$leasesStmt->execute([$companyId]);
$leases = $leasesStmt->fetch() ?: [];

$customersStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM customers WHERE company_id=? AND customer_status="Active"'
);
$customersStmt->execute([$companyId]);
$activeCustomers = (int) $customersStmt->fetchColumn();

$agentsStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM agents WHERE company_id=? AND employment_status="Active"'
);
$agentsStmt->execute([$companyId]);
$activeAgents = (int) $agentsStmt->fetchColumn();

$leadsStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM leads WHERE company_id=? AND inquiry_status NOT IN ("Converted","Lost")'
);
$leadsStmt->execute([$companyId]);
$openLeads = (int) $leadsStmt->fetchColumn();

$upcomingStmt = $pdo->prepare(
    'SELECT ps.schedule_number, ps.due_date, ps.remaining_balance,
            CONCAT(c.first_name," ",c.last_name) customer_name
     FROM payment_schedules ps
     JOIN customers c ON c.id=ps.customer_id
     WHERE ps.company_id=? AND ps.remaining_balance>0
       AND ps.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)
     ORDER BY ps.due_date LIMIT 6'
);
$upcomingStmt->execute([$companyId]);
$upcoming = $upcomingStmt->fetchAll();

$overdueRowsStmt = $pdo->prepare(
    'SELECT ps.schedule_number, ps.due_date, ps.remaining_balance,
            CONCAT(c.first_name," ",c.last_name) customer_name
     FROM payment_schedules ps
     JOIN customers c ON c.id=ps.customer_id
     WHERE ps.company_id=? AND ps.remaining_balance>0 AND ps.due_date<CURDATE()
     ORDER BY ps.due_date LIMIT 6'
);
$overdueRowsStmt->execute([$companyId]);
$overdueRows = $overdueRowsStmt->fetchAll();

$recentSalesStmt = $pdo->prepare(
    'SELECT s.sale_number,s.sale_date,s.selling_price,s.sale_status,
            CONCAT(c.first_name," ",c.last_name) customer_name,p.property_name
     FROM sales s JOIN customers c ON c.id=s.customer_id JOIN properties p ON p.id=s.property_id
     WHERE s.company_id=? ORDER BY s.created_at DESC LIMIT 6'
);
$recentSalesStmt->execute([$companyId]);
$recentSales = $recentSalesStmt->fetchAll();

$recentCollectionsStmt = $pdo->prepare(
    'SELECT payment_reference,payment_date,payment_type,payment_method,amount,status
     FROM payments WHERE company_id=? ORDER BY payment_date DESC LIMIT 6'
);
$recentCollectionsStmt->execute([$companyId]);
$recentCollections = $recentCollectionsStmt->fetchAll();

$trend = [];
$maxTrend = 1;
for ($i=5; $i>=0; $i--) {
    $monthStart = date('Y-m-01', strtotime("-{$i} months"));
    $monthEnd = date('Y-m-t', strtotime("-{$i} months"));
    $salesTrend = $pdo->prepare(
        'SELECT COALESCE(SUM(selling_price),0) FROM sales
         WHERE company_id=? AND sale_status!="Cancelled" AND sale_date BETWEEN ? AND ?'
    );
    $salesTrend->execute([$companyId,$monthStart,$monthEnd]);
    $salesValue = (float) $salesTrend->fetchColumn();
    $collectionTrend = $pdo->prepare(
        'SELECT COALESCE(SUM(amount),0) FROM payments
         WHERE company_id=? AND status="Posted" AND DATE(payment_date) BETWEEN ? AND ?'
    );
    $collectionTrend->execute([$companyId,$monthStart,$monthEnd]);
    $collectionValue = (float) $collectionTrend->fetchColumn();
    $trend[] = ['label'=>date('M',strtotime($monthStart)),'sales'=>$salesValue,'collections'=>$collectionValue];
    $maxTrend = max($maxTrend,$salesValue,$collectionValue);
}

$totalProperties = (int) ($counts['total'] ?? 0);
$availableProperties = (int) ($counts['available'] ?? 0);
$reservedProperties = (int) ($counts['reserved'] ?? 0);
$soldProperties = (int) ($counts['sold'] ?? 0);
$rentedProperties = (int) ($counts['rented'] ?? 0);
$maintenanceProperties = (int) ($counts['maintenance'] ?? 0);

require dirname(__DIR__) . '/includes/header.php';
require dirname(__DIR__) . '/includes/sidebar.php';
require dirname(__DIR__) . '/includes/navbar.php';
?>
<main class="main-content dashboard-page">
    <div class="page-heading dashboard-heading">
        <div>
            <p class="eyebrow">Operations overview</p>
            <h1>Good <?= date('H') < 12 ? 'morning' : (date('H') < 18 ? 'afternoon' : 'evening') ?>, <?= e(current_user()['full_name']) ?></h1>
        </div>
        <div class="dashboard-date"><?= e(date('l, F j, Y')) ?></div>
    </div>

    <section class="kpi-grid">
        <article class="kpi-card kpi-primary">
            <div><span>Total Properties</span><strong><?= number_format($totalProperties) ?></strong></div>
            <div class="kpi-icon">P</div>
        </article>
        <article class="kpi-card">
            <div><span>Gross Sales</span><strong><?= money($sales['gross'] ?? 0) ?></strong></div>
            <div class="kpi-icon kpi-tan">S</div>
        </article>
        <article class="kpi-card">
            <div><span>Month Collections</span><strong><?= money($monthlyCollections) ?></strong></div>
            <div class="kpi-icon kpi-green">C</div>
        </article>
        <article class="kpi-card">
            <div><span>Outstanding</span><strong><?= money($sales['receivable'] ?? 0) ?></strong></div>
            <div class="kpi-icon kpi-blue">R</div>
        </article>
        <article class="kpi-card kpi-danger-card">
            <div><span>Overdue</span><strong><?= money($overdue['amount'] ?? 0) ?></strong></div>
            <div class="kpi-icon kpi-red">!</div>
        </article>
        <article class="kpi-card">
            <div><span>Monthly Rent</span><strong><?= money($leases['monthly_rent'] ?? 0) ?></strong></div>
            <div class="kpi-icon kpi-purple">R</div>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel chart-panel">
            <div class="panel-heading">
                <div><p class="eyebrow">Financial trend</p><h2>Sales & Collections</h2></div>
                <div class="chart-legend"><span class="legend-sales">Sales</span><span class="legend-collections">Collections</span></div>
            </div>
            <div class="bar-chart" aria-label="Six-month sales and collection trend">
                <?php foreach ($trend as $item): ?>
                    <div class="bar-group">
                        <div class="bars">
                            <span class="bar bar-sales" title="<?= e(money($item['sales'])) ?>" style="height:<?= $item['sales'] > 0 ? max(8, round($item['sales']/$maxTrend*100)) : 3 ?>%"></span>
                            <span class="bar bar-collections" title="<?= e(money($item['collections'])) ?>" style="height:<?= $item['collections'] > 0 ? max(8, round($item['collections']/$maxTrend*100)) : 3 ?>%"></span>
                        </div>
                        <span class="bar-label"><?= e($item['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>

        <article class="panel inventory-panel">
            <div class="panel-heading"><div><p class="eyebrow">Portfolio</p><h2>Property Inventory</h2></div><strong><?= number_format($totalProperties) ?></strong></div>
            <div class="inventory-list">
                <?php
                $inventoryRows = [
                    ['Available', $availableProperties, 'available'],
                    ['Reserved', $reservedProperties, 'reserved'],
                    ['Sold', $soldProperties, 'sold'],
                    ['Rented', $rentedProperties, 'rented'],
                    ['Maintenance', $maintenanceProperties, 'maintenance']
                ];
                foreach ($inventoryRows as $row):
                    $percent = $totalProperties > 0 ? round($row[1]/$totalProperties*100) : 0;
                ?>
                <div class="inventory-row">
                    <div><span><?= e($row[0]) ?></span><strong><?= number_format($row[1]) ?></strong></div>
                    <div class="progress"><span class="progress-<?= e($row[2]) ?>" style="width:<?= $percent ?>%"></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </article>
    </section>

    <section class="dashboard-grid dashboard-grid-equal">
        <article class="panel">
            <div class="panel-heading"><div><p class="eyebrow">Attention required</p><h2>Overdue Payments</h2></div><span class="count-badge danger"><?= (int) ($overdue['overdue_count'] ?? 0) ?></span></div>
            <div class="activity-list">
                <?php foreach ($overdueRows as $row): ?>
                <div class="activity-row"><div class="activity-mark mark-red"></div><div><strong><?= e($row['customer_name']) ?></strong><span><?= e($row['schedule_number']) ?> · Due <?= e(date('M j, Y',strtotime($row['due_date']))) ?></span></div><strong class="activity-value danger-text"><?= money($row['remaining_balance']) ?></strong></div>
                <?php endforeach; ?>
                <?php if (!$overdueRows): ?><p class="empty-state">No overdue payments.</p><?php endif; ?>
            </div>
        </article>
        <article class="panel">
            <div class="panel-heading"><div><p class="eyebrow">Next 30 days</p><h2>Upcoming Payments</h2></div><span class="count-badge"><?= count($upcoming) ?></span></div>
            <div class="activity-list">
                <?php foreach ($upcoming as $row): ?>
                <div class="activity-row"><div class="activity-mark mark-tan"></div><div><strong><?= e($row['customer_name']) ?></strong><span><?= e($row['schedule_number']) ?> · Due <?= e(date('M j, Y',strtotime($row['due_date']))) ?></span></div><strong class="activity-value"><?= money($row['remaining_balance']) ?></strong></div>
                <?php endforeach; ?>
                <?php if (!$upcoming): ?><p class="empty-state">No upcoming payments.</p><?php endif; ?>
            </div>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel">
            <div class="panel-heading"><div><p class="eyebrow">Latest activity</p><h2>Recent Sales</h2></div><a class="text-link" href="<?= e(BASE_PATH) ?>/modules/sales/index.php">View all</a></div>
            <div class="table-scroll"><table><thead><tr><th>Reference</th><th>Customer / Property</th><th>Amount</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recentSales as $row): ?>
                <tr><td><strong><?= e($row['sale_number']) ?></strong><span class="table-subtext"><?= e(date('M j, Y',strtotime($row['sale_date']))) ?></span></td><td><?= e($row['customer_name']) ?><span class="table-subtext"><?= e($row['property_name']) ?></span></td><td><?= money($row['selling_price']) ?></td><td><span class="status"><?= e($row['sale_status']) ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$recentSales): ?><tr><td colspan="4">No sales transactions.</td></tr><?php endif; ?>
            </tbody></table></div>
        </article>
        <article class="panel">
            <div class="panel-heading"><div><p class="eyebrow">Cash operations</p><h2>Recent Collections</h2></div><a class="text-link" href="<?= e(BASE_PATH) ?>/modules/collections/index.php">View all</a></div>
            <div class="table-scroll"><table><thead><tr><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($recentCollections as $row): ?>
                <tr><td><strong><?= e($row['payment_reference']) ?></strong><span class="table-subtext"><?= e(date('M j, Y',strtotime($row['payment_date']))) ?></span></td><td><?= e($row['payment_method']) ?><span class="table-subtext"><?= e($row['payment_type']) ?></span></td><td><?= money($row['amount']) ?></td><td><span class="status"><?= e($row['status']) ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$recentCollections): ?><tr><td colspan="4">No collection transactions.</td></tr><?php endif; ?>
            </tbody></table></div>
        </article>
    </section>

    <section class="mini-kpi-grid">
        <article><span>Active Customers</span><strong><?= number_format($activeCustomers) ?></strong></article>
        <article><span>Active Agents</span><strong><?= number_format($activeAgents) ?></strong></article>
        <article><span>Open Leads</span><strong><?= number_format($openLeads) ?></strong></article>
        <article><span>Active Leases</span><strong><?= number_format((int) ($leases['active_leases'] ?? 0)) ?></strong></article>
    </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
