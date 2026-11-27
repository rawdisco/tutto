<?php
declare(strict_types=1);
require __DIR__ . '/config.local.php';
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
header('Referrer-Policy: same-origin');
session_set_cookie_params(['lifetime'=>0,'path'=>'/tutto/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
function db(): PDO {
 static $pdo=null;
 if ($pdo instanceof PDO) return $pdo;
 $pdo=new PDO('mysql:host=localhost;dbname='.TUTTO_DB_NAME.';charset=utf8mb4',TUTTO_DB_USER,TUTTO_DB_PASSWORD,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
 return $pdo;
}
function json_response(array $data,int $status=200): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
function json_body(): array { $raw=file_get_contents('php://input'); $value=json_decode($raw ?: '',true); return is_array($value)?$value:[]; }
function require_user(): int { if (empty($_SESSION['tutto_user_id'])) json_response(['error'=>'authentication_required'],401); return (int)$_SESSION['tutto_user_id']; }
