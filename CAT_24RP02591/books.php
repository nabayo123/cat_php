<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/auth.php';
// Read current filters for redirects/links and security
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$category = trim($_GET['category'] ?? '');
// Sorting
$allowedSort = ['book_id'=>'book_id','title'=>'title','authors'=>'authors','category'=>'category','available'=>'available'];
$sort = $_GET['sort'] ?? 'title';
if (!isset($allowedSort[$sort])) { $sort = 'title'; }
$dir = strtoupper($_GET['dir'] ?? 'ASC');
if (!in_array($dir, ['ASC','DESC'], true)) { $dir = 'ASC'; }
// CSRF token
if (!isset($_SESSION)) { session_start(); }
if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf_token'];
// Base query for links
$baseQuery = http_build_query(array_filter([
  'category' => $category !== '' ? $category : null,
  'page' => $page > 1 ? $page : null,
  'sort' => $sort !== 'title' ? $sort : null,
  'dir' => $dir !== 'ASC' ? $dir : null
]));
// Handle admin CRUD inline (add/update via POST, delete via GET) for admins only
$errors = [];
$success = null;
// Borrowing errors passed via query (?e=...)
if (isset($_GET['e']) && $_GET['e'] !== '') {
  $errors[] = (string)$_GET['e'];
}
// Success message via PRG
if (isset($_GET['msg']) && $_GET['msg'] !== '') {
  $success = (string)$_GET['msg'];
}
if (is_admin()) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $authors = trim($_POST['authors'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $book_id = trim($_POST['book_id'] ?? '');
    if ($title === '') $errors[] = 'Title required';
    if ($authors === '') $errors[] = 'Authors required';
    if ($category === '') $errors[] = 'Category required';
    if (!$errors) {
      if ($book_id !== '') {
        $id = (int)$book_id;
        $stmt = $pdo->prepare('UPDATE books SET title=?, authors=?, category=? WHERE book_id=?');
        $stmt->execute([$title, $authors, $category, $id]);
        $msg = 'Book updated';
      } else {
        $stmt = $pdo->prepare('INSERT INTO books(title, authors, category, available) VALUES(?,?,?,1)');
        $stmt->execute([$title, $authors, $category]);
        $msg = 'Book added';
      }
      // PRG redirect preserving filters
      $redir = 'books.php';
      if ($baseQuery) { $redir .= '?'.$baseQuery.'&msg='.urlencode($msg); }
      else { $redir .= '?msg='.urlencode($msg); }
      header('Location: '.$redir);
      exit;
    }
  }
  if (($_GET['action'] ?? '') === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
      $stmt = $pdo->prepare('DELETE FROM books WHERE book_id=?');
      $stmt->execute([$id]);
      $redir = 'books.php';
      if ($baseQuery) { $redir .= '?'.$baseQuery; }
      header('Location: '.$redir);
      exit;
    }
  }
}

// Fetch categories for filter
$cats = $pdo->query('SELECT DISTINCT category FROM books ORDER BY category')->fetchAll();

$offset = ($page - 1) * $perPage;

// Load books with optional category filter and pagination
$where = '';
$params = [];
if ($category !== '') { $where = 'WHERE category = ?'; $params[] = $category; }

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM books $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetch()['cnt'];
$pages = max(1, (int)ceil($total / $perPage));
if ($page > $pages) { $page = $pages; $offset = ($page - 1) * $perPage; }

// Fetch page
$order = $allowedSort[$sort].' '.$dir;
$sql = "SELECT * FROM books $where ORDER BY $order LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();

require_once __DIR__.'/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Available Books</h4>
  <div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Home</a>
  </div>
</div>
<?php if ($errors): ?>
  <div class="alert alert-danger"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div>
<?php endif; ?>
<?php if ($success): ?>
  <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
<?php endif; ?>
<div class="row g-3 align-items-end mb-3">
  <div class="col-md-4">
    <label class="form-label">Search</label>
    <input type="text" id="q" class="form-control" placeholder="Search by any field">
  </div>
  <div class="col-md-4">
    <label class="form-label">Category</label>
    <form id="filterForm" method="get">
      <select name="category" class="form-select" onchange="document.getElementById('filterForm').submit()">
        <option value="">All Categories</option>
        <?php foreach($cats as $c): $val=$c['category']; ?>
          <option value="<?= htmlspecialchars($val) ?>" <?= $category===$val?'selected':'' ?>><?= htmlspecialchars($val) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
  <div class="col-md-4 text-md-end">
    <?php if (!is_logged_in()): ?>
      <a class="btn btn-outline-primary mt-3 mt-md-0" href="login.php">Login to Borrow</a>
    <?php else: ?>
      <span class="text-success fw-semibold">Logged in</span>
    <?php endif; ?>
  </div>
</div>
<div class="card shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
      <table id="books" class="table table-hover align-middle">
        <thead>
          <tr>
            <th>
              <?php $nd = ($sort==='book_id'&&$dir==='ASC')?'DESC':'ASC'; $qs = http_build_query(array_filter(['category'=>$category?:null,'page'=>$page>1?$page:null,'sort'=>'book_id','dir'=>$nd])); ?>
              <a href="books.php?<?= $qs ?>" class="text-decoration-none">book_id <?= $sort==='book_id' ? ($dir==='ASC'?'▲':'▼') : '' ?></a>
            </th>
            <th>
              <?php $nd = ($sort==='title'&&$dir==='ASC')?'DESC':'ASC'; $qs = http_build_query(array_filter(['category'=>$category?:null,'page'=>$page>1?$page:null,'sort'=>'title','dir'=>$nd])); ?>
              <a href="books.php?<?= $qs ?>" class="text-decoration-none">Title <?= $sort==='title' ? ($dir==='ASC'?'▲':'▼') : '' ?></a>
            </th>
            <th>
              <?php $nd = ($sort==='authors'&&$dir==='ASC')?'DESC':'ASC'; $qs = http_build_query(array_filter(['category'=>$category?:null,'page'=>$page>1?$page:null,'sort'=>'authors','dir'=>$nd])); ?>
              <a href="books.php?<?= $qs ?>" class="text-decoration-none">Authors <?= $sort==='authors' ? ($dir==='ASC'?'▲':'▼') : '' ?></a>
            </th>
            <th>
              <?php $nd = ($sort==='category'&&$dir==='ASC')?'DESC':'ASC'; $qs = http_build_query(array_filter(['category'=>$category?:null,'page'=>$page>1?$page:null,'sort'=>'category','dir'=>$nd])); ?>
              <a href="books.php?<?= $qs ?>" class="text-decoration-none">Category <?= $sort==='category' ? ($dir==='ASC'?'▲':'▼') : '' ?></a>
            </th>
            <th>
              <?php $nd = ($sort==='available'&&$dir==='ASC')?'DESC':'ASC'; $qs = http_build_query(array_filter(['category'=>$category?:null,'page'=>$page>1?$page:null,'sort'=>'available','dir'=>$nd])); ?>
              <a href="books.php?<?= $qs ?>" class="text-decoration-none">Status <?= $sort==='available' ? ($dir==='ASC'?'▲':'▼') : '' ?></a>
            </th>
            <th>
              <div class="d-flex justify-content-between align-items-center">
                <span>Actions</span>
                <?php if (is_admin()): ?>
                  <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#bookModal" data-mode="add">Add</button>
                <?php endif; ?>
              </div>
            </th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$books): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No books found<?php if($category!==''):?> in category "<?= htmlspecialchars($category) ?>"<?php endif; ?>.</td></tr>
          <?php endif; ?>
          <?php foreach($books as $b): ?>
            <tr>
              <td><?= (int)$b['book_id'] ?></td>
              <td><?= htmlspecialchars($b['title']) ?></td>
              <td><?= htmlspecialchars($b['authors']) ?></td>
              <td><?= htmlspecialchars($b['category']) ?></td>
              <td>
                <?php if ((int)$b['available'] === 1): ?>
                  <span class="badge text-bg-success">Available</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Borrowed</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex gap-2 flex-wrap">
                  <div class="btn-group" role="group" aria-label="Actions">
                    <?php if ((int)$b['available'] === 1): ?>
                      <?php if (is_logged_in()): ?>
                        <a class="btn btn-sm btn-primary" title="Borrow" href="borrow.php?book_id=<?= (int)$b['book_id'] ?>&<?= $baseQuery ?>">Borrow</a>
                      <?php else: ?>
                        <a class="btn btn-sm btn-outline-primary" title="Login to Borrow" href="login.php">Login</a>
                      <?php endif; ?>
                    <?php else: ?>
                      <button class="btn btn-sm btn-outline-secondary" title="Not Available" disabled>Unavailable</button>
                    <?php endif; ?>
                    <?php if (is_admin()): ?>
                      <a class="btn btn-sm btn-outline-warning" title="Toggle availability"
                         href="books.php?<?= $baseQuery.($baseQuery?'&':'') ?>action=toggle&id=<?= (int)$b['book_id'] ?>&csrf=<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
                        <?= (int)$b['available']===1 ? 'Mark Unavailable' : 'Mark Available' ?>
                      </a>
                      <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit"
                        data-bs-toggle="modal" data-bs-target="#bookModal"
                        data-mode="edit"
                        data-id="<?= (int)$b['book_id'] ?>"
                        data-title="<?= htmlspecialchars($b['title'], ENT_QUOTES) ?>"
                        data-authors="<?= htmlspecialchars($b['authors'], ENT_QUOTES) ?>"
                        data-category="<?= htmlspecialchars($b['category'], ENT_QUOTES) ?>"
                      >Edit</button>
                      <a class="btn btn-sm btn-outline-danger" title="Delete"
                         href="books.php?<?= $baseQuery.($baseQuery?'&':'') ?>action=delete&id=<?= (int)$b['book_id'] ?>&csrf=<?= htmlspecialchars($csrf, ENT_QUOTES) ?>" onclick="return confirm('Delete this book?')">Delete</a>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php if ($pages > 1): ?>
<nav aria-label="Books pagination" class="mt-3">
  <ul class="pagination justify-content-center">
    <?php 
      $base = 'books.php?'.http_build_query(array_filter([
        'category' => $category !== '' ? $category : null
      ]));
      $prev = max(1, $page-1); $next = min($pages, $page+1);
    ?>
    <li class="page-item <?= $page<=1?'disabled':'' ?>">
      <a class="page-link" href="<?= $base.($base?'&':'') ?>page=<?= $prev ?>">Previous</a>
    </li>
    <li class="page-item disabled"><span class="page-link">Page <?= $page ?> of <?= $pages ?></span></li>
    <li class="page-item <?= $page>=$pages?'disabled':'' ?>">
      <a class="page-link" href="<?= $base.($base?'&':'') ?>page=<?= $next ?>">Next</a>
    </li>
  </ul>
  <div class="text-center text-muted small">Showing <?= count($books) ?> of <?= $total ?> total</div>
</nav>
<?php endif; ?>
<?php if (is_admin()): ?>
<!-- Book Add/Edit Modal -->
<div class="modal fade" id="bookModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="bookModalLabel">Add Book</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post" action="books.php" class="needs-validation" novalidate>
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
        <div class="modal-body">
          <input type="hidden" name="book_id" id="book_id">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" id="title" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Authors</label>
            <input type="text" name="authors" id="authors" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <input type="text" name="category" id="category" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
 </div>
<script>
  const bookModal = document.getElementById('bookModal');
  if (bookModal) {
    bookModal.addEventListener('show.bs.modal', event => {
      const button = event.relatedTarget;
      const mode = button?.getAttribute('data-mode') || 'add';
      const titleEl = document.getElementById('title');
      const authorsEl = document.getElementById('authors');
      const categoryEl = document.getElementById('category');
      const idEl = document.getElementById('book_id');
      const modalLabel = document.getElementById('bookModalLabel');
      if (mode === 'edit') {
        modalLabel.textContent = 'Edit Book';
        idEl.value = button.getAttribute('data-id') || '';
        titleEl.value = button.getAttribute('data-title') || '';
        authorsEl.value = button.getAttribute('data-authors') || '';
        categoryEl.value = button.getAttribute('data-category') || '';
      } else {
        modalLabel.textContent = 'Add Book';
        idEl.value = '';
        titleEl.value = '';
        authorsEl.value = '';
        categoryEl.value = '';
      }
    });
  }
  // basic bootstrap validation
  (()=>{ 'use strict'; const forms=document.querySelectorAll('.needs-validation'); Array.from(forms).forEach(form=>{ form.addEventListener('submit',evt=>{ if(!form.checkValidity()){ evt.preventDefault(); evt.stopPropagation(); } form.classList.add('was-validated'); },false); }); })();
</script>
<?php endif; ?>
<script src="/CAT_24RP02591/search.js"></script>
<?php require_once __DIR__.'/includes/footer.php'; ?>
