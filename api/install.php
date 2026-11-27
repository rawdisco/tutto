<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
if ($_SERVER['REQUEST_METHOD']!=='POST') { header('Allow: POST'); json_response(['error'=>'method_not_allowed'],405); }
$body=json_body(); $token=(string)($body['token']??'');
if (!hash_equals(TUTTO_SETUP_TOKEN,$token)) json_response(['error'=>'invalid_setup_token'],403);
$pdo=db();
$pdo->exec("CREATE TABLE IF NOT EXISTS tutto_users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,email VARCHAR(190) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS tutto_state (id TINYINT UNSIGNED PRIMARY KEY,plans LONGTEXT NOT NULL,edits LONGTEXT NOT NULL,versions LONGTEXT NOT NULL,updated_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$pdo->exec("CREATE TABLE IF NOT EXISTS tutto_settings (id TINYINT UNSIGNED PRIMARY KEY,quotas LONGTEXT NOT NULL,updated_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$email=strtolower(trim((string)($body['email']??''))); $password=(string)($body['password']??'');
if (!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12) json_response(['error'=>'Use um e-mail válido e uma senha com pelo menos 12 caracteres.'],422);
$pdo->beginTransaction();
try {
 if ((int)$pdo->query('SELECT COUNT(*) FROM tutto_users')->fetchColumn()>0) { $pdo->rollBack(); json_response(['error'=>'setup_already_used'],409); }
 $q=$pdo->prepare('INSERT INTO tutto_users (email,password_hash) VALUES (?,?)'); $q->execute([$email,password_hash($password,PASSWORD_DEFAULT)]);
 $pdo->exec("INSERT IGNORE INTO tutto_state (id,plans,edits,versions) VALUES (1,'{}','{}','{}')");
 $pdo->exec("INSERT IGNORE INTO tutto_settings (id,quotas) VALUES (1,'{}')");
 $id=(int)$pdo->lastInsertId(); $pdo->commit(); session_regenerate_id(true); $_SESSION['tutto_user_id']=$id; $_SESSION['tutto_email']=$email; json_response(['ok'=>true]);
} catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); json_response(['error'=>'setup_failed'],500); }
