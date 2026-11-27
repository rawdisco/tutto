<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
$action=$_GET['action'] ?? '';
if ($action==='me' && $_SERVER['REQUEST_METHOD']==='GET') {
 if (empty($_SESSION['tutto_user_id'])) json_response(['authenticated'=>false],401);
 json_response(['authenticated'=>true,'email'=>$_SESSION['tutto_email'] ?? '']);
}
if ($action==='login' && $_SERVER['REQUEST_METHOD']==='POST') {
 $body=json_body(); $email=strtolower(trim((string)($body['email']??''))); $password=(string)($body['password']??'');
 $q=db()->prepare('SELECT id,email,password_hash FROM tutto_users WHERE email=? LIMIT 1'); $q->execute([$email]); $user=$q->fetch();
 if (!$user || !password_verify($password,$user['password_hash'])) json_response(['error'=>'invalid_credentials'],401);
 session_regenerate_id(true); $_SESSION['tutto_user_id']=(int)$user['id']; $_SESSION['tutto_email']=$user['email']; json_response(['authenticated'=>true]);
}
if ($action==='logout' && $_SERVER['REQUEST_METHOD']==='POST') { $_SESSION=[]; session_destroy(); json_response(['ok'=>true]); }
json_response(['error'=>'not_found'],404);
