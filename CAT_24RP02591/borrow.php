<?php
require_once __DIR__.'/includes/db.php';
require_once __DIR__.'/includes/auth.php';
require_login();
$u=current_user();
$book_id=(int)($_GET['book_id']??0);
if($book_id<=0){ header('Location: books.php?e=Invalid'); exit; }
$pdo->beginTransaction();
try{
  $stmt=$pdo->prepare('SELECT available FROM books WHERE book_id=? FOR UPDATE');
  $stmt->execute([$book_id]);
  $book=$stmt->fetch();
  if(!$book){ throw new Exception('Book not found'); }
  if((int)$book['available']===0){ throw new Exception('Book unavailable'); }
  $stmt=$pdo->prepare('INSERT INTO borrowed_books(student_id,book_id,borrow_date) VALUES (?,?,NOW())');
  $stmt->execute([$u['student_id'],$book_id]);
  $stmt=$pdo->prepare('UPDATE books SET available=0 WHERE book_id=?');
  $stmt->execute([$book_id]);
  $pdo->commit();
  header('Location: dashboard.php');
}catch(Exception $ex){
  $pdo->rollBack();
  header('Location: books.php?e='.urlencode($ex->getMessage()));
}
