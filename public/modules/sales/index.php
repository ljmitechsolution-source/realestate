<?php
require_once dirname(__DIR__,3).'/includes/bootstrap.php';require_login();require_permission('sales','view');$pdo=db();$companyId=(int)current_user()['company_id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(isset($_POST['add'])){
  require_permission('sales','add');
  $pdo->beginTransaction();
  try{
   $propertyId=(int)$_POST['property_id'];
   $property=$pdo->prepare('SELECT * FROM properties WHERE id=? AND company_id=? FOR UPDATE');
   $property->execute([$propertyId,$companyId]); $property=$property->fetch();
   if(!$property||!in_array($property['status'],['Available','Reserved','For Sale'],true)) throw new RuntimeException('Property is not available for sale.');
   $selling=(float)$_POST['selling_price']; $discount=(float)$_POST['discount_amount']; $reservation=(float)$_POST['reservation_deduction']; $down=(float)$_POST['down_payment'];
   if($discount<0||$reservation<0||$down<0||$discount+$reservation+$down>$selling) throw new RuntimeException('Invalid deductions or down payment.');
   $remaining=max(0,$selling-$discount-$reservation-$down);
   $stmt=$pdo->prepare('INSERT INTO sales (company_id,branch_id,sale_number,customer_id,property_id,reservation_id,agent_id,payment_term_id,sale_date,selling_price,discount_amount,reservation_deduction,down_payment,remaining_balance,sale_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
   $stmt->execute([$companyId,$_SESSION['current_branch_id']??null,trim($_POST['sale_number']),$_POST['customer_id'],$propertyId,$_POST['reservation_id']?:null,$_POST['agent_id']?:null,$_POST['payment_term_id']?:null,date('Y-m-d'),$selling,$discount,$reservation,$down,$remaining,'Pending']);
   $saleId=(int)$pdo->lastInsertId();
   $pdo->prepare('INSERT INTO sales_approvals (company_id,sale_id,approval_status,requested_by,remarks) VALUES (?,?,?,?,?)')->execute([$companyId,$saleId,'Pending',(int)current_user()['id'],'Pending authorization']);
   if($discount>0){$pdo->prepare('INSERT INTO sales_discounts (company_id,sale_id,discount_type,discount_value,discount_amount,reason,approved_by) VALUES (?,?,?,?,?,?,?)')->execute([$companyId,$saleId,'Fixed Amount',$discount,$discount,trim($_POST['discount_reason']),null]);}
   $pdo->prepare('UPDATE properties SET status="Reserved",updated_at=NOW(),version=version+1 WHERE id=?')->execute([$propertyId]);
   $pdo->prepare('INSERT INTO property_status_history (company_id,property_id,previous_status,new_status,reason,changed_by) VALUES (?,?,?,?,?,?)')->execute([$companyId,$propertyId,$property['status'],'Reserved','Sales transaction pending',(int)current_user()['id']]);
   $pdo->commit(); audit_log('sale.create','sales',$saleId); flash('success','Sales transaction created and awaiting approval.');
  }catch(Throwable $e){$pdo->rollBack();flash('error',$e->getMessage()?:'Could not create sale.');}
 }
 if(isset($_POST['approve_sale'])&&has_permission('sales','approve')){
  $pdo->beginTransaction();
  try{
   $saleId=(int)$_POST['sale_id'];
   $check=$pdo->prepare('SELECT id,property_id FROM sales WHERE id=? AND company_id=? AND sale_status="Pending" FOR UPDATE');
   $check->execute([$saleId,$companyId]); $sale=$check->fetch();
   if(!$sale) throw new RuntimeException('Sale is not pending.');
   $pdo->prepare('UPDATE sales SET sale_status="Approved",updated_at=NOW() WHERE id=?')->execute([$saleId]);
   $pdo->prepare('UPDATE sales_approvals SET approval_status="Approved",approved_by=?,remarks=?,updated_at=NOW() WHERE sale_id=?')->execute([(int)current_user()['id'],trim($_POST['approval_remarks']),$saleId]);
   $pdo->prepare('UPDATE properties SET status="Sold",updated_at=NOW() WHERE id=?')->execute([(int)$sale['property_id']]);
   $pdo->commit(); audit_log('sale.approve','sales',$saleId); flash('success','Sale approved.');
  }catch(Throwable $e){$pdo->rollBack();flash('error',$e->getMessage()?:'Could not approve sale.');}
 }
 redirect(BASE_PATH . '/modules/sales/index.php');
}
$stmt=$pdo->prepare('SELECT s.*,CONCAT(c.first_name," ",c.last_name) customer_name,p.property_name,a.full_name agent_name FROM sales s JOIN customers c ON c.id=s.customer_id JOIN properties p ON p.id=s.property_id LEFT JOIN agents a ON a.id=s.agent_id WHERE s.company_id=? ORDER BY s.created_at DESC');$stmt->execute([$companyId]);$sales=$stmt->fetchAll();
$customers=$pdo->prepare('SELECT id,first_name,last_name,company_name FROM customers WHERE company_id=? AND customer_status="Active"');$customers->execute([$companyId]);$customerOptions=$customers->fetchAll();$properties=$pdo->prepare('SELECT id,property_code,property_name,selling_price FROM properties WHERE company_id=? AND status IN ("Available","Reserved","For Sale")');$properties->execute([$companyId]);$propertyOptions=$properties->fetchAll();$agents=$pdo->prepare('SELECT id,full_name FROM agents WHERE company_id=? AND employment_status="Active"');$agents->execute([$companyId]);$agentOptions=$agents->fetchAll();$pageTitle='Property Sales';
require dirname(__DIR__,3).'/includes/header.php';require dirname(__DIR__,3).'/includes/sidebar.php';require dirname(__DIR__,3).'/includes/navbar.php';
?><main class="main-content"><div class="page-heading"><div><p class="eyebrow">Property Sales / POS</p><h1>Sales</h1></div></div><?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($message=flash('error')):?><div class="alert alert-danger"><?=e($message)?></div><?php endif;?>
<?php if(has_permission('sales','add')):?><section class="panel"><h2>New Sales Transaction</h2><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="add" value="1"><label>Sale Number<input name="sale_number" required></label><label>Customer<select name="customer_id" required><option value="">Select customer</option><?php foreach($customerOptions as$c):?><option value="<?=e($c['id'])?>"><?=e(trim(($c['first_name']??'').' '.($c['last_name']??'')).($c['company_name']?' / '.$c['company_name']:''))?></option><?php endforeach;?></select></label><label class="span-two">Property<select name="property_id" required><option value="">Select property</option><?php foreach($propertyOptions as$p):?><option value="<?=e($p['id'])?>" data-price="<?=e($p['selling_price'])?>"><?=e($p['property_code'].' - '.$p['property_name'])?></option><?php endforeach;?></select></label><label>Agent<select name="agent_id"><option value="">Unassigned</option><?php foreach($agentOptions as$a):?><option value="<?=e($a['id'])?>"><?=e($a['full_name'])?></option><?php endforeach;?></select></label><label>Reservation ID<input type="number" min="1" name="reservation_id"></label><label>Selling Price<input type="number" step="0.01" min="0" name="selling_price" required></label><label>Discount<input type="number" step="0.01" min="0" name="discount_amount" value="0"></label><label class="span-two">Discount Reason<input name="discount_reason" maxlength="255"></label><label>Reservation Deduction<input type="number" step="0.01" min="0" name="reservation_deduction" value="0"></label><label>Down Payment<input type="number" step="0.01" min="0" name="down_payment" value="0"></label><label>Payment Term ID<input type="number" min="1" name="payment_term_id"></label><div class="span-two"><button class="button button-primary">Create Sale</button></div></form></section><?php endif;?>
<section class="table-panel"><table><thead><tr><th>Sale Number</th><th>Customer</th><th>Property</th><th>Agent</th><th>Selling Price</th><th>Balance</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($sales as$s):?><tr><td><?=e($s['sale_number'])?></td><td><?=e($s['customer_name'])?></td><td><?=e($s['property_name'])?></td><td><?=e($s['agent_name'])?></td><td><?=money($s['selling_price'])?></td><td><?=money($s['remaining_balance'])?></td><td><span class="status"><?=e($s['sale_status'])?></span></td><td><?php if($s['sale_status']==='Pending'&&has_permission('sales','approve')):?><form method="post"><?=csrf_field()?><input type="hidden" name="approve_sale" value="1"><input type="hidden" name="sale_id" value="<?=e($s['id'])?>"><input name="approval_remarks" placeholder="Approval remarks"><button class="button button-primary" data-confirm="Approve this sale?">Approve</button></form><?php endif;?></td></tr><?php endforeach;?><?php if(!$sales):?><tr><td colspan="8">No sales found.</td></tr><?php endif;?></tbody></table></section></main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
