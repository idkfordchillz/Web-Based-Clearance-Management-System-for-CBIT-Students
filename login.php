<?php require 'includes/core.php';
if(user()){header('Location: '.home());exit;}
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();
 if(($_SESSION['lock']??0)>time()) $err='Too many failed attempts. Wait 30 seconds and try again.';
 else{
  $s=$pdo->prepare('SELECT * FROM users WHERE username=? AND is_active=1'); $s->execute([trim($_POST['username']??'')]); $u=$s->fetch();
  if($u&&password_verify($_POST['password']??'',$u['password_hash'])){
   session_regenerate_id(true); $_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['full_name'],'role'=>$u['role'],'office_id'=>$u['office_id']]; $_SESSION['tries']=0;
   log_act('LOGIN'); header('Location: '.home()); exit;
  }
  $_SESSION['tries']=($_SESSION['tries']??0)+1;
  if($_SESSION['tries']>=5){$_SESSION['lock']=time()+30;$_SESSION['tries']=0;}
  $err='Username or password is incorrect.';
 }
}
page_start('Log in','',false); ?>
<div class="login">
 <section class="login-art"><div>
  <p class="school"><?=SCHOOL?></p>
  <h2>Nine signatures, one clearance, no running around campus.</h2>
  <p>Request your clearance online, see which office is holding it up, and print the signed form once the Registrar signs.</p>
  <div class="seals" aria-hidden="true"><?=seal('cleared')?><?=seal('cleared')?><?=seal('hold')?><?=seal('pending')?><?=seal('locked')?></div>
 </div></section>
 <section class="login-form">
  <form method="post" data-load><?=csrf_field()?>
   <h1>Log in</h1>
   <?php if($err): ?><p class="msg err" role="alert"><?=e($err)?></p><?php endif; ?>
   <label for="u">Username or student number</label><input id="u" name="username" autocomplete="username" required autofocus>
   <label for="p">Password</label><input id="p" type="password" name="password" autocomplete="current-password" required>
   <button class="btn" type="submit">Log in</button>
  </form>
 </section>
</div>
<?php page_end();
