<?php
require_once dirname(__DIR__, 3) . '/includes/bootstrap.php';
require_login();
require_permission('projects', 'view');
$pdo=db(); $companyId=(int)current_user()['company_id'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
  verify_csrf();
  if (isset($_POST['add'])) {
    require_permission('projects','add');
    $stmt=$pdo->prepare('INSERT INTO projects (company_id,branch_id,project_code,project_name,developer,location,description,project_status,start_date,target_completion_date,project_manager) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$companyId,$_SESSION['current_branch_id']??null,trim($_POST['project_code']),trim($_POST['project_name']),trim($_POST['developer']),trim($_POST['location']),trim($_POST['description']),$_POST['project_status'],$_POST['start_date']?:null,$_POST['target_completion_date']?:null,trim($_POST['project_manager'])]);
    audit_log('project.create','projects',(int)$pdo->lastInsertId());
    flash('success','Project created.');
  }
  redirect(BASE_PATH . '/modules/projects/index.php');
}
$stmt=$pdo->prepare('SELECT p.*, b.branch_name FROM projects p LEFT JOIN branches b ON b.id=p.branch_id WHERE p.company_id=? ORDER BY p.project_name');
$stmt->execute([$companyId]); $projects=$stmt->fetchAll();
$pageTitle='Projects';
require dirname(__DIR__,3).'/includes/header.php'; require dirname(__DIR__,3).'/includes/sidebar.php'; require dirname(__DIR__,3).'/includes/navbar.php';
?>
<main class="main-content">
<div class="page-heading"><div><p class="eyebrow">Property Management</p><h1>Projects</h1></div></div>
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if(has_permission('projects','add')):?><section class="panel"><h2>Add Project</h2>
<form method="post" class="form-grid"><?=csrf_field()?><input type="hidden" name="add" value="1">
<label>Project Code<input name="project_code" maxlength="30" required></label><label>Project Name<input name="project_name" maxlength="150" required></label>
<label>Developer<input name="developer" maxlength="150"></label><label>Location<input name="location" maxlength="255"></label>
<label class="span-two">Description<textarea name="description" rows="3"></textarea></label>
<label>Status<select name="project_status"><option>Planning</option><option>Active</option><option>Completed</option><option>Inactive</option></select></label>
<label>Project Manager<input name="project_manager" maxlength="150"></label>
<label>Start Date<input type="date" name="start_date"></label><label>Target Completion<input type="date" name="target_completion_date"></label>
<div class="span-two"><button class="button button-primary">Create Project</button></div></form></section><?php endif;?>
<section class="table-panel"><table><thead><tr><th>Code</th><th>Name</th><th>Location</th><th>Branch</th><th>Status</th></tr></thead><tbody>
<?php foreach($projects as $project):?><tr><td><?=e($project['project_code'])?></td><td><?=e($project['project_name'])?></td><td><?=e($project['location'])?></td><td><?=e($project['branch_name'])?></td><td><span class="status"><?=e($project['project_status'])?></span></td></tr><?php endforeach;?>
<?php if(!$projects):?><tr><td colspan="5">No projects found.</td></tr><?php endif;?></tbody></table></section>
</main>
<?php require dirname(__DIR__,3).'/includes/footer.php';?>
