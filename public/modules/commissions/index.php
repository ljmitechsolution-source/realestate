<?php
require_once dirname(__DIR__,3).'/includes/bootstrap.php';
require_login();
require_permission('commissions','view');
$pdo=db();
$companyId=(int)current_user()['company_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(isset($_POST['add'])&&has_permission('commissions','add')){
  try{
   $base=(float)$_POST['commission_base']; $rate=(float)$_POST['commission_rate'];
   $amount=$base*$rate/100;
   $stmt=$pdo->prepare('INSERT INTO commissions (company_id,agent_id,property_id,sale_id,commission_rate,commission_base,commission_amount,amount_released,remaining_commission,commission_status) VALUES (?,?,?,?,?,?,?,?,?,?)');
   $stmt->execute([$companyId,$_POST['agent_id']?:null,$_POST['property_id']?:null,$_POST['sale_id']?:null,$rate,$base,$amount,0,$amount,'Pending']);
   audit_log('commission.create','commissions',(int)$pdo->lastInsertId());
   flash('success','Commission created for approval.');
  }catch(Throwable $e){flash('error','Could not create commission.');}
 }
 if(isset($_POST['approve_commission'])&&has_permission('commissions','approve')){
  $id=(int)$_POST['commission_id'];
  $pdo->prepare('UPDATE commissions SET commission_status="Approved",updated_at=NOW() WHERE id=? AND company_id=? AND commission_status="Pending"')->execute([$id,$companyId]);
  audit_log('commission.approve','commissions',$id);
  flash('success','Commission approved.');
 }
 if(isset($_POST['payout'])&&has_permission('commissions','approve')){
  $pdo->beginTransaction();
  try{
   $id=(int)$_POST['commission_id'];
   $commission=$pdo->prepare('SELECT * FROM commissions WHERE id=? AND company_id=? FOR UPDATE');
   $commission->execute([$id,$companyId]); $commission=$commission->fetch();
   if(!$commission||$commission['commission_status']==='Cancelled') throw new RuntimeException('Commission unavailable.');
   $amount=(float)$_POST['payout_amount'];
   $remaining=max(0,(float)$commission['commission_amount']-(float)$commission['amount_released']);
   if($amount<=0||$amount>$remaining) throw new RuntimeException('Payout amount is invalid.');
   $pdo->prepare('INSERT INTO commission_payouts (company_id,commission_id,payout_amount,payout_date,approval_status,approved_by) VALUES (?,?,?,?,?,?)')
       ->execute([$companyId,$id,$amount,date('Y-m-d'),'Approved',(int)current_user()['id']]);
   $released=(float)$commission['amount_released']+$amount;
   $commissionRemaining=max(0,(float)$commission['commission_amount']-$released);
   $status=$commissionRemaining<=0?'Paid':'Partially Paid';
   $pdo->prepare('UPDATE commissions SET amount_released=?,remaining_commission=?,commission_status=?,updated_at=NOW() WHERE id=?')
       ->execute([$released,$commissionRemaining,$status,$id]);
   $pdo->commit();
   audit_log('commission.payout','commissions',$id);
   flash('success','Commission payout recorded.');
  }catch(Throwable $e){$pdo->rollBack();flash('error',$e->getMessage()?:'Could not record payout.');}
 }
 redirect(BASE_PATH . '/modules/commissions/index.php');
}

$stmt=$pdo->prepare('SELECT c.*,a.full_name agent_name,p.property_name FROM commissions c LEFT JOIN agents a ON a.id=c.agent_id LEFT JOIN properties p ON p.id=c.property_id WHERE c.company_id=? ORDER BY c.created_at DESC');
$stmt->execute([$companyId]);$commissions=$stmt->fetchAll();
$agents=$pdo->prepare('SELECT id,full_name FROM agents WHERE company_id=? AND employment_status="Active"');
$agents->execute([$companyId]);$agentOptions=$agents->fetchAll();
$properties=$pdo->prepare('SELECT id,property_code,property_name FROM properties WHERE company_id=?');
$properties->execute([$companyId]);$propertyOptions=$properties->fetchAll();
$pageTitle='Commissions';
require dirname(__DIR__,3).'/includes/header.php';require dirname(__DIR__,3).'/includes/sidebar.php';require dirname(__DIR__,3).'/includes/navbar.php';
?>
<main class="main-content"><div class="page-heading"><div><p class="eyebrow">Commission Management</p><h1>Commissions</h1></div></div>
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($message=flash('error')):?><div class="alert alert-danger"><?=e($message)?></div><?php endif;?>
<?php if(has_permission('commissions','add')):?><section class="panel"><h2>Calculate Commission</h2><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="add" value="1">
<label>Agent<select name="agent_id"><option value="">Select agent</option><?php foreach($agentOptions as$a):?><option value="<?=e($a['id'])?>"><?=e($a['full_name'])?></option><?php endforeach;?></select></label>
<label>Property<select name="property_id"><option value="">Select property</option><?php foreach($propertyOptions as$p):?><option value="<?=e($p['id'])?>"><?=e($p['property_code'].' '.$p['property_name'])?></option><?php endforeach;?></select></label>
<label>Sale ID<input type="number" min="1" name="sale_id"></label><label>Commission Base<input type="number" step="0.01" min="0" name="commission_base" required></label><label>Commission Rate %<input type="number" step="0.0001" min="0" name="commission_rate" required></label>
<div class="span-two"><button class="button button-primary">Create Commission</button></div></form></section><?php endif;?>
<section class="table-panel"><table><thead><tr><th>Agent</th><th>Property</th><th>Rate</th><th>Base</th><th>Amount</th><th>Released</th><th>Remaining</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($commissions as$c):?><tr><td><?=e($c['agent_name'])?></td><td><?=e($c['property_name'])?></td><td><?=e(number_format((float)$c['commission_rate'],2))?>%</td><td><?=money($c['commission_base'])?></td><td><?=money($c['commission_amount'])?></td><td><?=money($c['amount_released'])?></td><td><?=money($c['remaining_commission'])?></td><td><span class="status"><?=e($c['commission_status'])?></span></td><td><?php if(has_permission('commissions','approve')&&$c['commission_status']==='Pending'):?><form method="post"><?=csrf_field()?><input type="hidden" name="approve_commission" value="1"><input type="hidden" name="commission_id" value="<?=e($c['id'])?>"><button class="button button-primary">Approve</button></form><?php elseif(has_permission('commissions','approve')&&in_array($c['commission_status'],['Approved','Partially Paid'],true)):?><form method="post"><?=csrf_field()?><input type="hidden" name="payout" value="1"><input type="hidden" name="commission_id" value="<?=e($c['id'])?>"><input type="number" step="0.01" min="0.01" max="<?=e($c['remaining_commission'])?>" name="payout_amount" placeholder="Payout" required><button class="button button-primary">Payout</button></form><?php endif;?></td></tr><?php endforeach;?>
<?php if(!$commissions):?><tr><td colspan="9">No commissions found.</td></tr><?php endif;?></tbody></table></section></main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
