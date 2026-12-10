<?php
/**
 * AI Финансы — модуль учёта финансов внутри ЛК.
 * Модель хранения: один актуальный JSON-снапшот на пользователя + история бэкапов.
 * Весь расчёт отчётов идёт на клиенте (app.js), сервер лишь хранит и отдаёт снимок.
 * Схема создаётся лениво (CREATE TABLE IF NOT EXISTS) — отдельной миграции не нужно.
 */
require_once __DIR__ . '/db.php';

// Разрешённые ключи снапшота: ровно те массивы, которыми оперирует app.js.
function fin_doc_keys() {
    return array('transactions', 'categories', 'projects', 'counterparties', 'accounts', 'users', 'automationRules');
}

// Гарантируем наличие таблиц. Идемпотентно.
function finance_ensure_schema() {
    static $done = false;
    if ($done) return;
    $db = db();
    // Актуальный снимок данных пользователя
    $db->exec(
        'CREATE TABLE IF NOT EXISTS fin_documents (
            user_id    INT UNSIGNED NOT NULL,
            doc        LONGTEXT NOT NULL,
            version    INT UNSIGNED NOT NULL DEFAULT 1,
            tx_count   INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id),
            CONSTRAINT fk_fin_doc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    // История бэкапов (храним последние N на пользователя)
    $db->exec(
        "CREATE TABLE IF NOT EXISTS fin_backups (
            id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id    INT UNSIGNED NOT NULL,
            doc        LONGTEXT NOT NULL,
            version    INT UNSIGNED NOT NULL DEFAULT 1,
            tx_count   INT UNSIGNED NOT NULL DEFAULT 0,
            kind       ENUM('auto','manual','import') NOT NULL DEFAULT 'auto',
            note       VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY k_fin_bk_user (user_id, created_at),
            CONSTRAINT fk_fin_bk_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    // Кэш AI-инсайтов дашборда (один на пользователя): чтобы не генерировать при каждой загрузке.
    $db->exec(
        "CREATE TABLE IF NOT EXISTS fin_ai_insights (
            user_id      INT UNSIGNED NOT NULL,
            payload      MEDIUMTEXT NOT NULL,
            data_sig     VARCHAR(64) NOT NULL DEFAULT '',
            generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id),
            CONSTRAINT fk_fin_ai_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $done = true;
}

// Прочитать кэш AI-инсайтов пользователя (или null).
function fin_get_insights($user_id) {
    finance_ensure_schema();
    $st = db()->prepare('SELECT payload, data_sig, generated_at FROM fin_ai_insights WHERE user_id = ?');
    $st->execute(array((int)$user_id));
    $row = $st->fetch();
    if (!$row) return null;
    $tips = json_decode($row['payload'], true);
    return array(
        'tips'         => is_array($tips) ? $tips : array(),
        'data_sig'     => (string)$row['data_sig'],
        'generated_at' => $row['generated_at'],
    );
}

// Сохранить (upsert) кэш AI-инсайтов.
function fin_save_insights($user_id, $tips, $data_sig = '') {
    finance_ensure_schema();
    $payload = json_encode(array_values(is_array($tips) ? $tips : array()), JSON_UNESCAPED_UNICODE);
    if ($payload === false) $payload = '[]';
    if (strlen($payload) > 256 * 1024) return array('ok' => false, 'error' => 'too_large');
    $st = db()->prepare(
        'INSERT INTO fin_ai_insights (user_id, payload, data_sig, generated_at)
         VALUES (?,?,?,NOW())
         ON DUPLICATE KEY UPDATE payload = VALUES(payload), data_sig = VALUES(data_sig), generated_at = NOW()'
    );
    $st->execute(array((int)$user_id, $payload, substr((string)$data_sig, 0, 64)));
    return array('ok' => true);
}

// Приводим снапшот к разрешённым ключам, каждый — массив.
function fin_normalize_doc($in) {
    $out = array();
    if (!is_array($in)) $in = array();
    foreach (fin_doc_keys() as $k) {
        $v = isset($in[$k]) ? $in[$k] : array();
        $out[$k] = is_array($v) ? $v : array();
    }
    return $out;
}

// Текущий снимок пользователя. Если его нет — пустой (version 0).
function fin_get_document($user_id) {
    finance_ensure_schema();
    $st = db()->prepare('SELECT doc, version, tx_count, updated_at FROM fin_documents WHERE user_id = ?');
    $st->execute(array((int)$user_id));
    $row = $st->fetch();
    if (!$row) {
        return array('version' => 0, 'tx_count' => 0, 'updated_at' => null, 'doc' => fin_normalize_doc(array()));
    }
    $doc = json_decode($row['doc'], true);
    return array(
        'version'    => (int)$row['version'],
        'tx_count'   => (int)$row['tx_count'],
        'updated_at' => $row['updated_at'],
        'doc'        => is_array($doc) ? $doc : fin_normalize_doc(array()),
    );
}

// Сохранение снимка с оптимистичной блокировкой по версии.
// Возвращает array('ok'=>true,'version'=>N) либо array('ok'=>false,'error'=>'conflict','version'=>текущая).
function fin_save_document($user_id, $base_version, $doc, $make_backup = true) {
    finance_ensure_schema();
    $user_id = (int)$user_id;
    $base    = (int)$base_version;
    $doc     = fin_normalize_doc($doc);
    $txCnt   = count($doc['transactions']);
    $json    = json_encode($doc, JSON_UNESCAPED_UNICODE);
    if ($json === false) return array('ok' => false, 'error' => 'bad_doc');
    if (strlen($json) > 48 * 1024 * 1024) return array('ok' => false, 'error' => 'too_large');

    $db = db();
    $db->beginTransaction();
    try {
        $st = $db->prepare('SELECT version, doc, tx_count FROM fin_documents WHERE user_id = ? FOR UPDATE');
        $st->execute(array($user_id));
        $cur = $st->fetch();

        if ($cur) {
            // Конфликт версий: клиент работал со старым снимком
            if ($base !== (int)$cur['version']) {
                $db->rollBack();
                return array('ok' => false, 'error' => 'conflict', 'version' => (int)$cur['version']);
            }
            // Перед перезаписью кладём предыдущий снимок в бэкап (авто)
            if ($make_backup) {
                $bk = $db->prepare('INSERT INTO fin_backups (user_id, doc, version, tx_count, kind, note) VALUES (?,?,?,?,?,?)');
                $bk->execute(array($user_id, $cur['doc'], (int)$cur['version'], (int)$cur['tx_count'], 'auto', ''));
            }
            $newVer = (int)$cur['version'] + 1;
            $up = $db->prepare('UPDATE fin_documents SET doc = ?, version = ?, tx_count = ? WHERE user_id = ?');
            $up->execute(array($json, $newVer, $txCnt, $user_id));
        } else {
            $newVer = 1;
            $ins = $db->prepare('INSERT INTO fin_documents (user_id, doc, version, tx_count) VALUES (?,?,?,?)');
            $ins->execute(array($user_id, $json, $newVer, $txCnt));
        }
        $db->commit();
        if ($make_backup) fin_trim_backups($user_id);
        return array('ok' => true, 'version' => $newVer, 'tx_count' => $txCnt);
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        return array('ok' => false, 'error' => 'db_error');
    }
}

// Явный бэкап (ручной или импортный) текущего состояния.
function fin_make_backup($user_id, $kind = 'manual', $note = '') {
    finance_ensure_schema();
    $user_id = (int)$user_id;
    $cur = fin_get_document($user_id);
    $json = json_encode($cur['doc'], JSON_UNESCAPED_UNICODE);
    $bk = db()->prepare('INSERT INTO fin_backups (user_id, doc, version, tx_count, kind, note) VALUES (?,?,?,?,?,?)');
    $bk->execute(array($user_id, $json, (int)$cur['version'], (int)$cur['tx_count'],
        in_array($kind, array('auto', 'manual', 'import'), true) ? $kind : 'manual', substr((string)$note, 0, 255)));
    fin_trim_backups($user_id);
    return array('ok' => true, 'id' => (int)db()->lastInsertId());
}

// Список бэкапов (без тела doc).
function fin_list_backups($user_id) {
    finance_ensure_schema();
    $st = db()->prepare('SELECT id, version, tx_count, kind, note, created_at FROM fin_backups WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
    $st->execute(array((int)$user_id));
    return $st->fetchAll();
}

// Снимок конкретного бэкапа (с телом).
function fin_get_backup($user_id, $backup_id) {
    finance_ensure_schema();
    $st = db()->prepare('SELECT id, doc, version, tx_count, kind, created_at FROM fin_backups WHERE id = ? AND user_id = ?');
    $st->execute(array((int)$backup_id, (int)$user_id));
    $row = $st->fetch();
    if (!$row) return null;
    $doc = json_decode($row['doc'], true);
    return array(
        'id'       => (int)$row['id'],
        'version'  => (int)$row['version'],
        'tx_count' => (int)$row['tx_count'],
        'doc'      => is_array($doc) ? $doc : fin_normalize_doc(array()),
    );
}

// ── Интеграция с Модульбанком (api.modulbank.ru/v1) ───────────────────────

// Токен Модульбанка из файла выше docroot. Пусто, если не настроен.
function fin_modulbank_token() {
    $f = __DIR__ . '/../../fin_modulbank.php';   // lib/ -> www/lib, значит ../../ = htdocs
    if (!is_file($f)) $f = __DIR__ . '/../fin_modulbank.php'; // запас, если положили рядом
    if (!is_file($f)) return '';
    $cfg = include $f;
    return (is_array($cfg) && !empty($cfg['token'])) ? (string)$cfg['token'] : '';
}

// Один POST-запрос к API Модульбанка. Возвращает array|null.
function fin_mb_request($token, $path, $body) {
    $ch = curl_init('https://api.modulbank.ru/v1/' . ltrim($path, '/'));
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body ?: (object)array(), JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_SSL_VERIFYPEER => true,   // требование банка: проверять сертификат
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER     => array('Content-Type: application/json', 'Authorization: Bearer ' . $token),
    ));
    $raw  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false || $code < 200 || $code >= 300) return array('__error' => true, '__code' => $code);
    $j = json_decode($raw, true);
    return is_array($j) ? $j : array('__error' => true, '__code' => $code);
}

// Активные расчётные счета (RUR, не закрытые). Возвращает список для выбора/синка.
function fin_modulbank_accounts($token) {
    $info = fin_mb_request($token, 'account-info', array());
    if (isset($info['__error'])) return array('ok' => false, 'error' => 'api_' . $info['__code']);
    $out = array();
    foreach ((is_array($info) ? $info : array()) as $company) {
        if (!is_array($company) || empty($company['bankAccounts'])) continue;
        foreach ($company['bankAccounts'] as $a) {
            if (!is_array($a)) continue;
            $out[] = array(
                'id'        => isset($a['id']) ? $a['id'] : '',
                'number'    => isset($a['number']) ? $a['number'] : '',
                'name'      => isset($a['accountName']) ? $a['accountName'] : '',
                'company'   => isset($company['companyName']) ? $company['companyName'] : '',
                'balance'   => isset($a['balance']) ? (float)$a['balance'] : 0,
                'currency'  => isset($a['currency']) ? $a['currency'] : 'RUR',
                'category'  => isset($a['category']) ? $a['category'] : '',
                'status'    => isset($a['status']) ? $a['status'] : '',
            );
        }
    }
    return array('ok' => true, 'accounts' => $out);
}

// Преобразование операции Модульбанка в транзакцию приложения.
// Направление: category 'Debet' = приход (income), 'Credit' = расход (expense).
function fin_mb_map_op($op, $accountName, $accountNumber) {
    $cat  = isset($op['category']) ? $op['category'] : '';
    $type = ($cat === 'Debet') ? 'income' : 'expense';
    $date = isset($op['executed']) ? substr((string)$op['executed'], 0, 10)
          : (isset($op['created']) ? substr((string)$op['created'], 0, 10) : '');
    return array(
        'mbId'          => isset($op['id']) ? (string)$op['id'] : '',
        'date'          => $date,
        'accrualDate'   => $date,
        'amount'        => isset($op['amount']) ? (float)$op['amount'] : 0,
        'currency'      => 'RUB',
        'type'          => $type,
        'category'      => '',
        'project'       => '',
        'counterparty'  => isset($op['contragentName']) ? trim((string)$op['contragentName']) : '',
        'inn'           => isset($op['contragentInn']) ? (string)$op['contragentInn'] : '',
        'kpp'           => isset($op['contragentKpp']) ? (string)$op['contragentKpp'] : '',
        'account'       => $accountName,
        'accountNumber' => $accountNumber,
        'description'   => isset($op['paymentPurpose']) ? trim((string)$op['paymentPurpose']) : '',
        'docNum'        => isset($op['docNumber']) ? (string)$op['docNumber'] : '',
        'isPlanned'     => false,
    );
}

// Синхронизация операций из Модульбанка в снимок пользователя.
// $from/$till — 'YYYY-MM-DD' (по умолчанию последние 90 дней). Возвращает сводку.
function fin_modulbank_sync($user_id, $from = '', $till = '') {
    $token = fin_modulbank_token();
    if ($token === '') return array('ok' => false, 'error' => 'no_token');

    if ($till === '') $till = date('Y-m-d');
    if ($from === '') $from = date('Y-m-d', strtotime('-90 days'));

    $accRes = fin_modulbank_accounts($token);
    if (empty($accRes['ok'])) return $accRes;

    // Исключаем из синхронизации только копилку (***8828): её движения — это переводы со/на основной счёт,
    // они уже попадают как transfer со стороны основного счёта, отдельно тянуть не нужно.
    // Карточные счета (***5241, ***0766) синхронизируем: пополнение карты со своего счёта — это transfer,
    // а траты с карты на внешние сервисы — это реальный расход, его нужно фиксировать.
    $excludeLast4 = array('8828' => 1);
    // Все свои счета банка по последним 4 цифрам — чтобы распознавать переводы между своими счетами.
    $ownByLast4 = array();
    foreach ($accRes['accounts'] as $a) {
        $l4 = substr((string)$a['number'], -4);
        if ($l4 !== '') $ownByLast4[$l4] = $a;
    }

    // Карточные счета: их траты на внешние сервисы относим на основной счёт того же юрлица,
    // а пополнение карты (перевод со своего счёта) не заводим вовсе — чтобы не плодить лишние данные.
    $cardLast4 = array('5241' => 1, '0766' => 1);
    // Основной (не карта, не копилка) расчётный счёт для каждой компании.
    $companyMain = array(); // company => array('number'=>, 'id'=>)
    foreach ($accRes['accounts'] as $a) {
        $l4 = substr((string)$a['number'], -4);
        if ($a['currency'] !== 'RUR' || $a['status'] === 'Closed' || $a['category'] !== 'CheckingAccount') continue;
        if (!empty($excludeLast4[$l4]) || !empty($cardLast4[$l4])) continue;
        $co = isset($a['company']) ? (string)$a['company'] : '';
        if (!isset($companyMain[$co])) $companyMain[$co] = array('number' => $a['number'], 'company' => $co);
    }

    // Берём активные расчётные счета в рублях, кроме копилки (карты оставляем — ради трат с них)
    $accounts = array_filter($accRes['accounts'], function ($a) use ($excludeLast4) {
        $l4 = substr((string)$a['number'], -4);
        return $a['currency'] === 'RUR' && $a['status'] !== 'Closed' && $a['category'] === 'CheckingAccount'
            && $a['id'] !== '' && empty($excludeLast4[$l4]);
    });

    $snap = fin_get_document($user_id);
    $doc  = $snap['doc'];
    $tx   = isset($doc['transactions']) && is_array($doc['transactions']) ? $doc['transactions'] : array();
    $cps  = isset($doc['counterparties']) && is_array($doc['counterparties']) ? $doc['counterparties'] : array();
    $accs = isset($doc['accounts']) && is_array($doc['accounts']) ? $doc['accounts'] : array();

    // Последние 4 цифры счёта: из accountNumber, иначе из имени счёта («... ***0186» или «...0186»).
    // Импортированные ранее операции часто не имеют поля accountNumber — берём из названия счёта.
    $last4of = function ($t) {
        $an = isset($t['accountNumber']) ? (string)$t['accountNumber'] : '';
        if ($an !== '') return substr($an, -4);
        $nm = isset($t['account']) ? (string)$t['account'] : '';
        if (preg_match('~\*\*\*(\d{4})~', $nm, $m)) return $m[1];
        if (preg_match('~(\d{4})\D*$~', $nm, $m)) return $m[1];
        return '';
    };

    // Индексы для дедупликации. Банковские операции дедупим по mbId; ключ docNum|сумма|счёт —
    // запасной только для импортированных операций без mbId и лишь при НАСТОЯЩЕМ номере документа.
    // У карточных платежей docNumber = «0», поэтому такой ключ для них не используем (иначе трата
    // той же суммы, что и пополнение карты, ошибочно считается дублем).
    $realDoc = function ($dn) { $dn = (string)$dn; return $dn !== '' && $dn !== '0'; };
    $seenMbId = array();
    $seenKey  = array(); // docNum|amount|last4
    foreach ($tx as $t) {
        if (!empty($t['mbId'])) $seenMbId[(string)$t['mbId']] = true;
        $dn = isset($t['docNum']) ? (string)$t['docNum'] : '';
        $am = isset($t['amount']) ? round((float)$t['amount'], 2) : 0;
        if ($realDoc($dn)) $seenKey[$dn . '|' . $am . '|' . $last4of($t)] = true;
    }
    $cpNames = array();
    foreach ($cps as $c) { $cpNames[is_array($c) ? (isset($c['name']) ? $c['name'] : '') : $c] = true; }

    // Последние 4 цифры из названия счёта (для дедупа переводов между своими счетами).
    $nameLast4 = function ($nm) {
        $nm = (string)$nm;
        if (preg_match('~\*\*\*(\d{4})~', $nm, $m)) return $m[1];
        if (preg_match('~(\d{4})\D*$~', $nm, $m)) return $m[1];
        return '';
    };
    // Ключ перевода, не зависящий от того, с какой стороны его прислал банк: пара счетов + сумма + дата.
    $transferKey = function ($fromName, $toName, $amount, $date) use ($nameLast4) {
        $a = $nameLast4($fromName); $b = $nameLast4($toName);
        if (strcmp($a, $b) > 0) { $t = $a; $a = $b; $b = $t; }
        return $a . '~' . $b . '|' . round((float)$amount, 2) . '|' . substr((string)$date, 0, 10);
    };
    $seenTransfer = array();
    foreach ($tx as $t) {
        if ((isset($t['type']) ? $t['type'] : '') === 'transfer') {
            $k = $transferKey(isset($t['fromAccount']) ? $t['fromAccount'] : '',
                              isset($t['toAccount']) ? $t['toAccount'] : '',
                              isset($t['amount']) ? $t['amount'] : 0,
                              isset($t['date']) ? $t['date'] : '');
            $seenTransfer[$k] = true;
        }
    }

    $statusesOk = array('Executed' => 1, 'Received' => 1);
    $added = 0; $dup = 0; $newCps = 0; $removedFunding = 0; $perAccount = array();

    foreach ($accounts as $acc) {
        $accNumber = $acc['number'];
        $last4     = substr($accNumber, -4);
        $isCard    = !empty($cardLast4[$last4]);

        // Для операций карты подставляем основной счёт того же юрлица (сам карточный счёт не заводим).
        $mapNumber = $accNumber;
        if ($isCard) {
            $co = isset($acc['company']) ? (string)$acc['company'] : '';
            if (isset($companyMain[$co])) $mapNumber = $companyMain[$co]['number'];
        }
        $mapLast4 = substr($mapNumber, -4);

        // Имя счёта приложения, на который отнесём операции (для карты — основной счёт)
        $appName = '';
        foreach ($accs as $a) {
            $an = isset($a['accountNumber']) ? (string)$a['accountNumber'] : '';
            $nm = isset($a['name']) ? (string)$a['name'] : '';
            if (($an !== '' && $an === $mapNumber) || ($mapLast4 !== '' && substr($an, -4) === $mapLast4)
                || ($mapLast4 !== '' && strpos($nm, '***' . $mapLast4) !== false)) { $appName = $nm; break; }
        }
        if ($appName === '') {
            $appName = 'Модульбанк ***' . $mapLast4;
            // Карточный счёт как отдельный счёт не создаём — только настоящий основной
            if (!$isCard) {
                $accs[] = array('name' => $appName, 'currency' => 'RUB', 'initialBalance' => 0,
                    'legalEntity' => $acc['company'], 'bank' => 'Модульбанк', 'accountNumber' => $accNumber);
            }
        }

        // Постранично тянем историю операций
        $accAdded = 0; $skip = 0; $page = 50; $guard = 0;
        do {
            $ops = fin_mb_request($token, 'operation-history/' . $acc['id'], array(
                'from' => $from, 'till' => $till, 'records' => (string)$page, 'skip' => (string)$skip));
            if (isset($ops['__error']) || !is_array($ops)) break;
            $n = count($ops);
            foreach ($ops as $op) {
                if (!is_array($op)) continue;
                $st = isset($op['status']) ? $op['status'] : '';
                if (!isset($statusesOk[$st])) continue; // только проведённые
                $m = fin_mb_map_op($op, $appName, $mapNumber);
                if ($m['amount'] <= 0 || $m['date'] === '') continue;

                $cpAcc   = isset($op['contragentBankAccountNumber']) ? (string)$op['contragentBankAccountNumber'] : '';
                $cpL4    = substr($cpAcc, -4);
                $cpIsOwn = ($cpAcc !== '' && $cpL4 !== '' && isset($ownByLast4[$cpL4]));

                // Пополнение карты/возврат с карты (движение между своим счётом и картой) не заводим:
                // трата с карты и так придёт как расход, отнесённый на основной счёт.
                if ($cpIsOwn && ($isCard || !empty($cardLast4[$cpL4]))) { $dup++; continue; }

                // Перевод между своими счетами (копилка ***8828 и прочие) — не доход и не расход, а transfer.
                if ($cpIsOwn) {
                    $otherName = ($cpL4 === '8828') ? 'Копилка ***8828' : ('Счёт ***' . $cpL4);
                    foreach ($accs as $ac) {
                        $an = isset($ac['accountNumber']) ? (string)$ac['accountNumber'] : '';
                        $nm = isset($ac['name']) ? (string)$ac['name'] : '';
                        if (($an !== '' && substr($an, -4) === $cpL4) || ($nm !== '' && strpos($nm, '***' . $cpL4) !== false)) {
                            $otherName = $nm; break;
                        }
                    }
                    $m['type'] = 'transfer';
                    if ((isset($op['category']) ? $op['category'] : '') === 'Credit') {
                        // Списание с текущего счёта на другой свой счёт
                        $m['fromAccount'] = $appName; $m['toAccount'] = $otherName;
                    } else {
                        // Поступление на текущий счёт с другого своего счёта
                        $m['fromAccount'] = $otherName; $m['toAccount'] = $appName;
                    }
                    $m['counterparty'] = ''; $m['inn'] = ''; $m['kpp'] = '';
                    // Дедуп перевода по паре счетов (чтобы обе «ноги» не задвоились)
                    $tk = $transferKey($m['fromAccount'], $m['toAccount'], $m['amount'], $m['date']);
                    if (isset($seenTransfer[$tk])) { $dup++; continue; }
                }

                // Карточная трата приходит с контрагентом-эквайером (банк), реального мерчанта в полях нет —
                // чтобы не засорять справочник банком, контрагента у таких трат очищаем (назначение остаётся).
                if ($isCard && $m['type'] !== 'transfer') { $m['counterparty'] = ''; $m['inn'] = ''; $m['kpp'] = ''; }

                $hasDoc = $realDoc($m['docNum']);
                $key = $hasDoc ? ($m['docNum'] . '|' . round($m['amount'], 2) . '|' . substr($mapNumber, -4)) : '';
                if (($m['mbId'] !== '' && isset($seenMbId[$m['mbId']])) || ($hasDoc && isset($seenKey[$key]))) {
                    $dup++; continue;
                }
                if ($m['type'] === 'transfer') { $seenTransfer[$transferKey($m['fromAccount'], $m['toAccount'], $m['amount'], $m['date'])] = true; }

                // Карта: реальная трата пришла как расход на основной счёт. Если в данных уже есть
                // пополнение карты (перевод той же суммой с того же счёта в близкую дату) — убираем его,
                // чтобы не задвоить движение по основному счёту (на карту уходит ровно сумма платежа).
                if ($isCard && $m['type'] !== 'transfer') {
                    $amt = round($m['amount'], 2); $dt = strtotime($m['date']);
                    foreach ($tx as $j => $tj) {
                        if (!is_array($tj) || (isset($tj['type']) ? $tj['type'] : '') !== 'transfer') continue;
                        if (round((float)(isset($tj['amount']) ? $tj['amount'] : 0), 2) !== $amt) continue;
                        if ((isset($tj['fromAccount']) ? $tj['fromAccount'] : '') !== $appName) continue;
                        $dj = isset($tj['date']) ? strtotime($tj['date']) : false;
                        if ($dt && $dj && abs($dt - $dj) > 5 * 86400) continue;
                        unset($tx[$j]); $tx = array_values($tx); $removedFunding++; break;
                    }
                }

                // Уникальный числовой id для приложения
                $m['id'] = (int)(microtime(true) * 1000) * 1000 + ($added % 1000);
                $tx[] = $m;
                $added++; $accAdded++;
                if ($m['mbId'] !== '') $seenMbId[$m['mbId']] = true;
                if ($hasDoc) $seenKey[$key] = true;
                // Новый контрагент в справочник
                if ($m['counterparty'] !== '' && empty($cpNames[$m['counterparty']])) {
                    $cps[] = array('name' => $m['counterparty'], 'inn' => $m['inn'], 'kpp' => $m['kpp']);
                    $cpNames[$m['counterparty']] = true; $newCps++;
                }
            }
            $skip += $page; $guard++;
        } while ($n >= $page && $guard < 40);
        $perAccount[] = array('account' => $appName, 'number' => $accNumber, 'added' => $accAdded);
    }

    $doc['transactions']   = $tx;
    $doc['counterparties'] = $cps;
    $doc['accounts']       = $accs;

    $res = fin_save_document($user_id, $snap['version'], $doc);
    if (empty($res['ok'])) return array('ok' => false, 'error' => isset($res['error']) ? $res['error'] : 'save_failed');

    return array('ok' => true, 'added' => $added, 'duplicates' => $dup, 'new_counterparties' => $newCps,
        'removed_funding' => $removedFunding, 'from' => $from, 'till' => $till,
        'accounts' => $perAccount, 'version' => $res['version'], 'tx_count' => $res['tx_count']);
}

// Пересчёт уже сохранённых операций по текущим правилам (разовая чистка после смены логики):
//  - явные переводы между своими счетами (описание «Перевод между счетами»):
//      • если задействована карта (***5241/***0766) — операция удаляется (пополнение карты под платёж, лишний шум);
//      • иначе (копилка ***8828 и прочее своё) — становится 'transfer', вне доходов/расходов;
//  - реальные траты/приходы с карт относятся на основной счёт того же юрлица (расход фиксируется, карта не плодит данные);
//  - карты и копилка убираются из справочника счетов.
// Создаёт автоматический бэкап через fin_save_document. Возвращает сводку.
function fin_apply_account_rules($user_id) {
    $cardLast4 = array('5241' => 1, '0766' => 1);
    $hideLast4 = array('5241' => 1, '0766' => 1, '8828' => 1);

    $snap = fin_get_document($user_id);
    $doc  = $snap['doc'];
    $tx   = isset($doc['transactions']) && is_array($doc['transactions']) ? $doc['transactions'] : array();
    $accs = isset($doc['accounts']) && is_array($doc['accounts']) ? $doc['accounts'] : array();

    $nameLast4 = function ($name) {
        $nm = (string)$name;
        if ($nm === '') return '';
        if (preg_match('~\*\*\*(\d{4})~', $nm, $m)) return $m[1];
        if (preg_match('~(\d{4})\D*$~', $nm, $m)) return $m[1];
        return '';
    };
    $tx_last4 = function ($t) use ($nameLast4) {
        $an = isset($t['accountNumber']) ? (string)$t['accountNumber'] : '';
        if ($an !== '') return substr($an, -4);
        return $nameLast4(isset($t['account']) ? $t['account'] : '');
    };
    $lc = function ($s) {
        return function_exists('mb_strtolower') ? mb_strtolower((string)$s, 'UTF-8') : strtolower((string)$s);
    };

    // Привязка карты к основному счёту того же юрлица (карта ***5241 → ООО ***0186, ***0766 → ИП ***3643).
    $cardToMainL4 = array('5241' => '0186', '0766' => '3643');
    // Имя и номер счёта приложения по последним 4 цифрам (для подстановки основного счёта).
    $accByL4 = array(); // last4 => array('name'=>, 'number'=>)
    foreach ($accs as $a) {
        $an = isset($a['accountNumber']) ? (string)$a['accountNumber'] : '';
        $nm = isset($a['name']) ? (string)$a['name'] : '';
        $l4 = ($an !== '') ? substr($an, -4) : $nameLast4($nm);
        if ($l4 !== '' && !isset($accByL4[$l4])) $accByL4[$l4] = array('name' => $nm, 'number' => $an);
    }

    $toTransfer = 0; $reattr = 0; $dropped = 0;
    $reattrList = array(); // пары для удаления парных пополнений: amount, date, main
    $txNew = array();
    foreach ($tx as $t) {
        if (!is_array($t)) { $txNew[] = $t; continue; }
        $type = isset($t['type']) ? $t['type'] : '';
        if ($type !== 'income' && $type !== 'expense') { $txNew[] = $t; continue; }

        $l4 = $tx_last4($t);
        $isCard = ($l4 !== '' && !empty($cardLast4[$l4]));
        $isTransferDesc = (strpos($lc(isset($t['description']) ? $t['description'] : ''), 'перевод между сч') !== false);

        if ($isTransferDesc) {
            // Пополнение карты под платёж — выбрасываем; прочие внутренние переводы делаем transfer
            if ($isCard) { $dropped++; continue; }
            $acctName = isset($t['account']) ? (string)$t['account'] : '';
            $other = (isset($t['counterparty']) && trim((string)$t['counterparty']) !== '')
                   ? (string)$t['counterparty'] : 'Другой счёт';
            if ($type === 'expense') { $t['fromAccount'] = $acctName; $t['toAccount'] = $other; }
            else                     { $t['fromAccount'] = $other;   $t['toAccount'] = $acctName; }
            $t['type'] = 'transfer';
            $t['counterparty'] = ''; $t['inn'] = ''; $t['kpp'] = '';
            $toTransfer++;
            $txNew[] = $t;
            continue;
        }

        // Реальная трата/приход с карты → относим на основной счёт того же юрлица
        if ($isCard) {
            $mainL4 = isset($cardToMainL4[$l4]) ? $cardToMainL4[$l4] : '';
            if ($mainL4 !== '' && isset($accByL4[$mainL4])) {
                $mainName = $accByL4[$mainL4]['name'] !== '' ? $accByL4[$mainL4]['name'] : ('Счёт ***' . $mainL4);
                $t['account'] = $mainName;
                if ($accByL4[$mainL4]['number'] !== '') $t['accountNumber'] = $accByL4[$mainL4]['number'];
                else unset($t['accountNumber']);
                $t['counterparty'] = ''; $t['inn'] = ''; $t['kpp'] = ''; // эквайер в контрагенты не пишем
                $reattr++;
                if ($type === 'expense') {
                    $reattrList[] = array('amount' => round((float)(isset($t['amount']) ? $t['amount'] : 0), 2),
                        'date' => isset($t['date']) ? (string)$t['date'] : '', 'main' => $mainName);
                }
            }
        }
        $txNew[] = $t;
    }
    $tx = $txNew;

    // Убираем парные пополнения карт: на карту переводится ровно сумма платежа, поэтому для каждой
    // перенесённой карточной траты удаляем один перевод той же суммой с того же счёта в близкую дату
    // (иначе движение по основному счёту задвоится).
    $removedFunding = 0;
    foreach ($reattrList as $rf) {
        $dt = strtotime($rf['date']);
        foreach ($tx as $j => $tj) {
            if (!is_array($tj) || (isset($tj['type']) ? $tj['type'] : '') !== 'transfer') continue;
            if (round((float)(isset($tj['amount']) ? $tj['amount'] : 0), 2) !== $rf['amount']) continue;
            if ((isset($tj['fromAccount']) ? $tj['fromAccount'] : '') !== $rf['main']) continue;
            $dj = isset($tj['date']) ? strtotime($tj['date']) : false;
            if ($dt && $dj && abs($dt - $dj) > 5 * 86400) continue;
            unset($tx[$j]); $removedFunding++; break;
        }
    }
    $tx = array_values($tx);

    // Убираем карты и копилку из справочника
    $removed = array();
    $accsKept = array();
    foreach ($accs as $a) {
        $an = isset($a['accountNumber']) ? (string)$a['accountNumber'] : '';
        $nm = isset($a['name']) ? (string)$a['name'] : '';
        $l4 = ($an !== '') ? substr($an, -4) : $nameLast4($nm);
        if ($l4 !== '' && !empty($hideLast4[$l4])) { $removed[] = ($nm !== '' ? $nm : $an); continue; }
        $accsKept[] = $a;
    }

    $doc['transactions'] = $tx;
    $doc['accounts']     = $accsKept;

    $res = fin_save_document($user_id, $snap['version'], $doc);
    if (empty($res['ok'])) return array('ok' => false, 'error' => isset($res['error']) ? $res['error'] : 'save_failed');
    return array('ok' => true, 'to_transfer' => $toTransfer, 'reattributed' => $reattr, 'dropped' => $dropped,
        'removed_funding' => $removedFunding, 'removed_accounts' => $removed, 'version' => $res['version'],
        'tx_count' => isset($res['tx_count']) ? $res['tx_count'] : null);
}

// Оставляем последние N бэкапов пользователя.
function fin_trim_backups($user_id) {
    $keep = 30;
    $st = db()->prepare('SELECT id FROM fin_backups WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $st->execute(array((int)$user_id));
    $all = $st->fetchAll(PDO::FETCH_COLUMN);
    if (count($all) > $keep) {
        $old = array_slice($all, $keep);
        $in  = implode(',', array_map('intval', $old));
        if ($in !== '') db()->exec('DELETE FROM fin_backups WHERE id IN (' . $in . ')');
    }
}
