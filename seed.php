<?php
// First run only: demo accounts and sample clearances in different stages.
function seed_demo(){ global $pdo;
 $h=fn($p)=>password_hash($p,PASSWORD_DEFAULT);
 $u=$pdo->prepare('INSERT INTO users(full_name,username,password_hash,role,office_id) VALUES(?,?,?,?,?)');
 $u->execute(['System Administrator','admin',$h('admin123'),'admin',null]);
 $acct=['Library'=>'library','Student Personnel Services'=>'sps','Book Center'=>'bookcenter','Assessment'=>'assessment','Computer Laboratory'=>'complab','College Governor'=>'governor','Supreme Student Council'=>'ssc','College Dean'=>'dean','Registrar'=>'registrar'];
 $offs=$pdo->query('SELECT name,id FROM offices')->fetchAll(PDO::FETCH_KEY_PAIR); $ou=[];
 foreach($acct as $name=>$un){ $u->execute([$name.' Signatory',$un,$h('office123'),'office',$offs[$name]]); $ou[$name]=(int)$pdo->lastInsertId(); }
 $term=(int)$pdo->query('SELECT id FROM terms WHERE is_active=1')->fetchColumn();
 $S=[['2022-0101','Juan Dela Cruz','BSIT',4,'student'],['2022-0102','Maria Santos','BSIT',4,null],['2022-0103','Carlo Reyes','BSBA',4,null],['2022-0104','Angela Ramos','BSIT',3,null],
     ['2022-0105','Ryan Navarro','BSIT',4,null],['2022-0106','Sofia Mendoza','BSBA',4,null],['2022-0107','Miguel Torres','BSIT',3,null],['2022-0108','Bea Villanueva','BSBA',2,null]];
 $s1=['Library','Student Personnel Services','Book Center','Assessment','Computer Laboratory','College Governor','Supreme Student Council'];
 $state=[
  0=>['Library'=>['Cleared','',6],'Student Personnel Services'=>['Cleared','',5],'Computer Laboratory'=>['Cleared','',4],'College Governor'=>['Cleared','',3],
      'Book Center'=>['On hold','Unreturned book: Database Systems. Please return it to the Book Center.',2]],
  1=>array_fill_keys($s1,['Cleared','',2]),
  2=>array_fill_keys(array_merge($s1,['College Dean','Registrar']),['Cleared','',1]),
  3=>[],
  4=>array_fill_keys(array_diff($s1,['Assessment']),['Cleared','',3])+['Assessment'=>['On hold','Unpaid balance. Please settle it at the Assessment office.',1]]];
 $su=$pdo->prepare('INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,?)');
 $si=$pdo->prepare('INSERT INTO students(student_no,full_name,program,year_level,user_id) VALUES(?,?,?,?,?)');
 $up=$pdo->prepare('UPDATE clearance_items SET status=?,remarks=?,acted_by=?,acted_at=? WHERE clearance_id=? AND office_id=?');
 foreach($S as $n=>[$no,$name,$prog,$yr,$un]){
  $su->execute([$name,$un?:$no,$h('student123'),'student']); $uid=(int)$pdo->lastInsertId();
  $si->execute([$no,$name,$prog,$yr,$uid]); $sid=(int)$pdo->lastInsertId();
  if($n>4)continue;
  $pdo->prepare('INSERT INTO clearances(student_id,term_id) VALUES(?,?)')->execute([$sid,$term]); $cid=(int)$pdo->lastInsertId();
  $pdo->exec("INSERT INTO clearance_items(clearance_id,office_id) SELECT $cid,id FROM offices");
  foreach($state[$n] as $o=>[$st,$rm,$d]) $up->execute([$st,$rm,$ou[$o],date('Y-m-d H:i:s',strtotime("-$d day")),$cid,$offs[$o]]);
  if($n==2)$pdo->exec("UPDATE clearances SET status='Completed',completed_at=NOW() WHERE id=$cid");
 }
}
