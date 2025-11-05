<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/auth.php';
require_login();
$u=current_user();
$stmt=$pdo->prepare('SELECT b.book_id,b.title,b.authors,bb.borrow_date,bb.return_date FROM borrowed_books bb JOIN books b ON b.book_id=bb.book_id WHERE bb.student_id=? ORDER BY bb.borrow_date DESC');
$stmt->execute([$u['student_id']]);
$my=$stmt->fetchAll();
require_once __DIR__.'/includes/header.php';
?>
<h4 class="mb-3">Dashboard</h4>
<div class="row g-3">
  <div class="col-md-4">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="h6">Welcome</div>
        <div><strong><?= htmlspecialchars($u['username']) ?></strong></div>
        <div class="text-muted">Student ID: <?= htmlspecialchars($u['student_id']) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0">My Borrowed Books</h6>
          <a href="books.php" class="btn btn-sm btn-outline-primary">Browse Books</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover">
            <thead><tr><th>Title</th><th>Authors</th><th>Borrowed</th><th>Return</th><th></th></tr></thead>
            <tbody>
              <?php foreach($my as $row): ?>
                <tr>
                  <td><?= htmlspecialchars($row['title']) ?></td>
                  <td><?= htmlspecialchars($row['authors']) ?></td>
                  <td><?= htmlspecialchars($row['borrow_date']) ?></td>
                  <td><?= htmlspecialchars($row['return_date'] ?? '-') ?></td>
                  <td>
                    <?php if(!$row['return_date']): ?>
                      <a class="btn btn-sm btn-success" href="return.php?book_id=<?= (int)$row['book_id'] ?>">Mark Returned</a>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php if (is_admin()): ?>
<div class="row mt-4">
  <div class="col-12">
    <div class="card shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="mb-0">Admin: Manage Books</h6>
          <a class="btn btn-sm btn-primary" href="admin/books_admin.php" target="_blank">Open in new tab</a>
        </div>
        <div class="ratio ratio-16x9">
          <iframe src="admin/books_admin.php" title="Manage Books" style="border:0; width:100%; height:100%"></iframe>
        </div>
      </div>
    </div>
  </div>
  
</div>
<?php endif; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
