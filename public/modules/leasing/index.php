<?php
require_once dirname(__DIR__,3).'/includes/bootstrap.php';
require_login();
require_permission('leasing','view');
$pdo=db();
$companyId=(int)current_user()['company_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(isset($_POST['add'])&&has_permission('leasing','add')){
  try{
   $stmt=$pdo->prepare('INSERT INTO lease_contracts (company_id,branch_id,lease_number,tenant_customer_id,property_id,monthly_rent,security_deposit,advance_payment,lease_start,lease_end,payment_due_day,late_penalty_percent,lease_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
   $stmt->execute([$companyId,$_SESSION['current_branch_id']??null,trim($_POST['lease_number']),$_POST['tenant_customer_id'],$_POST['property_id'],$_POST['monthly_rent'],$_POST['security_deposit'],$_POST['advance_payment'],$_POST['lease_start'],$_POST['lease_end'],$_POST['payment_due_day'],$_POST['late_penalty_percent'],'Active']);
   $leaseId=(int)$pdo->lastInsertId();
   $pdo->prepare('UPDATE properties SET status="Rented",updated_at=NOW() WHERE id=? AND company_id=?')->execute([$_POST['property_id'],$companyId]);
   audit_log('lease.create','lease_contracts',$leaseId);
   flash('success','Lease contract created.');
  }catch(Throwable $e){flash('error','Could not create lease contract.');}
 }
 if(isset($_POST['generate_billing'])&&has_permission('leasing','add')){
  $leaseId=(int)$_POST['lease_id'];
  $period=date('Y-m-01');
  $lease=$pdo->prepare('SELECT * FROM lease_contracts WHERE id=? AND company_id=?');
  $lease->execute([$leaseId,$companyId]); $lease=$lease->fetch();
  if($lease){
   $dueDay=min((int)$lease['payment_due_day'],28);
   $dueDate=date('Y-m-').str_pad((string)$dueDay,2,'0',STR_PAD_LEFT);
   try{
    $pdo->prepare('INSERT IGNORE INTO lease_billing (company_id,lease_id,billing_period,amount_due,amount_paid,due_date,status) VALUES (?,?,?,?,?,?,?)')
        ->execute([$companyId,$leaseId,$period,$lease['monthly_rent'],0,$dueDate,'Unpaid']);
    audit_log('lease.billing.generate','lease_contracts',$leaseId);
    flash('success','Monthly rental billing generated.');
   }catch(Throwable $e){flash('error','Could not generate rental billing.');}
  }
 }
 if(isset($_POST['collect_lease'])&&has_permission('collections','add')){
  $pdo->beginTransaction();
  try{
   $billingId=(int)$_POST['billing_id'];
   $billing=$pdo->prepare('SELECT * FROM lease_billing WHERE id=? AND company_id=? FOR UPDATE');
   $billing->execute([$billingId,$companyId]); $billing=$billing->fetch();
   if(!$billing) throw new RuntimeException('Billing record not found.');
   $amount=(float)$_POST['amount'];
   $remaining=max(0,(float)$billing['amount_due']-(float)$billing['amount_paid']-$amount);
   if($amount<=0||$remaining<0) throw new RuntimeException('Invalid lease payment amount.');
   $leasePaymentRef='LEASE-'.date('YmdHis').'-'.bin2hex(random_bytes(3));
   $paid=(float)$billing['amount_paid']+$amount;
   $pdo->prepare('INSERT INTO lease_payments (company_id,lease_id,billing_id,payment_reference,amount,payment_method,payment_date,status) VALUES (?,?,?,?,?,?,NOW(),?)')
       ->execute([$companyId,$billing['lease_id'],$billingId,$leasePaymentRef,$amount,trim($_POST['payment_method']),'Posted']);
   $status=$remaining<=0?'Paid':($paid>0?'Partially Paid':'Unpaid');
   $pdo->prepare('UPDATE lease_billing SET amount_paid=?,status=?,updated_at=NOW() WHERE id=?')
       ->execute([$paid,$status,$billingId]);
   $pdo->commit();
   audit_log('lease.payment.collect','lease_billing',$billingId);
   flash('success','Lease payment recorded: '.$leasePaymentRef);
  }catch(Throwable $e){$pdo->rollBack();flash('error',$e->getMessage()?:'Could not record lease payment.');}
 }
 redirect(BASE_PATH . '/modules/leasing/index.php');
}

$stmt=$pdo->prepare('SELECT l.*,CONCAT(c.first_name," ",c.last_name) tenant_name,p.property_name FROM lease_contracts l JOIN customers c ON c.id=l.tenant_customer_id JOIN properties p ON p.id=l.property_id WHERE l.company_id=? ORDER BY l.created_at DESC');
$stmt->execute([$companyId]);$leases=$stmt->fetchAll();
$billingStmt=$pdo->prepare('SELECT lb.*,l.lease_number,CONCAT(c.first_name," ",c.last_name) tenant_name FROM lease_billing lb JOIN lease_contracts l ON l.id=lb.lease_id JOIN customers c ON c.id=l.tenant_customer_id WHERE lb.company_id=? ORDER BY lb.billing_period DESC');
$billingStmt->execute([$companyId]);$billings=$billingStmt->fetchAll();
$customers=$pdo->prepare('SELECT id,first_name,last_name FROM customers WHERE company_id=? AND customer_status="Active"');
$customers->execute([$companyId]);$customerOptions=$customers->fetchAll();
$properties=$pdo->prepare('SELECT id,property_code,property_name FROM properties WHERE company_id=? AND status IN ("Available","For Rent","Rented")');
$properties->execute([$companyId]);$propertyOptions=$properties->fetchAll();
$pageTitle='Leasing';
require dirname(__DIR__,3).'/includes/header.php';require dirname(__DIR__,3).'/includes/sidebar.php';require dirname(__DIR__,3).'/includes/navbar.php';
?>
<main class="main-content">
<div class="page-heading"><div><p class="eyebrow">Rental Management</p><h1>Leasing</h1></div></div>
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($message=flash('error')):?><div class="alert alert-danger"><?=e($message)?></div><?php endif;?>
<?php if(has_permission('leasing','add')):?>
<section class="panel"><h2>Create Lease</h2><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="add" value="1">
<label>Lease Number<input name="lease_number" required></label>
<label>Tenant<select name="tenant_customer_id" required><?php foreach($customerOptions as$c):?><option value="<?=e($c['id'])?>"><?=e(trim($c['first_name'].' '.$c['last_name']))?></option><?php endforeach;?></select></label>
<label class="span-two">Property<select name="property_id" required><?php foreach($propertyOptions as$p):?><option value="<?=e($p['id'])?>"><?=e($p['property_code'].' '.$p['property_name'])?></option><?php endforeach;?></select></label>
<label>Monthly Rent<input type="number" step="0.01" min="0" name="monthly_rent" required></label>
<label>Security Deposit<input type="number" step="0.01" min="0" name="security_deposit" value="0"></label>
<label>Advance Payment<input type="number" step="0.01" min="0" name="advance_payment" value="0"></label>
<label>Due Day<input type="number" min="1" max="28" name="payment_due_day" value="1"></label>
<label>Late Penalty %<input type="number" step="0.0001" min="0" name="late_penalty_percent" value="0"></label>
<label>Start Date<input type="date" name="lease_start" required></label><label>End Date<input type="date" name="lease_end" required></label>
<div class="span-two"><button class="button button-primary">Create Lease</button></div></form></section>
<?php endif;?>
<section class="table-panel"><h2>Active Contracts</h2><table><thead><tr><th>Number</th><th>Tenant</th><th>Property</th><th>Monthly Rent</th><th>Start</th><th>End</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($leases as$l):?><tr><td><?=e($l['lease_number'])?></td><td><?=e($l['tenant_name'])?></td><td><?=e($l['property_name'])?></td><td><?=money($l['monthly_rent'])?></td><td><?=e($l['lease_start'])?></td><td><?=e($l['lease_end'])?></td><td><span class="status"><?=e($l['lease_status'])?></span></td><td><?php if($l['lease_status']==='Active'&&has_permission('leasing','add')):?><form method="post"><?=csrf_field()?><input type="hidden" name="generate_billing" value="1"><input type="hidden" name="lease_id" value="<?=e($l['id'])?>"><button class="button button-ghost">Generate billing</button></form><?php endif;?></td></tr><?php endforeach;?>
<?php if(!$leases):?><tr><td colspan="8">No leases found.</td></tr><?php endif;?></tbody></table></section>
<section class="table-panel"><h2>Rental Billing</h2><table><thead><tr><th>Lease</th><th>Tenant</th><th>Period</th><th>Due</th><th>Paid</th><th>Status</th><th>Collect</th></tr></thead><tbody>
<?php foreach($billings as$b):?><tr><td><?=e($b['lease_number'])?></td><td><?=e($b['tenant_name'])?></td><td><?=e($b['billing_period'])?></td><td><?=money($b['amount_due'])?></td><td><?=money($b['amount_paid'])?></td><td><span class="status"><?=e($b['status'])?></span></td><td><?php if($b['status']!=='Paid'&&has_permission('collections','add')):?><form method="post"><?=csrf_field()?><input type="hidden" name="collect_lease" value="1"><input type="hidden" name="billing_id" value="<?=e($b['id'])?>"><input type="number" step="0.01" min="0.01" name="amount" placeholder="Amount" required><select name="payment_method"><option>Cash</option><option>Bank Transfer</option><option>Check</option><option>Online Payment</option></select><button class="button button-primary">Record</button></form><?php endif;?></td></tr><?php endforeach;?>
<?php if(!$billings):?><tr><td colspan="7">No rental billing found.</td></tr><?php endif;?></tbody></table></section>
</main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
