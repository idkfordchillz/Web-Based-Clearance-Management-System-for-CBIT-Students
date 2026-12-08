<?php require 'includes/core.php'; require_role('admin'); $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check(); $do=$_POST['do']??'';
 try{
  if($do==='student'){
   $no=trim($_POST['student_no']??''); $nm=trim($_POST['full_name']??''); $pg=trim($_POST['program']??''); $yr=(int)($_POST['year_level']??0); $pw=$_POST['password']??'';
   if(!preg_match('/^[A-Za-z0-9\-]{3,20}$/',$no)||strlen($nm)<3||$pg===''||$yr<1||$yr>6||strlen($pw)<8) $err='Enter a student number (3 to 20 letters, numbers or dashes), full name, program, year level 1 to 6, and a password of at least 8 characters.';
   else{ $pdo->beginTransaction(); $pdo->prepare('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)')->execute([$nm,$no,password_hash($pw,PASSWORD_DEFAULT),'student']); $uid=(int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO students(student_no,full_name,program,year_level,user_id) VALUES(?,?,?,?,?)')->execute([$no,$nm,$pg,$yr,$uid]); $pdo->commit(); log_act('ADD_STUDENT',$no); flash('Student added. They can log in with their student number.'); }
  }elseif($do==='office'){
   $o=(int)($_POST['office_id']??0); $nm=trim($_POST['full_name']??''); $un=trim($_POST['username']??''); $pw=$_POST['password']??'';
   if(!$o||$nm===''||!preg_match('/^[a-zA-Z0-9_.]{3,30}$/',$un)||strlen($pw)<8) $err='Choose an office, enter a name, a username of 3 to 30 letters or numbers, and a password of at least 8 characters.';
   else{ $pdo->prepare('INSERT INTO users(full_name,username,password_hash,role,office_id) VALUES(?,?,?,?,?)')->execute([$nm,$un,password_hash($pw,PASSWORD_DEFAULT),'office',$o]); log_act('ADD_SIGNATORY',$un); flash('Signatory account created.'); }
  }elseif($do==='term'){
   $sy=trim($_POST['school_year']??''); $sem=$_POST['semester']??'';
   if(!preg_match('/^\d{4}-\d{4}$/',$sy)||!in_array($sem,['1st Semester','2nd Semester','Summer'],true)) $err='Use the school year format 2026-2027 and pick a semester.';
   else{ $pdo->prepare('INSERT INTO terms(school_year,semester) VALUES(?,?)')->execute([$sy,$sem]); flash('Term added. Activate it to open clearance requests.'); }
  }elseif($do==='activate'){ $pdo->exec('UPDATE terms SET is_active=0'); $pdo->prepare('UPDATE terms SET is_active=1 WHERE id=?')->execute([(int)($_POST['term']??0)]); log_act('ACTIVATE_TERM',(string)(int)$_POST['term']); flash('Active term changed.'); }
  if(!$err){ header('Location: manage.php'); exit; }
 }catch(PDOException $e){ if($pdo->inTransaction())$pdo->rollBack(); $err='That value already exists (duplicate student number, username or term).'; }
}
$offices=$pdo->query('SELECT o.*,GROUP_CONCAT(u.username SEPARATOR ", ") accounts FROM offices o LEFT JOIN users u ON u.office_id=o.id GROUP BY o.id ORDER BY o.step,o.sort')->fetchAll();
$terms=$pdo->query('SELECT * FROM terms ORDER BY id DESC')->fetchAll();
page_start('Manage','manage.php'); if($err): ?><div class="msg err" role="alert"><?=e($err)?></div><?php endif; ?>
<div class="cols">
 <section class="panel"><h3>Add a student</h3><form method="post" class="form" data-load><?=csrf_field()?><input type="hidden" name="do" value="student"><div class="g2">
  <div><label for="a1">Student number</label><input id="a1" name="student_no" required></div><div><label for="a2">Full name</label><input id="a2" name="full_name" required></div>
  <div><label for="a3">Program</label><input id="a3" name="program" placeholder="BSIT" required></div><div><label for="a4">Year level</label><input id="a4" type="number" name="year_level" min="1" max="6" required></div>
  <div><label for="a5">Starting password (8 or more characters)</label><input id="a5" type="password" name="password" minlength="8" required></div></div>
  <div class="acts"><button class="btn" type="submit">Add student</button></div></form></section>
 <section class="panel"><h3>Add a signatory account</h3><form method="post" class="form" data-load><?=csrf_field()?><input type="hidden" name="do" value="office"><div class="g2">
  <div><label for="b1">Office</label><select id="b1" name="office_id"><?php foreach($offices as $o) echo '<option value="'.$o['id'].'">'.e($o['name']).'</option>'; ?></select></div><div><label for="b2">Full name</label><input id="b2" name="full_name" required></div>
  <div><label for="b3">Username</label><input id="b3" name="username" required></div><div><label for="b4">Password (8 or more characters)</label><input id="b4" type="password" name="password" minlength="8" required></div></div>
  <div class="acts"><button class="btn" type="submit">Create account</button></div></form></section>
</div>
<div class="cols">
 <section class="panel"><h3>Signing order</h3><div class="tablewrap flat"><table><thead><tr><th>Office</th><th>Group</th><th>Signs</th><th>Accounts</th></tr></thead><tbody>
 <?php foreach($offices as $o): ?><tr><td><?=e($o['name'])?></td><td><?=e($o['grp'])?></td><td><?=$o['step']==1?'In any order':($o['step']==2?'After step 1':'Last')?></td><td><?=e($o['accounts']?:'None yet')?></td></tr><?php endforeach; ?></tbody></table></div></section>
 <section class="panel"><h3>Terms</h3>
 <?php foreach($terms as $t): ?><form method="post" class="inl" data-load><?=csrf_field()?><input type="hidden" name="do" value="activate"><input type="hidden" name="term" value="<?=$t['id']?>"><span><b><?=e(term_label($t))?></b></span><?=$t['is_active']?pill('cleared','Active'):'<button class="btn ghost" type="submit">Make active</button>'?></form><?php endforeach; ?>
 <form method="post" class="form" data-load><?=csrf_field()?><input type="hidden" name="do" value="term"><div class="g2"><div><label for="t1">School year</label><input id="t1" name="school_year" placeholder="2026-2027" required></div>
  <div><label for="t2">Semester</label><select id="t2" name="semester"><option>1st Semester</option><option>2nd Semester</option><option>Summer</option></select></div></div><div class="acts"><button class="btn" type="submit">Add term</button></div></form></section>
</div>
<?php page_end();
