<?php require_once __DIR__ . '/auth.php'; ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RP Karongi Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/CAT_24RP02591/assets/css/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/CAT_24RP02591/index.php">RP Karongi Library</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/register.php">Register</a></li>
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/login.php">Login</a></li>
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/books.php">Books</a></li>
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/index.php#contact">Contact</a></li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <?php if (is_logged_in()): $u=current_user(); ?>
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/dashboard.php">Dashboard</a></li>
        <?php if (is_admin()): ?>
        <li class="nav-item"><a class="nav-link" href="/CAT_24RP02591/admin/books_admin.php">Manage Books</a></li>
        <?php endif; ?>
        <li class="nav-item"><span class="navbar-text me-2">Hello, <?= htmlspecialchars($u['username']) ?></span></li>
        <li class="nav-item"><a class="btn btn-light btn-sm" href="/CAT_24RP02591/logout.php">Logout</a></li>
        <?php else: ?>
        <li class="nav-item"><a class="btn btn-light btn-sm" href="/CAT_24RP02591/login.php">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="py-4">
  <div class="container">
