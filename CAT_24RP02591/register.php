<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/auth.php';
$errors=[];$success=null;
if($_SERVER['REQUEST_METHOD']==='POST'){
  $username=trim($_POST['username']??'');
  $email=trim($_POST['email']??'');
  $student_id=trim($_POST['student_id']??'');
  $password=$_POST['password']??'';
  if($username==='')$errors[]='Username is required';
  if(!filter_var($email,FILTER_VALIDATE_EMAIL))$errors[]='Valid email is required';
  if($student_id==='')$errors[]='Student ID is required';
  if(strlen($password)<6)$errors[]='Password must be at least 6 characters';
  if(!$errors){
    $stmt=$pdo->prepare('SELECT id FROM users WHERE email=? OR student_id=?');
    $stmt->execute([$email,$student_id]);
    if($stmt->fetch()){$errors[]='Email or Student ID already registered';}
    else{
      $hash=password_hash($password,PASSWORD_DEFAULT);
      $stmt=$pdo->prepare('INSERT INTO users(username,email,password_hash,student_id,role) VALUES(?,?,?,?,?)');
      $stmt->execute([$username,$email,$hash,$student_id,'student']);
      $success='Registration successful. You can now login.';
    }
  }
}
require_once __DIR__.'/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title mb-3">Student Registration</h5>
        <?php if($errors): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('htmlspecialchars',$errors)); ?></div><?php endif; ?>
        <?php if($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <form method="post" novalidate class="needs-validation">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($_POST['username']??'') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email']??'') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Student ID</label>
            <input type="text" name="student_id" class="form-control" required value="<?= htmlspecialchars($_POST['student_id']??'') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6">
          </div>
          <button class="btn btn-primary w-100">Register</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
(()=>{ 'use strict'; const forms=document.querySelectorAll('.needs-validation'); Array.from(forms).forEach(form=>{ form.addEventListener('submit',event=>{ if(!form.checkValidity()){ event.preventDefault(); event.stopPropagation(); } form.classList.add('was-validated'); },false); }); })();
</script>
<?php require_once __DIR__.'/includes/footer.php'; ?>
