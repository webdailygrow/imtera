<?php
/**
 * Разовый импорт базы знаний из seed-файла в kb_entries.
 * Идемпотентный: апсерт по (project, type, title), повторный запуск не плодит дубли.
 *
 * Запуск по HTTP:  /cron/kb_import.php?token=<ADMIN_TOKEN>[&file=kb_seed_imtera.json]
 * Запуск из CLI:   php kb_import.php <ADMIN_TOKEN> [seed.json]
 *
 * Seed-файл по умолчанию лежит рядом: cron/kb_seed_imtera.json
 * Формат: {"_meta":{"project":"ИМТЕРА"}, "entries":[{type,title,price,body,project?}, ...]}
 */
require_once __DIR__ . '/../lib/kb.php';

$cfg    = app_config();
$secret = kb_admin_secret($cfg);

$isCli = (php_sapi_name() === 'cli');
if ($isCli) {
    $token = isset($argv[1]) ? $argv[1] : '';
    $file  = isset($argv[2]) ? $argv[2] : 'kb_seed_imtera.json';
} else {
    header('Content-Type: text/plain; charset=utf-8');
    $token = isset($_GET['token']) ? $_GET['token'] : '';
    $file  = isset($_GET['file']) ? $_GET['file'] : 'kb_seed_imtera.json';
}

if ($secret === '' || !hash_equals((string)$secret, (string)$token)) {
    http_response_code(403);
    echo "forbidden\n";
    exit;
}

// Защита от обхода каталога: берём только имя файла из каталога скрипта.
$file = basename($file);
$path = __DIR__ . '/' . $file;
if (!is_file($path)) {
    http_response_code(404);
    echo "seed not found: $file\n";
    exit;
}

$raw  = file_get_contents($path);
$data = json_decode($raw, true);
if (!is_array($data) || empty($data['entries'])) {
    http_response_code(400);
    echo "bad seed format\n";
    exit;
}

$defaultProject = isset($data['_meta']['project']) ? $data['_meta']['project'] : 'ИМТЕРА';

kb_ensure_schema();
$pdo = db();

$ins = 0; $upd = 0; $skip = 0;
foreach ($data['entries'] as $e) {
    $title = isset($e['title']) ? trim((string)$e['title']) : '';
    if ($title === '') { $skip++; continue; }
    $project = kb_project(isset($e['project']) && $e['project'] !== '' ? (string)$e['project'] : $defaultProject);
    $type    = isset($e['type']) ? (string)$e['type'] : 'note';
    $price   = isset($e['price']) && $e['price'] !== '' ? (string)$e['price'] : null;
    $body    = isset($e['body']) ? (string)$e['body'] : '';

    // Ищем существующую запись по project+type+title.
    $st = $pdo->prepare("SELECT id FROM kb_entries WHERE project=? AND type=? AND title=? LIMIT 1");
    $st->execute(array($project, $type, $title));
    $id = $st->fetchColumn();

    $res = kb_save(array(
        'id'      => $id ? (int)$id : 0,
        'project' => $project,
        'type'    => $type,
        'title'   => $title,
        'price'   => $price,
        'body'    => $body,
        'status'  => 'active',
    ));
    if (!empty($res['ok'])) { $id ? $upd++ : $ins++; } else { $skip++; }
}

echo "KB import done. project={$defaultProject} inserted={$ins} updated={$upd} skipped={$skip}\n";
