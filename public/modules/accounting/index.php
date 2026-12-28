<?php
require_once dirname(__DIR__,3).'/includes/bootstrap.php';
require_login();
require_permission('accounting','view');
$pdo=db();
$companyId=(int)current_user()['company_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(isset($_POST['account'])&&has_permission('accounting','add')){
  try{
   $pdo->prepare('INSERT INTO chart_of_accounts (company_id,account_code,account_name,account_type,normal_balance) VALUES (?,?,?,?,?)')
       ->execute([$companyId,trim($_POST['account_code']),trim($_POST['account_name']),$_POST['account_type'],$_POST['normal_balance']]);
   audit_log('account.create','chart_of_accounts',(int)$pdo->lastInsertId());
   flash('success','Account created.');
  }catch(Throwable $e){flash('error','Could not create account.');}
 }
 if(isset($_POST['expense'])&&has_permission('accounting','add')){
  try{
   $categoryId=trim((string)$_POST['category_id'])!==''?(int)$_POST['category_id']:null;
   $pdo->prepare('INSERT INTO expenses (company_id,branch_id,expense_number,category_id,expense_date,description,amount,status,created_by) VALUES (?,?,?,?,?,?,?,?,?)')
       ->execute([$companyId,$_SESSION['current_branch_id']??null,trim($_POST['expense_number']),$categoryId,$_POST['expense_date'],trim($_POST['description']),$_POST['amount'],'Pending',(int)current_user()['id']]);
   audit_log('expense.create','expenses',(int)$pdo->lastInsertId());
   flash('success','Expense recorded for approval.');
  }catch(Throwable $e){flash('error','Could not record expense.');}
 }
 if(isset($_POST['approve_expense'])&&has_permission('accounting','approve')){
  $pdo->prepare('UPDATE expenses SET status="Approved",updated_at=NOW() WHERE id=? AND company_id=? AND status="Pending"')->execute([(int)$_POST['expense_id'],$companyId]);
  audit_log('expense.approve','expenses',(int)$_POST['expense_id']);
  flash('success','Expense approved.');
 }
 if(isset($_POST['journal'])&&has_permission('accounting','add')){
  $pdo->beginTransaction();
  try{
   $debit=(float)$_POST['debit_amount']; $credit=(float)$_POST['credit_amount'];
   $debitAccount=(int)$_POST['debit_account']; $creditAccount=(int)$_POST['credit_account'];
   if($debit<=0||$credit<=0||$debitAccount===0||$creditAccount===0||abs($debit-$credit)>0.001) throw new RuntimeException('Journal must have matching debit and credit amounts.');
   $pdo->prepare('INSERT INTO journal_entries (company_id,branch_id,entry_number,entry_date,description,status,created_by) VALUES (?,?,?,?,?,?,?)')
       ->execute([$companyId,$_SESSION['current_branch_id']??null,trim($_POST['entry_number']),$_POST['entry_date'],trim($_POST['description']),'Posted',(int)current_user()['id']]);
   $entryId=(int)$pdo->lastInsertId();
   $detail=$pdo->prepare('INSERT INTO journal_entry_details (journal_entry_id,account_id,debit_amount,credit_amount,memo) VALUES (?,?,?,?,?)');
   $detail->execute([$entryId,$debitAccount,$debit,0,trim($_POST['description'])]);
   $detail->execute([$entryId,$creditAccount,0,$credit,trim($_POST['description'])]);
   $pdo->commit();
   audit_log('journal.post','journal_entries',$entryId);
   flash('success','Journal entry posted.');
  }catch(Throwable $e){$pdo->rollBack();flash('error',$e->getMessage()?:'Could not post journal entry.');}
 }
 redirect(BASE_PATH . '/modules/accounting/index.php');
}

$accounts=$pdo->prepare('SELECT * FROM chart_of_accounts WHERE company_id=? ORDER BY account_code');
$accounts->execute([$companyId]);$accountRows=$accounts->fetchAll();
$expenseStmt=$pdo->prepare('SELECT * FROM expenses WHERE company_id=? ORDER BY expense_date DESC');
$expenseStmt->execute([$companyId]);$expenseRows=$expenseStmt->fetchAll();
$categories=$pdo->prepare('SELECT id,category_name FROM expense_categories WHERE company_id=? AND status="Active"');
$categories->execute([$companyId]);$categoryOptions=$categories->fetchAll();
$journalStmt=$pdo->prepare('SELECT je.*,u.full_name FROM journal_entries je LEFT JOIN users u ON u.id=je.created_by WHERE je.company_id=? ORDER BY je.entry_date DESC LIMIT 20');
$journalStmt->execute([$companyId]);$journalRows=$journalStmt->fetchAll();
$pageTitle='Accounting';
require dirname(__DIR__,3).'/includes/header.php';require dirname(__DIR__,3).'/includes/sidebar.php';require dirname(__DIR__,3).'/includes/navbar.php';
?>
<main class="main-content"><div class="page-heading"><div><p class="eyebrow">Accounting & Expenses</p><h1>Accounting</h1></div></div>
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($message=flash('error')):?><div class="alert alert-danger"><?=e($message)?></div><?php endif;?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
<section class="panel"><h2>Chart of Accounts</h2><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="account" value="1">
<label>Code<input name="account_code" required></label><label>Name<input name="account_name" required></label>
<label>Type<select name="account_type"><option>Asset</option><option>Liability</option><option>Equity</option><option>Income</option><option>Expense</option></select></label>
<label>Balance<select name="normal_balance"><option>Debit</option><option>Credit</option></select></label><div class="span-two"><button class="button button-primary">Add Account</button></div></form>
<table><thead><tr><th>Code</th><th>Name</th><th>Type</th></tr></thead><tbody><?php foreach($accountRows as$a):?><tr><td><?=e($a['account_code'])?></td><td><?=e($a['account_name'])?></td><td><?=e($a['account_type'])?></td></tr><?php endforeach;?></tbody></table></section>
<section class="panel"><h2>Expense</h2><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="expense" value="1">
<label>Expense Number<input name="expense_number" required></label><label>Date<input type="date" name="expense_date" required></label>
<label>Category<select name="category_id"><option value="">No category</option><?php foreach($categoryOptions as$c):?><option value="<?=e($c['id'])?>"><?=e($c['category_name'])?></option><?php endforeach;?></select></label>
<label>Amount<input type="number" step="0.01" min="0" name="amount" required></label><label class="span-two">Description<textarea name="description" rows="2"></textarea></label><div class="span-two"><button class="button button-primary">Record Expense</button></div></form>
<table><thead><tr><th>Number</th><th>Date</th><th>Amount</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach($expenseRows as$x):?><tr><td><?=e($x['expense_number'])?></td><td><?=e($x['expense_date'])?></td><td><?=money($x['amount'])?></td><td><span class="status"><?=e($x['status'])?></span></td><td><?php if($x['status']==='Pending'&&has_permission('accounting','approve')):?><form method="post"><?=csrf_field()?><input type="hidden" name="approve_expense" value="1"><input type="hidden" name="expense_id" value="<?=e($x['id'])?>"><button class="button button-primary">Approve</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></section>
</div>
<section class="table-panel"><h2>Journal Entry</h2><form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="journal" value="1">
<label>Entry Number<input name="entry_number" required></label><label>Entry Date<input type="date" name="entry_date" value="<?=e(date('Y-m-d'))?>" required></label>
<label>Debit Account<select name="debit_account" required><option value="">Select account</option><?php foreach($accountRows as$a):?><option value="<?=e($a['id'])?>"><?=e($a['account_code'].' '.$a['account_name'])?></option><?php endforeach;?></select></label>
<label>Debit Amount<input type="number" step="0.01" min="0.01" name="debit_amount" required></label>
<label>Credit Account<select name="credit_account" required><option value="">Select account</option><?php foreach($accountRows as$a):?><option value="<?=e($a['id'])?>"><?=e($a['account_code'].' '.$a['account_name'])?></option><?php endforeach;?></select></label>
<label>Credit Amount<input type="number" step="0.01" min="0.01" name="credit_amount" required></label>
<label class="span-two">Description<input name="description" required></label><div class="span-two"><button class="button button-primary">Post Balanced Entry</button></div></form>
<table><thead><tr><th>Number</th><th>Date</th><th>Description</th><th>Status</th><th>Created By</th></tr></thead><tbody><?php foreach($journalRows as$j):?><tr><td><?=e($j['entry_number'])?></td><td><?=e($j['entry_date'])?></td><td><?=e($j['description'])?></td><td><span class="status"><?=e($j['status'])?></span></td><td><?=e($j['full_name'])?></td></tr><?php endforeach;?></tbody></table></section>
</main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
