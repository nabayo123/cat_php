<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/auth.php';
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
  $email=trim($_POST['email']??'');
  $password=$_POST['password']??'';
  if(!filter_var($email,FILTER_VALIDATE_EMAIL))$errors[]='Valid email is required';
  if($password==='')$errors[]='Password is required';
  if(!$errors){
    $stmt=$pdo->prepare('SELECT id,username,email,password_hash,student_id,role FROM users WHERE email=?');
    $stmt->execute([$email]);
    $user=$stmt->fetch();
    if($user && password_verify($password,$user['password_hash'])){
      $_SESSION['user']=$user;
      header('Location: dashboard.php');
      exit;
    } else { $errors[]='Invalid credentials'; }
  }
}
require_once __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title mb-3">Login</h5>
        <?php if($errors): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('htmlspecialchars',$errors)); ?></div><?php endif; ?>
        <form method="post" novalidate class="needs-validation">
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email']??'') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-primary w-100">Login</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
(()=>{ 'use strict'; const forms=document.querySelectorAll('.needs-validation'); Array.from(forms).forEach(form=>{ form.addEventListener('submit',event=>{ if(!form.checkValidity()){ event.preventDefault(); event.stopPropagation(); } form.classList.add('was-validated'); },false); }); })();
</script>
<?php require_once __DIR__.'/includes/footer.php'; ?>
