<?php
// ===== CONFIG (change DB_PASS only if your MySQL root has a password) =====
const DB_HOST='localhost',DB_NAME='sjit_clearance',DB_USER='root',DB_PASS='';
const SCHOOL='Saint Joseph Institute of Technology';
session_start();
try{ $pdo=new PDO('mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',DB_USER,DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); }
catch(PDOException $e){ die('Cannot connect to the database. Start MySQL in XAMPP, then import database.sql in phpMyAdmin.'); }
require __DIR__.'/seed.php';

// ===== Security and session helpers =====
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function csrf_field(){ if(empty($_SESSION['t']))$_SESSION['t']=bin2hex(random_bytes(16)); return '<input type="hidden" name="_t" value="'.$_SESSION['t'].'">';}
function csrf_check(){ if(!hash_equals($_SESSION['t']??'',$_POST['_t']??'')){http_response_code(419);die('Invalid request token. Go back and try again.');}}
function user(){return $_SESSION['user']??null;}
function home(){ $r=user()['role']??''; return $r==='student'?'dashboard.php':($r==='office'?'queue.php':'admin.php'); }
function require_login(){ if(!user()){header('Location: login.php');exit;}}
function require_role(...$roles){ require_login(); if(!in_array(user()['role'],$roles,true)){header('Location: '.home());exit;}}
function flash($m=null){ if($m!==null){$_SESSION['f']=$m;return;} $x=$_SESSION['f']??null; unset($_SESSION['f']); return $x;}
function log_act($a,$d=''){ global $pdo; $pdo->prepare('INSERT INTO activity_log(user_id,action,details) VALUES(?,?,?)')->execute([user()['id']??null,$a,$d]); }

// ===== Clearance workflow engine =====
// An office is unlocked only when every office with a lower step is Cleared:
// step 1 (7 offices, any order) -> step 2 (College Dean) -> step 3 (Registrar)
function active_term(){ global $pdo; return $pdo->query('SELECT * FROM terms WHERE is_active=1 LIMIT 1')->fetch()?:null; }
function term_label($t){ return $t['semester'].', S.Y. '.$t['school_year']; }
function ref($id){ return 'CLR-'.sprintf('%05d',$id); }
function items($cid){ global $pdo;
 $s=$pdo->prepare('SELECT ci.*,o.name,o.grp,o.step,o.sort,u.full_name signer FROM clearance_items ci JOIN offices o ON o.id=ci.office_id LEFT JOIN users u ON u.id=ci.acted_by WHERE ci.clearance_id=? ORDER BY o.step,o.sort');
 $s->execute([$cid]); $r=$s->fetchAll();
 foreach($r as &$i){ $i['waiting']=[]; foreach($r as $j) if($j['step']<$i['step']&&$j['status']!=='Cleared')$i['waiting'][]=$j['name']; $i['unlocked']=!$i['waiting']; }
 unset($i); return $r; }
function tile_state($i){ return $i['status']==='Cleared'?'cleared':($i['status']==='On hold'?'hold':(!$i['unlocked']?'locked':'pending')); }
function done_count($it){ return count(array_filter($it,fn($i)=>$i['status']==='Cleared')); }
function stage($it){ $left=array_values(array_filter($it,fn($i)=>$i['status']!=='Cleared')); if(!$left)return ['Completed','done'];
 $s=min(array_column($left,'step')); $holds=count(array_filter($it,fn($i)=>$i['status']==='On hold'));
 if($s==1) $lbl='Waiting on '.count(array_filter($left,fn($i)=>$i['step']==1)).' of '.count(array_filter($it,fn($i)=>$i['step']==1)).' offices';
 else{ foreach($left as $i) if($i['step']==$s){$lbl='Ready for '.$i['name'];break;} }
 return [$lbl,$holds?'hold':'progress']; }

// ===== View helpers =====
function ini($n){ $p=preg_split('/\s+/',trim($n)); return strtoupper(substr($p[0],0,1).(count($p)>1?substr(end($p),0,1):'')); }
function ord_year($y){ return [1=>'1st',2=>'2nd',3=>'3rd',4=>'4th'][$y]??$y.'th'; }
function seal($k){ $p=['cleared'=>'<path d="M6 12.5l4 4 8-9"/>','hold'=>'<path d="M9 6v12M15 6v12"/>','pending'=>'<circle cx="12" cy="12" r="7"/><path d="M12 8v4l3 2"/>','locked'=>'<rect x="6" y="11" width="12" height="9" rx="2"/><path d="M8.5 11V8a3.5 3.5 0 017 0v3"/>'][$k];
 return '<span class="seal"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg></span>'; }
function pill($k,$t){ return '<span class="pill s-'.$k.'">'.e($t).'</span>'; }
function strip($it){ $h='<span class="strip" role="img" aria-label="Progress by office">'; foreach($it as $i)$h.='<i class="s-'.tile_state($i).'" title="'.e($i['name'].': '.$i['status']).'"></i>'; return $h.'</span>'; }
function ring($d,$t,$z=110){ $c=263.9; $p=$t?$d/$t:0; $full=$d>=$t&&$t>0;
 return '<svg class="ring'.($full?' full':'').'" width="'.$z.'" height="'.$z.'" viewBox="0 0 100 100" role="img" aria-label="'.$d.' of '.$t.' signatures"><circle class="r-bg" cx="50" cy="50" r="42"/><circle class="r-fg" cx="50" cy="50" r="42" stroke-dasharray="'.round($p*$c,1).' '.$c.'" transform="rotate(-90 50 50)"/><text x="50" y="56" text-anchor="middle" class="r-t">'.$d.'/'.$t.'</text></svg>'; }

// ===== Layout =====
function page_start($title,$active='',$shell=true){ global $SHELL; $SHELL=$shell; $u=user(); $f=flash();
 $nav=[]; if($u){ if($u['role']==='student')$nav=[['dashboard.php','My clearance']]; elseif($u['role']==='office')$nav=[['queue.php','Review queue']]; else $nav=[['admin.php','Overview'],['manage.php','Manage']]; }
 $role=['student'=>'Student','office'=>'Office signatory','admin'=>'Administrator'][$u['role']??'']??'';
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($title)?> | SJIT Clearance</title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('sjit-theme')||'light'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,500;6..72,700&family=Public+Sans:wght@400;500;700&display=swap">
<link rel="stylesheet" href="assets/css/style.css">
</head><body class="<?=$shell&&$u?'':'bare'?>">
<?php if($shell&&$u): ?>
<header class="hdr"><div class="hdr-in">
 <a class="logo" href="<?=home()?>"><span class="mark">SJ</span><span class="lt"><b>Clearance</b><small><?=SCHOOL?></small></span></a>
 <button class="ib menu" id="menu" aria-label="Open menu"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
 <nav class="hnav" id="hnav" aria-label="Main"><?php foreach($nav as [$h,$t]) echo '<a href="'.$h.'"'.($active===$h?' class="on" aria-current="page"':'').'>'.$t.'</a>'; ?></nav>
 <button class="ib" id="theme" aria-label="Switch light or dark theme"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M20 14.5A8.5 8.5 0 019.5 4 8.5 8.5 0 1020 14.5z"/></svg></button>
 <div class="me"><b><?=e($u['name'])?></b><small><?=$role?></small></div><a class="out" href="logout.php">Log out</a>
</div></header>
<main class="wrap">
<?php endif; if($f): ?><div class="toast" role="status"><?=e($f)?></div><?php endif;
}
function page_end(){ global $SHELL; echo ($SHELL?'</main>':'').'<script src="assets/js/app.js"></script></body></html>'; }

if(!$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) seed_demo();
