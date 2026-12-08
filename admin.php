<?php require 'includes/core.php'; require_role('admin');
$term=active_term(); $rows=[]; $new=0;
if($term){ $s=$pdo->prepare('SELECT cl.*,s.full_name,s.student_no,s.program,s.year_level FROM clearances cl JOIN students s ON s.id=cl.student_id WHERE cl.term_id=? ORDER BY s.full_name'); $s->execute([$term['id']]); $rows=$s->fetchAll();
 $n=$pdo->prepare('SELECT COUNT(*) FROM students WHERE id NOT IN(SELECT student_id FROM clearances WHERE term_id=?)'); $n->execute([$term['id']]); $new=(int)$n->fetchColumn(); }
$c=['done'=>0,'progress'=>0,'hold'=>0];
foreach($rows as &$r){ $r['items']=items($r['id']); [$r['lbl'],$r['key']]=stage($r['items']); $c[$r['key']]++; } unset($r);
$log=$pdo->query('SELECT a.*,u.full_name FROM activity_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 12')->fetchAll();
page_start('Overview','admin.php'); ?>
<?php if(!$term): ?><div class="empty"><h2>No active term</h2><p>Add and activate a term under Manage.</p><a class="btn" href="manage.php">Open Manage</a></div><?php else: ?>
<p class="mut lead"><?=e(term_label($term))?></p>
<section class="stats"><div><b><?=count($rows)?></b><span>clearance requests</span></div><div><b><?=$c['done']?></b><span>fully cleared</span></div><div><b><?=$c['progress']+$c['hold']?></b><span>still in progress</span></div><div class="warn"><b><?=$c['hold']?></b><span>with an office hold</span></div><div><b><?=$new?></b><span>students not yet requested</span></div></section>
<div class="bar"><label class="grow"><span class="sr">Search</span><input id="q" type="search" placeholder="Search by student name or number"></label>
 <label><span class="sr">Status</span><select id="fs"><option value="">All statuses</option><option value="done">Completed</option><option value="progress">In progress</option><option value="hold">With a hold</option></select></label></div>
<div class="tablewrap"><table id="tbl"><thead><tr><th>Student</th><th>Program</th><th>Progress</th><th>Where it stands</th><th></th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr data-t="<?=e(strtolower($r['full_name'].' '.$r['student_no']))?>" data-s="<?=$r['key']?>">
 <td><span class="who2"><span class="av"><?=e(ini($r['full_name']))?></span><span><b><?=e($r['full_name'])?></b><small><?=e($r['student_no'])?></small></span></span></td>
 <td><?=e($r['program'])?>, <?=ord_year($r['year_level'])?> year</td><td><?=strip($r['items'])?> <small class="mut"><?=done_count($r['items'])?>/<?=count($r['items'])?></small></td>
 <td><?=pill($r['key']==='done'?'cleared':($r['key']==='hold'?'hold':'pending'),$r['lbl'])?></td><td class="r"><a href="clearance_print.php?id=<?=$r['id']?>">View form</a></td></tr><?php endforeach; ?>
</tbody></table><p id="none" class="empty-s" hidden>No requests match your search.</p></div>
<?php endif; ?>
<section class="panel"><h3>Recent activity</h3><?php if(!$log) echo '<p class="mut">Nothing yet.</p>'; foreach($log as $l): ?><p class="logrow"><b><?=e($l['full_name']?:'System')?></b> <?=e(strtolower($l['action']))?> <?=e($l['details'])?><small><?=e(date('M j, g:ia',strtotime($l['created_at'])))?></small></p><?php endforeach; ?></section>
<?php page_end();
