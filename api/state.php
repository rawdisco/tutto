<?php
declare(strict_types=1);
require __DIR__ . '/common.php'; require_user();
$pdo=db();
$pdo->exec("CREATE TABLE IF NOT EXISTS tutto_settings (id TINYINT UNSIGNED PRIMARY KEY,quotas LONGTEXT NOT NULL,updated_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
function state_map(?string $json): object {
 $value=json_decode($json ?? '');
 if (is_object($value)) return $value;
 if (is_array($value)) return (object)$value;
 return (object)[];
}
if ($_SERVER['REQUEST_METHOD']==='GET') {
 $row=$pdo->query('SELECT plans,edits,versions,updated_at FROM tutto_state WHERE id=1')->fetch();
 $settings=$pdo->query('SELECT quotas FROM tutto_settings WHERE id=1')->fetch();
 if (!$row) json_response(['initialized'=>false,'plans'=>(object)[],'edits'=>(object)[],'versions'=>(object)[],'quotas'=>state_map($settings['quotas']??null),'updated_at'=>null]);
 json_response(['initialized'=>true,'plans'=>state_map($row['plans']),'edits'=>state_map($row['edits']),'versions'=>state_map($row['versions']),'quotas'=>state_map($settings['quotas']??null),'updated_at'=>$row['updated_at']]);
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $body=json_decode(file_get_contents('php://input') ?: '');
 if (!is_object($body)) json_response(['error'=>'invalid_state'],422);
 $plans=state_map(isset($body->plans)?json_encode($body->plans):null); $edits=state_map(isset($body->edits)?json_encode($body->edits):null); $versions=state_map(isset($body->versions)?json_encode($body->versions):null);
 $quotas=isset($body->quotas)?state_map(json_encode($body->quotas)):null;
 if (!isset($body->plans)||!isset($body->edits)||!isset($body->versions)) json_response(['error'=>'invalid_state'],422);
 foreach ([$plans,$edits,$versions] as $value) if (strlen(json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?:'')>1800000) json_response(['error'=>'state_too_large'],413);
 $stmt=$pdo->prepare('INSERT INTO tutto_state (id,plans,edits,versions,updated_at) VALUES (1,?,?,?,CURRENT_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE plans=VALUES(plans),edits=VALUES(edits),versions=VALUES(versions),updated_at=CURRENT_TIMESTAMP(6)');
 $stmt->execute([json_encode($plans,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),json_encode($edits,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),json_encode($versions,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]);
 if ($quotas!==null) { if (strlen(json_encode($quotas,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?:'')>180000) json_response(['error'=>'state_too_large'],413); $q=$pdo->prepare('INSERT INTO tutto_settings (id,quotas) VALUES (1,?) ON DUPLICATE KEY UPDATE quotas=VALUES(quotas)'); $q->execute([json_encode($quotas,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)]); }
 $row=$pdo->query('SELECT updated_at FROM tutto_state WHERE id=1')->fetch(); json_response(['ok'=>true,'updated_at'=>$row['updated_at']]);
}
header('Allow: GET, POST'); json_response(['error'=>'method_not_allowed'],405);
