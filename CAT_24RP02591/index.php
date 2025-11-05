<?php require_once __DIR__.'/includes/header.php'; ?>
<div class="row align-items-center mb-5">
  <div class="col-md-6">
    <h1 class="display-6">Welcome to RP Karongi Library</h1>
    <p class="lead">Register, login, browse books, and borrow online.</p>
    <a href="register.php" class="btn btn-primary me-2">Get Started</a>
    <a href="books.php" class="btn btn-outline-primary">Browse Books</a>
    <?php if (function_exists('is_logged_in') && is_logged_in()): ?>
      <a href="dashboard.php" class="btn btn-success ms-2">Dashboard</a>
    <?php endif; ?>
  </div>
  <div class="col-md-6">
    <div class="card shadow-sm">
      <div class="card-body">
        <h5 class="card-title">Quick Links</h5>
        <ul class="mb-0">
          <li>email:admin@rpkarongi.ac.rw</li>
          <li>tel:+25078867686</li>
         
        </ul>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
