<?php require 'includes/core.php'; require_role('office');
$oid=(int)user()['office_id']; $term=active_term();
$on=$pdo->prepare('SELECT name FROM offices WHERE id=?'); $on->execute([$oid]); $oname=$on->fetchColumn();
if($_SERVER['REQUEST_METHOD']==='POST'){ csrf_check();
 $iid=(int)($_POST['item']??0); $new=$_POST['status']??''; $rm=trim($_POST['remarks']??''); $msg='That request could not be updated.';
 $r=$pdo->prepare('SELECT ci.*,cl.status cstatus FROM clearance_items ci JOIN clearances cl ON cl.id=ci.clearance_id WHERE ci.id=? AND ci.office_id=?'); $r->execute([$iid,$oid]); $row=$r->fetch();
 if($row&&in_array($new,['Cleared','On hold'],true)){
  $me=null; foreach(items($row['clearance_id']) as $i) if($i['id']==$iid)$me=$i;
  if($row['cstatus']==='Completed') $msg='This clearance is already completed and locked.';
  elseif(!$me['unlocked']) $msg='Locked. This office opens after: '.implode(', ',$me['waiting']).'.';
  elseif($new==='On hold'&&strlen($rm)<5) $msg='Enter the reason for the hold (at least 5 characters).';
  else{
   $pdo->prepare('UPDATE clearance_items SET status=?,remarks=?,acted_by=?,acted_at=NOW() WHERE id=?')->execute([$new,$rm,user()['id'],$iid]);
   $left=$pdo->prepare("SELECT COUNT(*) FROM clearance_items WHERE clearance_id=? AND status<>'Cleared'"); $left->execute([$row['clearance_id']]);
   if(!$left->fetchColumn()) $pdo->prepare("UPDATE clearances SET status='Completed',completed_at=NOW() WHERE id=?")->execute([$row['clearance_id']]);
   log_act($new==='Cleared'?'CLEAR':'HOLD',ref($row['clearance_id']).' at '.$oname);
   $msg=$new==='Cleared'?'Cleared and signed.':'Placed on hold. The student can see your reason.'; } }
 flash($msg); header('Location: queue.php?tab='.urlencode($_POST['tab']??'ready')); exit; }
$rows=[]; if($term){ $s=$pdo->prepare('SELECT ci.id item,ci.status,ci.remarks,ci.acted_at,cl.id cid,cl.status cstatus,s.full_name,s.student_no,s.program,s.year_level FROM clearance_items ci JOIN clearances cl ON cl.id=ci.clearance_id JOIN students s ON s.id=cl.student_id WHERE ci.office_id=? AND cl.term_id=? ORDER BY s.full_name'); $s->execute([$oid,$term['id']]); $rows=$s->fetchAll(); }
$cnt=['ready'=>0,'hold'=>0,'signed'=>0,'waiting'=>0];
foreach($rows as &$r){ $r['items']=items($r['cid']); foreach($r['items'] as $i) if($i['id']==$r['item'])$me=$i;
 $r['me']=$me; $r['cat']=$r['status']==='Cleared'?'signed':(!$me['unlocked']?'waiting':($r['status']==='On hold'?'hold':'ready')); $cnt[$r['cat']]++; } unset($r);
$tab=$_GET['tab']??'ready'; if(!isset($cnt[$tab]))$tab='ready';
$show=array_values(array_filter($rows,fn($r)=>$r['cat']===$tab));
$tabs=['ready'=>'Ready to review','hold'=>'On hold','signed'=>'Signed','waiting'=>'Waiting on other offices'];
page_start($oname,'queue.php'); ?>
<?php if(!$term): ?><div class="empty"><h2>No clearance period is open</h2></div><?php else: ?>
<p class="mut lead">Clearance requests for <?=e(term_label($term))?>. <?=$oname==='College Dean'?'You can sign once all seven offices have cleared the student.':($oname==='Registrar'?'You sign last, after the College Dean.':'You can review any request at any time.')?></p>
<div class="tabs"><?php foreach($tabs as $k=>$t) echo '<a href="?tab='.$k.'"'.($tab===$k?' class="on"':'').'>'.$t.' <b>'.$cnt[$k].'</b></a>'; ?></div>
<?php if(!$show): ?><div class="empty"><h2>Nothing here</h2><p>Requests will appear in this list as students send them.</p></div><?php endif;
foreach($show as $r): ?>
<article class="req">
 <div class="who2"><span class="av"><?=e(ini($r['full_name']))?></span><span><b><?=e($r['full_name'])?></b><small><?=e($r['student_no'])?>. <?=e($r['program'])?>, <?=ord_year($r['year_level'])?> year</small></span></div>
 <div class="pr"><?=strip($r['items'])?><small><?=done_count($r['items'])?> of <?=count($r['items'])?> signed</small></div>
 <div class="act">
 <?php if($r['cat']==='waiting'): ?><p class="mut sm">Locked. Waiting for: <?=e(implode(', ',$r['me']['waiting']))?></p>
 <?php elseif($r['cstatus']==='Completed'): ?><?=pill('cleared','Completed and locked')?>
 <?php else: ?>
  <form method="post" class="decide" data-load><?=csrf_field()?><input type="hidden" name="item" value="<?=$r['item']?>"><input type="hidden" name="tab" value="<?=e($tab)?>">
   <label class="sr" for="r<?=$r['item']?>">Remarks</label><input id="r<?=$r['item']?>" name="remarks" maxlength="250" value="<?=e($r['remarks'])?>" placeholder="Remarks. Required when putting on hold.">
   <div class="acts"><?php if($r['status']!=='Cleared'): ?><button class="btn" name="status" value="Cleared" data-confirm="Clear <?=e($r['full_name'])?> and sign?">Clear and sign</button><?php endif; ?>
   <button class="btn ghost danger" name="status" value="On hold" data-needs="remarks"><?=$r['status']==='On hold'?'Update hold reason':'Put on hold'?></button></div></form>
 <?php endif; ?></div>
</article>
<?php endforeach; endif; page_end();
