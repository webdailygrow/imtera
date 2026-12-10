<?php
/**
 * Цепочка писем после SEO-аудита (для тех, кто не оставил заявку в окнах на странице аудита).
 * Первое письмо уходит сразу после аудита, следующие через каждые 7 дней в то же время. Всего 5 писем.
 * Пишем с ящика проекта Imtera (Ирина Старун). Каждое письмо попадает в переписку раздела «ИИ-агент»
 * (crm_agent_state.json), поэтому ответы и отказы подхватываются там же.
 *
 * Цепочка останавливается, если: человек оставил заявку на странице аудита, ответил на письмо,
 * помечен «не писать», адрес отписан или не существует, письмо не доставлено.
 */
require_once __DIR__ . '/db.php';

define('CHAIN_STEPS', 5);          // сколько писем в цепочке
define('CHAIN_GAP_DAYS', 7);       // шаг между письмами
define('CHAIN_DAY_LIMIT', 40);     // не больше стольких писем цепочки в сутки
define('CHAIN_ID_BASE', 900000000); // id адресата в разделе «ИИ-агент» = база + id лида Б24

// Настройки рассылки (пауза, лимит, свои тексты писем). Хранятся выше docroot, правятся из кабинета.
function chain_settings() {
    static $c = null; if ($c !== null) return $c;
    $f = __DIR__ . '/../../crm_chain_settings.json';
    $c = array('gap_days' => CHAIN_GAP_DAYS, 'day_limit' => CHAIN_DAY_LIMIT, 'steps' => array());
    if (is_file($f)) { $d = json_decode((string) file_get_contents($f), true); if (is_array($d)) $c = array_merge($c, $d); }
    if ((int)$c['gap_days'] < 1) $c['gap_days'] = CHAIN_GAP_DAYS;
    if ((int)$c['day_limit'] < 1) $c['day_limit'] = CHAIN_DAY_LIMIT;
    return $c;
}
function chain_settings_save($d) {
    $f = __DIR__ . '/../../crm_chain_settings.json';
    return file_put_contents($f, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) !== false;
}
// Тексты писем по умолчанию (текущий скрипт) с переменными — для показа и правки в кабинете.
function chain_default_templates() {
    $s = '{sign}';
    return array(
        1 => array('subject' => 'Аудит сайта {domain}: {score} из 100',
            'body' => "Здравствуйте.\n\nНедавно ваш сайт {domain} проверили в нашем бесплатном SEO-аудите. Результат: {score} из 100.\nНашлось {err} критичных ошибок и {warn} предупреждений.\n\nЧто это значит для бизнеса: из-за ошибок сайт показывается ниже в поиске, получает меньше переходов и доверия.\n\nПолный отчёт с рекомендациями по каждой проблеме: {link}\n\nЕсли по отчёту будут вопросы, ответьте на это письмо, разберу." . $s),
        2 => array('subject' => '{domain}: с чего начать исправления',
            'body' => "Здравствуйте.\n\nНедавно сайт {domain} проверяли в нашем аудите. Если руки до отчёта не дошли, вот с чего стоит начать: в отчёте видно главные проблемы, часть из них закрывается за час.\n\nОтчёт: {link}\n\nЕсли хотите, сделаем правки за вас. Ответьте на это письмо, скажу, сколько это займёт." . $s),
        3 => array('subject' => 'Видят ли {domain} нейросети',
            'body' => "Здравствуйте.\n\nОтдельно про нейросети. Всё больше людей ищут подрядчика не в поиске, а спрашивают у Алисы, ChatGPT или DeepSeek. Нейросеть отвечает готовым текстом и ссылается только на сайты, которые ей удобно разобрать.\n\nПо аудиту видно, насколько {domain} готов к такому поиску. Подробности и как это поправить: {link}\n\nЕсли интересно, покажу на вашем сайте, что именно нейросети сейчас отвечают про вашу нишу." . $s),
        4 => array('subject' => '{domain}: исправим найденное за вас',
            'body' => "Здравствуйте.\n\nПо сайту {domain} в отчёте {err} критичных ошибок и {warn} предупреждений. Часть из них закрывается за час, часть зависит от движка сайта.\n\nМожем исправить всё за вас: посмотрим сайт целиком, назовём объём, сроки и стоимость до начала работ, а после исправлений запустим проверку ещё раз и покажем результат.\n\nЕсли актуально, ответьте на письмо одним словом «да», вернусь с оценкой.\nОтчёт: {link}" . $s),
        5 => array('subject' => 'Закрываю вопрос по аудиту {domain}',
            'body' => "Здравствуйте.\n\nЭто последнее письмо по аудиту сайта {domain}, дальше писать не буду.\n\nОтчёт остаётся доступен по ссылке: {link}\nПроверку можно запускать повторно, например после правок на сайте: оценка покажет, что изменилось.\n\nЕсли когда-нибудь понадобится помощь с продвижением в поиске и нейросетях, просто ответьте на это письмо.\n\nИрина Старун\nirinastarun@imtera.ru"),
    );
}

// Переменные для своих шаблонов писем.
function chain_vars($domain, $a) {
    return array(
        '{domain}' => $domain,
        '{score}'  => (string) $a['score'],
        '{err}'    => (string) count($a['err']),
        '{warn}'   => (string) count($a['warn']),
        '{link}'   => 'https://imtera.ru/seo-audit/?u=' . rawurlencode($domain),
        '{sign}'   => "\n\nИрина Старун\nirinastarun@imtera.ru\n\nЕсли писать не нужно, ответьте «стоп», и я больше не побеспокою.",
    );
}

function chain_schema() {
    db()->exec(
        "CREATE TABLE IF NOT EXISTS audit_chain (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            domain VARCHAR(190) NOT NULL,
            email VARCHAR(190) NOT NULL,
            b24_id INT UNSIGNED NULL,
            step TINYINT UNSIGNED NOT NULL DEFAULT 0,
            status VARCHAR(16) NOT NULL DEFAULT 'active',
            stop_reason VARCHAR(60) NULL,
            start_at DATETIME NOT NULL,
            next_at DATETIME NOT NULL,
            last_sent_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY u_domain (domain),
            KEY k_due (status, next_at),
            KEY k_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

// Поставить домен в цепочку. Один домен и одна почта — одна цепочка.
function chain_enqueue($domain, $email, $b24Id) {
    $domain = preg_replace('/^www\./i', '', mb_strtolower(trim((string) $domain)));
    $email = mb_strtolower(trim((string) $email));
    if ($domain === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    chain_schema();
    $st = db()->prepare("SELECT id FROM audit_chain WHERE domain = ? OR email = ? LIMIT 1");
    $st->execute(array($domain, $email));
    if ($st->fetchColumn()) return false;
    $st = db()->prepare("INSERT INTO audit_chain (domain, email, b24_id, step, status, start_at, next_at) VALUES (?,?,?,0,'active',NOW(),NOW())");
    $st->execute(array($domain, $email, $b24Id ? (int) $b24Id : null));
    return true;
}

// Настройки ящика Imtera (лежат выше корня сайта).
function chain_mail_cfg() {
    $file = __DIR__ . '/../../crm_agent_mail_imtera.php';
    if (!is_file($file)) return null;
    $m = include $file;
    if (!is_array($m)) return null;
    $cfg = $m + array('host' => 'mail.hostland.ru', 'port' => 465, 'secure' => 'ssl', 'user' => '', 'pass' => '', 'from' => '', 'from_name' => '');
    if ($cfg['user'] === '' || $cfg['pass'] === '' || $cfg['from'] === '') return null;
    return $cfg;
}

// Отправка текстового письма. Возвращает array(true, id письма) или array(false, текст ошибки без пароля).
function chain_smtp($cfg, $to, $subject, $body) {
    if (!extension_loaded('openssl')) return array(false, 'нет openssl');
    $ctx = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true)));
    $fp = @stream_socket_client(($cfg['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . (int) $cfg['port'], $en, $es, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return array(false, 'нет соединения с почтовым сервером');
    stream_set_timeout($fp, 25);
    $read = function () use ($fp) {
        $d = '';
        while (($l = fgets($fp, 2048)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $d;
    };
    $step = function ($cmd, $codes) use ($fp, $read) {
        if ($cmd !== null) fwrite($fp, $cmd . "\r\n");
        $r = $read();
        return in_array(substr($r, 0, 3), $codes, true) ? true : ('ответ сервера: ' . trim(mb_substr($r, 0, 160, 'UTF-8')));
    };
    $fail = function ($r) use ($fp) { fclose($fp); return array(false, $r); };
    $r = $step(null, array('220')); if ($r !== true) return $fail($r);
    $r = $step('EHLO app.imtera.ru', array('250')); if ($r !== true) return $fail($r);
    if ($cfg['secure'] === 'tls') {
        $r = $step('STARTTLS', array('220')); if ($r !== true) return $fail($r);
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) return $fail('не удалось включить шифрование');
        $r = $step('EHLO app.imtera.ru', array('250')); if ($r !== true) return $fail($r);
    }
    $r = $step('AUTH LOGIN', array('334')); if ($r !== true) return $fail($r);
    $r = $step(base64_encode($cfg['user']), array('334')); if ($r !== true) return $fail($r);
    $r = $step(base64_encode($cfg['pass']), array('235')); if ($r !== true) return $fail('почтовый сервер не принял логин или пароль');
    $r = $step('MAIL FROM:<' . $cfg['from'] . '>', array('250')); if ($r !== true) return $fail($r);
    $r = $step('RCPT TO:<' . $to . '>', array('250', '251')); if ($r !== true) return $fail($r);
    $r = $step('DATA', array('354')); if ($r !== true) return $fail($r);
    $enc = function ($v) { return '=?UTF-8?B?' . base64_encode($v) . '?='; };
    $dom = substr((string) strrchr($cfg['from'], '@'), 1);
    $msgId = bin2hex(random_bytes(10)) . '@' . ($dom ? $dom : 'localhost');
    $h = array(
        'Date: ' . date('r'),
        'From: ' . $enc($cfg['from_name']) . ' <' . $cfg['from'] . '>',
        'To: <' . $to . '>',
        'Subject: ' . $enc($subject),
        'Message-ID: <' . $msgId . '>',
        'Reply-To: <' . $cfg['from'] . '>',
        'List-Unsubscribe: <mailto:' . $cfg['from'] . '?subject=stop>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    );
    $body = str_replace(array("\r\n", "\r"), "\n", $body);
    $raw = implode("\r\n", $h) . "\r\n\r\n" . rtrim(chunk_split(base64_encode(str_replace("\n", "\r\n", $body)), 76, "\r\n"));
    fwrite($fp, $raw . "\r\n");
    $r = $step('.', array('250')); if ($r !== true) return $fail($r);
    $step('QUIT', array('221')); fclose($fp);
    return array(true, $msgId);
}

// Данные последнего аудита домена для текста писем.
function chain_audit($domain) {
    $st = db()->prepare("SELECT id, report, TIMESTAMPDIFF(HOUR, created_at, NOW()) AS age_h FROM audits WHERE domain = ? OR domain = ? ORDER BY id DESC LIMIT 1");
    $st->execute(array($domain, 'www.' . $domain));
    $row = $st->fetch();
    if (!$row || empty($row['report'])) return null;
    $rep = json_decode($row['report'], true);
    if (!is_array($rep) || empty($rep['ok'])) return null;
    $a = array('score' => isset($rep['score']) ? (int) $rep['score'] : 0, 'err' => array(), 'warn' => array(),
               'geo_ok' => 0, 'geo_all' => 0, 'geo_bad' => array(), 'ai' => null,
               'fresh' => (int) $row['age_h'] < 20);   // аудит сегодняшний или старый (рассылка задним числом)
    $secs = isset($rep['sections']) && is_array($rep['sections']) ? $rep['sections'] : array();
    foreach ($secs as $s) {
        $items = isset($s['items']) && is_array($s['items']) ? $s['items'] : array();
        $isGeo = isset($s['id']) && $s['id'] === 'ai_search';
        foreach ($items as $it) {
            $stt = isset($it['status']) ? $it['status'] : '';
            $fix = isset($it['fix']) && is_array($it['fix']) ? $it['fix'] : array();
            $one = array(
                'title' => isset($it['title']) ? trim((string) $it['title']) : '',
                'impact' => !empty($it['impact']) && is_string($it['impact']) ? trim($it['impact']) : '',
                'rec' => !empty($fix['desc']) && is_string($fix['desc']) ? trim($fix['desc']) : '',
            );
            if ($stt === 'err') $a['err'][] = $one;
            elseif ($stt === 'warn') $a['warn'][] = $one;
            if ($isGeo) {
                $a['geo_all']++;
                if ($stt === 'ok') $a['geo_ok']++;
                elseif ($stt === 'err' || $stt === 'warn') $a['geo_bad'][] = $one['title'];
            }
        }
    }
    // Вывод ИИ, если он уже посчитан для этого аудита (считается при показе отчёта на странице).
    try {
        $st = db()->prepare("SELECT data FROM audit_ai WHERE audit_id = ? LIMIT 1");
        $st->execute(array((int) $row['id']));
        $raw = $st->fetchColumn();
        if ($raw) { $d = json_decode($raw, true); if (is_array($d)) $a['ai'] = $d; }
    } catch (Exception $e) {}
    return $a;
}

function chain_plural($n, $one, $few, $many) {
    $m10 = $n % 10; $m100 = $n % 100;
    if ($m10 === 1 && $m100 !== 11) return $one;
    if ($m10 >= 2 && $m10 <= 4 && ($m100 < 10 || $m100 >= 20)) return $few;
    return $many;
}

// Финальная чистка текста: без длинных тире (они приходят из формулировок движка аудита).
function chain_fin($subject, $text) {
    $text = str_replace(array(' — ', ' – '), ': ', $text);
    $text = str_replace(array('—', '–'), '-', $text);
    return array($subject, $text);
}

// Текст письма шага $step (1..5). Возвращает array(тема, текст) или null, если писать не о чем.
function chain_letter($step, $domain, $a) {
    // Своя настройка шага из кабинета: выключен — пропускаем; задан текст — используем его с подстановкой переменных.
    $cfg = chain_settings();
    $sc = isset($cfg['steps'][$step]) ? $cfg['steps'][$step] : (isset($cfg['steps'][(string)$step]) ? $cfg['steps'][(string)$step] : null);
    if (is_array($sc)) {
        if (isset($sc['enabled']) && !$sc['enabled']) return null;
        $cbody = isset($sc['body']) ? (string) $sc['body'] : '';
        if (trim($cbody) !== '') {
            $v = chain_vars($domain, $a);
            $csubj = strtr(isset($sc['subject']) ? (string) $sc['subject'] : '', $v);
            return chain_fin($csubj !== '' ? $csubj : ('Аудит сайта ' . $domain), strtr($cbody, $v));
        }
    }
    $link = 'https://imtera.ru/seo-audit/?u=' . rawurlencode($domain);
    $sign = "\n\nИрина Старун\nirinastarun@imtera.ru\n\nЕсли писать не нужно, ответьте «стоп», и я больше не побеспокою.";
    $nErr = count($a['err']); $nWarn = count($a['warn']);
    $top = array_slice(array_merge($a['err'], $a['warn']), 0, 3);
    $ai = $a['ai'];

    if ($step === 1) {
        $t = "Здравствуйте.\n\n"
           . ($a['fresh'] ? "Сегодня" : "Недавно") . " ваш сайт " . $domain . " проверили в нашем бесплатном SEO-аудите. Результат: " . $a['score'] . " из 100.\n";
        if ($nErr || $nWarn) {
            $t .= "Нашлось " . $nErr . ' ' . chain_plural($nErr, 'критичная ошибка', 'критичные ошибки', 'критичных ошибок')
                . " и " . $nWarn . ' ' . chain_plural($nWarn, 'предупреждение', 'предупреждения', 'предупреждений') . ".\n";
        }
        if ($ai && !empty($ai['losses'])) {
            $t .= "\nЧто это значит для бизнеса:\n";
            foreach (array_slice($ai['losses'], 0, 3) as $l) $t .= "- " . $l['title'] . ". " . $l['text'] . "\n";
        } elseif ($top) {
            $t .= "\nГлавное из найденного:\n";
            foreach ($top as $x) $t .= "- " . $x['title'] . "\n";
        }
        $t .= "\nПолный отчёт с рекомендациями по каждой проблеме: " . $link . "\n\n"
            . "Если по отчёту будут вопросы, ответьте на это письмо, разберу.";
        return chain_fin('Аудит сайта ' . $domain . ': ' . $a['score'] . ' из 100', $t . $sign);
    }

    if ($step === 2) {
        $first = $a['err'] ? $a['err'][0] : ($a['warn'] ? $a['warn'][0] : null);
        if (!$first) return null;
        $t = "Здравствуйте.\n\n"
           . "Недавно сайт " . $domain . " проверяли в нашем аудите. Если руки до отчёта не дошли, вот с чего стоит начать.\n\n"
           . "Проблема: " . $first['title'] . ".\n"
           . ($first['impact'] !== '' ? "Чем мешает: " . $first['impact'] . ".\n" : '')
           . ($first['rec'] !== '' && mb_substr($first['rec'], -1) !== ':' ? "Что сделать: " . $first['rec'] . "\n" : '');
        if ($ai && !empty($ai['first'])) $t .= "\nСовет по странице в целом: " . $ai['first'] . "\n";
        $t .= "\nЭто одна правка из отчёта, остальные там же: " . $link . "\n\n"
            . "Если хотите, сделаем её за вас. Ответьте на письмо, скажу, сколько это займёт.";
        return chain_fin($domain . ': с чего начать исправления', $t . $sign);
    }

    if ($step === 3) {
        if (!$a['geo_all']) return null;
        $pct = (int) round($a['geo_ok'] / $a['geo_all'] * 100);
        $t = "Здравствуйте.\n\n"
           . "Отдельно про нейросети. Всё больше людей ищут подрядчика не в поиске, а спрашивают у Алисы, ChatGPT или DeepSeek. "
           . "Нейросеть отвечает готовым текстом и ссылается только на те сайты, которые ей удобно разобрать.\n\n"
           . "У сайта " . $domain . " готовность к такому поиску " . $pct . "%.\n";
        if ($a['geo_bad']) {
            $t .= "Чего не хватает:\n";
            foreach (array_slice($a['geo_bad'], 0, 3) as $x) $t .= "- " . $x . "\n";
        }
        $t .= "\nПодробности и как это поправить: " . $link . "\n\n"
            . "Если интересно, покажу на вашем сайте, что именно нейросети сейчас отвечают про вашу нишу.";
        return chain_fin('Видят ли ' . $domain . ' нейросети', $t . $sign);
    }

    if ($step === 4) {
        $n = $nErr + $nWarn;
        if (!$n) return null;
        $t = "Здравствуйте.\n\n"
           . "По сайту " . $domain . " в отчёте " . $n . ' ' . chain_plural($n, 'замечание', 'замечания', 'замечаний') . ". "
           . "Часть из них закрывается за час, часть зависит от движка сайта.\n\n"
           . "Можем исправить всё за вас:\n"
           . "- посмотрим сайт целиком, а не одну страницу;\n"
           . "- назовём объём, сроки и стоимость до начала работ;\n"
           . "- после исправлений запустим проверку ещё раз и покажем результат.\n\n"
           . "Если актуально, ответьте на письмо одним словом «да», я вернусь с оценкой.\n\n"
           . "Отчёт: " . $link;
        return chain_fin($domain . ': исправим найденное за вас', $t . $sign);
    }

    if ($step === 5) {
        $t = "Здравствуйте.\n\n"
           . "Это последнее письмо по аудиту сайта " . $domain . ", дальше писать не буду.\n\n"
           . "Отчёт остаётся доступен по ссылке: " . $link . "\n"
           . "Проверку можно запускать повторно, например после правок на сайте: оценка покажет, что изменилось.\n\n"
           . "Если когда-нибудь понадобится помощь с продвижением в поиске и нейросетях, просто ответьте на это письмо.";
        return chain_fin('Закрываю вопрос по аудиту ' . $domain, $t . "\n\nИрина Старун\nirinastarun@imtera.ru");
    }
    return null;
}

// Работа с перепиской раздела «ИИ-агент» под блокировкой файла.
function chain_state($fn) {
    $file = __DIR__ . '/../../crm_agent_state.json';
    $fp = @fopen($file, 'c+');
    if (!$fp) return null;
    flock($fp, LOCK_EX);
    $raw = stream_get_contents($fp);
    $st = json_decode($raw, true);
    if (!is_array($st)) $st = array();
    if (!isset($st['threads']) || !is_array($st['threads'])) $st['threads'] = array();
    if (!isset($st['sent_log']) || !is_array($st['sent_log'])) $st['sent_log'] = array();
    if (!isset($st['contacts']) || !is_array($st['contacts'])) $st['contacts'] = array();
    $res = $fn($st);
    $json = json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json !== false && $json !== $raw) { ftruncate($fp, 0); rewind($fp); fwrite($fp, $json); fflush($fp); }
    flock($fp, LOCK_UN); fclose($fp);
    return $res;
}

// Нужно ли остановить цепочку. Возвращает причину или ''.
function chain_stop_reason($row) {
    // оставил заявку в окне на странице аудита
    try {
        $st = db()->prepare("SELECT id FROM audit_unlock_log WHERE domain = ? OR domain = ? LIMIT 1");
        $st->execute(array($row['domain'], 'www.' . $row['domain']));
        if ($st->fetchColumn()) return 'оставил заявку';
    } catch (Exception $e) {}
    // адрес отписан или не существует (по данным рассылок, файл обновляет пайплайн витрины)
    $df = __DIR__ . '/../../crm_agent_data.json';
    if (is_file($df)) {
        $d = json_decode((string) file_get_contents($df), true);
        if (is_array($d) && isset($d['clients']) && is_array($d['clients'])) {
            foreach ($d['clients'] as $c) {
                if (isset($c['email']) && mb_strtolower(trim((string) $c['email'])) === $row['email'] && !empty($c['block'])) return 'адрес в стоп-листе';
            }
        }
    }
    // ответил, отказался, помечен «не писать», письмо не доставлено.
    // Переписку ключуем по id строки цепочки (лида в Б24 на проверке больше нет).
    $k = (string) (CHAIN_ID_BASE + (int) $row['id']);
    $why = chain_state(function (&$st) use ($k) {
        if (!isset($st['threads'][$k])) return '';
        $th = $st['threads'][$k];
        if (!empty($th['bounce'])) return 'письмо не доставлено';
        $s = isset($th['status']) ? $th['status'] : 'new';
        if ($s === 'stop') return 'не писать';
        if ($s === 'refused') return 'отказ';
        if ($s === 'replied') return 'ответил';
        return '';
    });
    if ($why) return $why;
    return '';
}

// Отправить очередные письма цепочки. $max — сколько писем за один запуск.
function chain_run($max = 3) {
    chain_schema();
    $cfg = chain_mail_cfg();
    if (!$cfg) return array('ok' => false, 'error' => 'ящик не настроен');
    $set = chain_settings(); $gapDays = (int) $set['gap_days']; $dayLimit = (int) $set['day_limit'];
    $done = array('sent' => 0, 'stopped' => 0, 'skipped' => 0, 'failed' => 0);
    $dayKey = date('Y-m-d') . '|chain';
    $st = db()->prepare("SELECT * FROM audit_chain WHERE status = 'active' AND next_at <= NOW() ORDER BY next_at ASC LIMIT " . (int) max(1, $max));
    $st->execute();
    $rows = $st->fetchAll();
    foreach ($rows as $row) {
        // бронируем строку: параллельный запуск её уже не возьмёт
        $lock = db()->prepare("UPDATE audit_chain SET next_at = NOW() + INTERVAL 30 MINUTE WHERE id = ? AND status = 'active' AND next_at <= NOW()");
        $lock->execute(array($row['id']));
        if ($lock->rowCount() !== 1) continue;

        $why = chain_stop_reason($row);
        if ($why !== '') {
            $u = db()->prepare("UPDATE audit_chain SET status = 'stopped', stop_reason = ? WHERE id = ?");
            $u->execute(array($why, $row['id']));
            $done['stopped']++;
            continue;
        }
        $sentToday = (int) chain_state(function (&$s) use ($dayKey) { return isset($s['sent_log'][$dayKey]) ? (int) $s['sent_log'][$dayKey] : 0; });
        if ($sentToday >= $dayLimit) { $done['skipped']++; break; }   // строка вернётся через 30 минут

        $stepNo = (int) $row['step'] + 1;
        $a = chain_audit($row['domain']);
        $letter = $a ? chain_letter($stepNo, $row['domain'], $a) : null;
        // когда уходит следующее письмо: старт + 7 дней на каждый шаг, время суток то же
        $next = "start_at + INTERVAL " . ($stepNo * $gapDays) . " DAY";
        if (!$letter) {
            // по этому шагу писать не о чем: пропускаем его
            if ($stepNo >= CHAIN_STEPS) { $u = db()->prepare("UPDATE audit_chain SET status = 'done', step = ? WHERE id = ?"); $u->execute(array($stepNo, $row['id'])); }
            else { $u = db()->prepare("UPDATE audit_chain SET step = ?, next_at = " . $next . " WHERE id = ?"); $u->execute(array($stepNo, $row['id'])); }
            $done['skipped']++;
            continue;
        }
        $res = chain_smtp($cfg, $row['email'], $letter[0], $letter[1]);
        if ($res[0] !== true) {
            error_log('audit_chain: ' . $row['domain'] . ' шаг ' . $stepNo . ': ' . $res[1]);
            // получатель отвергнут сервером: дальше не пишем; прочие сбои повторим через 30 минут
            if (strpos($res[1], 'ответ сервера: 55') === 0) {
                $u = db()->prepare("UPDATE audit_chain SET status = 'stopped', stop_reason = 'адрес не принят' WHERE id = ?");
                $u->execute(array($row['id']));
            }
            $done['failed']++;
            continue;
        }
        if ($stepNo >= CHAIN_STEPS) {
            $u = db()->prepare("UPDATE audit_chain SET status = 'done', step = ?, last_sent_at = NOW() WHERE id = ?");
        } else {
            $u = db()->prepare("UPDATE audit_chain SET step = ?, last_sent_at = NOW(), next_at = " . $next . " WHERE id = ?");
        }
        $u->execute(array($stepNo, $row['id']));
        // Запись в переписку раздела «ИИ-агент». Ключ адресата = база + id строки цепочки
        // (лида в Б24 на проверке больше нет). Регистрируем холодный контакт аудита, чтобы
        // ИИ-агент (sync) нашёл его по почте при ответе и создал лид (ag_lead).
        $k = (string) (CHAIN_ID_BASE + (int) $row['id']);
        $to = $row['email']; $xid = $res[1]; $domain = $row['domain'];
        chain_state(function (&$s) use ($k, $letter, $to, $xid, $stepNo, $dayKey, $domain) {
            $s['sent_log'][$dayKey] = (isset($s['sent_log'][$dayKey]) ? (int) $s['sent_log'][$dayKey] : 0) + 1;
            if (!isset($s['contacts'][$k])) {
                $s['contacts'][$k] = array('email' => $to, 'name' => $domain, 'phone' => '', 'proj' => 'im', 'domain' => $domain, 'src' => 'audit');
            }
            if (!isset($s['threads'][$k])) $s['threads'][$k] = array('status' => 'new', 'msgs' => array());
            $s['threads'][$k]['msgs'][] = array('mid' => 'm' . bin2hex(random_bytes(6)), 'dir' => 'out', 'state' => 'sent', 'src' => 'chain',
                'tpl' => 'chain' . $stepNo, 'edited' => false, 'subject' => $letter[0], 'body' => $letter[1], 'ts' => time(),
                'by' => 'авто', 'to' => $to, 'xid' => $xid);
            if ($s['threads'][$k]['status'] === 'new') $s['threads'][$k]['status'] = 'work';
            return null;
        });
        $done['sent']++;
    }
    return array('ok' => true) + $done;
}

// Рассылка задним числом: ставит в цепочку все прошлые аудиты с почтой, по которым создан лид и нет заявки.
function chain_backfill() {
    chain_schema();
    $rows = db()->query("SELECT domain, emails, MAX(b24_id) AS b24_id FROM leads_log WHERE b24_id IS NOT NULL AND emails IS NOT NULL AND emails <> '' GROUP BY domain, emails ORDER BY MAX(id) DESC")->fetchAll();
    $added = 0;
    foreach ($rows as $r) {
        $parts = explode(',', (string) $r['emails']);
        $em = trim($parts[0]);
        if (chain_enqueue($r['domain'], $em, (int) $r['b24_id'])) $added++;
    }
    return array('ok' => true, 'found' => count($rows), 'added' => $added);
}
