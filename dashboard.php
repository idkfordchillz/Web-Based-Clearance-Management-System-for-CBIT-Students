<?php require 'includes/core.php'; require_role('student');
$s=$pdo->prepare('SELECT * FROM students WHERE user_id=?'); $s->execute([user()['id']]); $stu=$s->fetch(); if(!$stu)die('No student record is linked to this account.');
$term=active_term(); $q=$pdo->prepare('SELECT * FROM clearances WHERE student_id=? AND term_id=?');
if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check();
 if(!$term) flash('No clearance period is open yet.');
 else{ $q->execute([$stu['id'],$term['id']]);
  if($q->fetch()) flash('You already have a clearance request for this term.');
  else{ $pdo->beginTransaction();
   $pdo->prepare('INSERT INTO clearances(student_id,term_id) VALUES(?,?)')->execute([$stu['id'],$term['id']]); $cid=(int)$pdo->lastInsertId();
   $pdo->exec("INSERT INTO clearance_items(clearance_id,office_id) SELECT $cid,id FROM offices"); $pdo->commit();
   log_act('REQUEST',ref($cid)); flash('Clearance requested. The offices can now review it.'); } }
 header('Location: dashboard.php'); exit; }
$cl=null; if($term){ $q->execute([$stu['id'],$term['id']]); $cl=$q->fetch(); }
$it=$cl?items($cl['id']):[]; $done=done_count($it); $total=count($it);
$h=$pdo->prepare('SELECT cl.*,t.school_year,t.semester FROM clearances cl JOIN terms t ON t.id=cl.term_id WHERE cl.student_id=? AND cl.term_id<>? ORDER BY cl.id DESC'); $h->execute([$stu['id'],$term['id']??0]); $hist=$h->fetchAll();
$tile=function($i){ $k=tile_state($i); ?>
 <article class="tile st-<?=$k?>" style="--d:<?=$i['sort']*90?>ms"><?=seal($k)?>
  <h4><?=e($i['name'])?></h4>
  <p class="state"><?=['cleared'=>'Cleared','hold'=>'On hold','pending'=>'Waiting for this office','locked'=>'Locked'][$k]?></p>
  <?php if($k==='locked'): ?><p class="rm">Opens after: <?=e(implode(', ',$i['waiting']))?></p><?php endif; ?>
  <?php if($i['remarks']!==''): ?><p class="rm"><?=e($i['remarks'])?></p><?php endif; ?>
  <?php if($i['status']!=='Pending'&&$i['acted_at']): ?><small>Signed by <?=e($i['signer']?:'an office')?> on <?=e(date('M j, g:ia',strtotime($i['acted_at'])))?></small><?php endif; ?>
 </article><?php };
page_start('My clearance','dashboard.php'); ?>
<section class="who-card"><span class="av"><?=e(ini($stu['full_name']))?></span><div><h2><?=e($stu['full_name'])?></h2><p class="mut"><?=e($stu['student_no'])?>. <?=e($stu['program'])?>, <?=ord_year($stu['year_level'])?> year</p></div></section>
<?php if(!$term): ?><div class="empty"><h2>No clearance period is open</h2><p>The administrator has not opened a term yet. Check back later.</p></div>
<?php elseif(!$cl): ?>
<section class="empty"><h2>Start your clearance for <?=e(term_label($term))?></h2><p>Your request goes to all nine offices. You can follow each signature here.</p>
 <form method="post" data-load><?=csrf_field()?><button class="btn" type="submit">Request clearance</button></form></section>
<?php else: [$lbl,$key]=stage($it); ?>
<section class="slip">
 <div class="slip-h"><?=ring($done,$total,112)?>
  <div><h2>Clearance for <?=e(term_label($term))?></h2><p class="mut"><?=ref($cl['id'])?>. <?=$cl['status']==='Completed'?'Completed on '.e(date('F j, Y',strtotime($cl['completed_at']))):e($lbl)?></p></div>
  <span class="sp"></span>
  <?php if($cl['status']==='Completed'): ?><a class="btn" href="clearance_print.php?id=<?=$cl['id']?>">Print clearance form</a>
  <?php else: ?><button class="btn" disabled title="Available after the Registrar signs">Print clearance form</button><?php endif; ?></div>
 <ol class="route">
  <li class="stage"><h3>Offices and laboratories</h3><p class="mut">These seven can sign in any order.</p><div class="tiles"><?php foreach($it as $i) if($i['step']==1)$tile($i); ?></div></li>
  <li class="stage"><h3>College Dean</h3><p class="mut">Signs after all seven offices have cleared you.</p><div class="tiles"><?php foreach($it as $i) if($i['step']==2)$tile($i); ?></div></li>
  <li class="stage"><h3>Registrar</h3><p class="mut">Signs last, after the College Dean.</p><div class="tiles"><?php foreach($it as $i) if($i['step']==3)$tile($i); ?></div></li>
 </ol>
</section>
<?php endif; if($hist): ?>
<section class="panel"><h3>Earlier clearances</h3><?php foreach($hist as $x): ?><a class="rowlink" href="clearance_print.php?id=<?=$x['id']?>"><span><b><?=e(term_label($x))?></b><small><?=ref($x['id'])?></small></span><?=pill($x['status']==='Completed'?'cleared':'pending',$x['status'])?></a><?php endforeach; ?></section>
<?php endif; page_end();
