<?php
require_once dirname(__DIR__,3).'/includes/bootstrap.php';
require_login(); require_permission('properties','view');
$pdo=db(); $companyId=(int)current_user()['company_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(isset($_POST['add'])) {
  require_permission('properties','add');
  $pdo->beginTransaction();
  try{
   $stmt=$pdo->prepare('INSERT INTO properties (company_id,branch_id,project_id,property_type_id,property_code,property_name,location,complete_address,province,city,barangay,block_number,lot_number,floor_number,unit_number,lot_area,floor_area,bedrooms,bathrooms,parking_spaces,selling_price,rental_price,reservation_fee,description,features,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
   $status=$_POST['status']??'Available';
   $stmt->execute([$companyId,$_SESSION['current_branch_id']??null,$_POST['project_id']?:null,$_POST['property_type_id']?:null,trim($_POST['property_code']),trim($_POST['property_name']),trim($_POST['location']),trim($_POST['complete_address']),trim($_POST['province']),trim($_POST['city']),trim($_POST['barangay']),trim($_POST['block_number']),trim($_POST['lot_number']),trim($_POST['floor_number']),trim($_POST['unit_number']),$_POST['lot_area']!==''?$_POST['lot_area']:null,$_POST['floor_area']!==''?$_POST['floor_area']:null,$_POST['bedrooms']!==''?$_POST['bedrooms']:null,$_POST['bathrooms']!==''?$_POST['bathrooms']:null,$_POST['parking_spaces']!==''?$_POST['parking_spaces']:null,$_POST['selling_price'],$_POST['rental_price'],$_POST['reservation_fee'],trim($_POST['description']),trim($_POST['features']),$status]);
   $propertyId=(int)$pdo->lastInsertId();
   $pdo->prepare('INSERT INTO property_status_history (company_id,property_id,previous_status,new_status,reason,changed_by) VALUES (?,?,?,?,?,?)')->execute([$companyId,$propertyId,null,$status,'Initial property registration',(int)current_user()['id']]);
   $pdo->commit(); audit_log('property.create','properties',$propertyId); flash('success','Property created.');
  }catch(Throwable $e){$pdo->rollBack();flash('error','Could not create property. The property code may already exist.');}
 }
 redirect(BASE_PATH . '/modules/properties/index.php');
}
$search=trim($_GET['search']??''); $status=trim($_GET['status']??'');
$sql='SELECT p.*, pr.project_name, pt.type_name FROM properties p LEFT JOIN projects pr ON pr.id=p.project_id LEFT JOIN property_types pt ON pt.id=p.property_type_id WHERE p.company_id=?';
$params=[$companyId];
if($search!==''){$sql.=' AND (p.property_code LIKE ? OR p.property_name LIKE ? OR p.location LIKE ?)';foreach([1,2,3] as $i){$params[]='%'.$search.'%';}}
if($status!==''){$sql.=' AND p.status=?';$params[]=$status;}
$sql.=' ORDER BY p.updated_at DESC LIMIT 500';
$stmt=$pdo->prepare($sql);$stmt->execute($params);$properties=$stmt->fetchAll();
$projects=$pdo->prepare('SELECT id,project_name FROM projects WHERE company_id=? AND project_status!="Inactive" ORDER BY project_name');$projects->execute([$companyId]);$projectOptions=$projects->fetchAll();
$types=$pdo->prepare('SELECT id,type_name FROM property_types WHERE (company_id=? OR company_id IS NULL) AND status="Active" ORDER BY type_name');$types->execute([$companyId]);$typeOptions=$types->fetchAll();
$pageTitle='Properties';
require dirname(__DIR__,3).'/includes/header.php';require dirname(__DIR__,3).'/includes/sidebar.php';require dirname(__DIR__,3).'/includes/navbar.php';
?>
<main class="main-content">
<div class="page-heading"><div><p class="eyebrow">Property Management</p><h1>Properties</h1></div></div>
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($message=flash('error')):?><div class="alert alert-danger"><?=e($message)?></div><?php endif;?>
<?php if(has_permission('properties','add')):?><section class="panel"><h2>Add Property</h2>
<form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="add" value="1">
<label>Property Code<input name="property_code" maxlength="30" required></label><label>Property Name<input name="property_name" maxlength="150" required></label>
<label>Project<select name="project_id"><option value="">No project</option><?php foreach($projectOptions as $p):?><option value="<?=e($p['id'])?>"><?=e($p['project_name'])?></option><?php endforeach;?></select></label>
<label>Property Type<select name="property_type_id"><option value="">Select type</option><?php foreach($typeOptions as $t):?><option value="<?=e($t['id'])?>"><?=e($t['type_name'])?></option><?php endforeach;?></select></label>
<label>Location<input name="location"></label><label>Status<select name="status"><option>Available</option><option>For Sale</option><option>For Rent</option><option>Under Maintenance</option><option>Inactive</option></select></label>
<label class="span-two">Complete Address<textarea name="complete_address" rows="2"></textarea></label>
<label>Province<input name="province"></label><label>City / Municipality<input name="city"></label><label>Barangay<input name="barangay"></label><label>Block Number<input name="block_number"></label>
<label>Lot Number<input name="lot_number"></label><label>Floor Number<input name="floor_number"></label><label>Unit Number<input name="unit_number"></label><label>Lot Area (sqm)<input type="number" step="0.01" name="lot_area"></label>
<label>Floor Area (sqm)<input type="number" step="0.01" name="floor_area"></label><label>Bedrooms<input type="number" min="0" name="bedrooms"></label><label>Bathrooms<input type="number" min="0" name="bathrooms"></label><label>Parking Spaces<input type="number" min="0" name="parking_spaces"></label>
<label>Selling Price<input type="number" step="0.01" min="0" name="selling_price" value="0" required></label><label>Rental Price<input type="number" step="0.01" min="0" name="rental_price" value="0" required></label><label>Reservation Fee<input type="number" step="0.01" min="0" name="reservation_fee" value="0" required></label>
<label class="span-two">Description<textarea name="description" rows="3"></textarea></label><label class="span-two">Features<textarea name="features" rows="2"></textarea></label>
<div class="span-two"><button class="button button-primary">Create Property</button></div></form></section><?php endif;?>
<section class="table-panel"><form method="get" class="toolbar"><input name="search" value="<?=e($search)?>" placeholder="Search properties"><select name="status" onchange="this.form.submit()"><option value="">All statuses</option><?php foreach(['Available','Reserved','For Sale','For Rent','Sold','Rented','Under Maintenance','Inactive'] as $s):?><option <?= $status=== $s?'selected':''?>><?=e($s)?></option><?php endforeach;?></select></form>
<table><thead><tr><th>Code</th><th>Name</th><th>Project</th><th>Type</th><th>Price</th><th>Status</th></tr></thead><tbody>
<?php foreach($properties as $p):?><tr><td><?=e($p['property_code'])?></td><td><?=e($p['property_name'])?></td><td><?=e($p['project_name'])?></td><td><?=e($p['type_name'])?></td><td><?=money($p['selling_price'])?></td><td><span class="status"><?=e($p['status'])?></span></td></tr><?php endforeach;?>
<?php if(!$properties):?><tr><td colspan="6">No properties found.</td></tr><?php endif;?></tbody></table></section>
</main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
