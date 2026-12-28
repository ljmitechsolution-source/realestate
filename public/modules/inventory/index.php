<?php
require_once dirname(__DIR__,3).'/includes/bootstrap.php';
require_login(); require_permission('inventory','view');
$pdo=db(); $companyId=(int)current_user()['company_id'];
$status=trim($_GET['status']??'');
$sql='SELECT p.property_code,p.property_name,p.status,p.selling_price,p.rental_price,p.updated_at,pr.project_name,pt.type_name FROM properties p LEFT JOIN projects pr ON pr.id=p.project_id LEFT JOIN property_types pt ON pt.id=p.property_type_id WHERE p.company_id=?';
$params=[$companyId]; if($status!==''){$sql.=' AND p.status=?';$params[]=$status;} $sql.=' ORDER BY p.property_code';
$stmt=$pdo->prepare($sql);$stmt->execute($params);$inventory=$stmt->fetchAll();
$pageTitle='Property Inventory';
require dirname(__DIR__,3).'/includes/header.php';require dirname(__DIR__,3).'/includes/sidebar.php';require dirname(__DIR__,3).'/includes/navbar.php';
?>
<main class="main-content"><div class="page-heading"><div><p class="eyebrow">Property Management</p><h1>Inventory</h1></div></div>
<section class="table-panel"><form method="get" class="toolbar"><select name="status" onchange="this.form.submit()"><option value="">All statuses</option><?php foreach(['Available','Reserved','For Sale','For Rent','Sold','Rented','Under Maintenance','Inactive'] as $s):?><option <?= $status=== $s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></form>
<table><thead><tr><th>Code</th><th>Name</th><th>Project</th><th>Type</th><th>Selling</th><th>Rental</th><th>Status</th><th>Last Updated</th></tr></thead><tbody>
<?php foreach($inventory as $p):?><tr><td><?=e($p['property_code'])?></td><td><?=e($p['property_name'])?></td><td><?=e($p['project_name'])?></td><td><?=e($p['type_name'])?></td><td><?=money($p['selling_price'])?></td><td><?=money($p['rental_price'])?></td><td><span class="status"><?=e($p['status'])?></span></td><td><?=e($p['updated_at'])?></td></tr><?php endforeach;?>
<?php if(!$inventory):?><tr><td colspan="8">No inventory records found.</td></tr><?php endif;?></tbody></table></section></main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
