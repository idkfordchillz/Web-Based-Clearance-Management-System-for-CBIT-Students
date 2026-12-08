<?php require 'includes/core.php'; require_login();
$id=(int)($_GET['id']??0);
$c=$pdo->prepare('SELECT cl.*,s.full_name,s.student_no,s.program,s.year_level,s.user_id,t.school_year,t.semester FROM clearances cl JOIN students s ON s.id=cl.student_id JOIN terms t ON t.id=cl.term_id WHERE cl.id=?'); $c->execute([$id]); $c=$c->fetch();
if(!$c||(user()['role']==='student'&&$c['user_id']!=user()['id']))die('Clearance not found.');
$it=items($id); usort($it,fn($a,$b)=>$a['sort']<=>$b['sort']); $ok=$c['status']==='Completed';
page_start(ref($id),user()['role']==='student'?'dashboard.php':'admin.php'); ?>
<div class="noprint bar"><a class="btn ghost" href="<?=home()?>">Back</a><span class="sp"></span><button class="btn" onclick="window.print()">Print this form</button></div>
<article class="paper">
 <header><p class="school"><?=SCHOOL?></p><h1>Student Clearance Form</h1><p><?=e(term_label($c))?></p></header>
 <dl class="info"><div><dt>Student</dt><dd><?=e($c['full_name'])?></dd></div><div><dt>Student number</dt><dd><?=e($c['student_no'])?></dd></div><div><dt>Program and year</dt><dd><?=e($c['program'])?>, <?=ord_year($c['year_level'])?> year</dd></div><div><dt>Reference</dt><dd><?=ref($id)?></dd></div></dl>
 <table><thead><tr><th>Office</th><th>Status</th><th>Remarks</th><th>Signed by</th></tr></thead><tbody>
 <?php foreach(['Offices','Laboratories'] as $g): ?><tr class="grp"><td colspan="4"><?=$g?></td></tr>
  <?php foreach($it as $i) if($i['grp']===$g): ?><tr><td><?=e($i['name'])?></td><td><?=e($i['status']==='Pending'?'Not yet signed':$i['status'])?></td><td><?=e($i['remarks'])?></td><td><?=$i['status']==='Cleared'?e($i['signer']).'<br><small>'.e(date('M j, Y',strtotime($i['acted_at']))).'</small>':''?></td></tr><?php endif; endforeach; ?></tbody></table>
 <footer><div class="verdict <?=$ok?'ok':'no'?>"><?=$ok?'CLEARED':'NOT YET CLEARED'?></div><p><?=$ok?'All nine signatures are complete. Completed on '.e(date('F j, Y',strtotime($c['completed_at']))).'.':'This form is not valid until all nine signatures are complete.'?></p></footer>
</article>
<?php page_end();
