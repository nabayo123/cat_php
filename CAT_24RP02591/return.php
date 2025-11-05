<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/auth.php';
require_login();
$u=current_user();
$book_id=(int)($_GET['book_id']??0);
if($book_id<=0){ header('Location: dashboard.php'); exit; }
$pdo->beginTransaction();
try{
  $stmt=$pdo->prepare('UPDATE borrowed_books SET return_date=NOW() WHERE book_id=? AND student_id=? AND return_date IS NULL');
  $stmt->execute([$book_id,$u['student_id']]);
  $stmt=$pdo->prepare('UPDATE books SET available=1 WHERE book_id=?');
  $stmt->execute([$book_id]);
  $pdo->commit();
  header('Location: dashboard.php');
}catch(Exception $ex){ $pdo->rollBack(); header('Location: dashboard.php?e=1'); }
