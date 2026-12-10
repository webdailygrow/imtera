<?php
/**
 * Лимиты аудитов по тарифам и сохранение истории.
 * План берём из users.plan (кэш); источник истины — биллинг-хаб (подключим позже).
 */
require_once __DIR__ . '/db.php';

// Можно ли запустить аудит. Возвращает array(ok, error, plan).
function can_run_audit($user) {
    $cfg = app_config();
    $plan = $user ? $user['plan'] : 'free';
    // Период тестов: лимиты выключены флагом в config
    if (!empty($cfg['TESTING_NO_LIMIT'])) return array('ok'=>true, 'plan'=>$plan);
    $limits = $cfg['LIMITS'][$plan];

    if (isset($limits['per_day'])) {
        $used = audits_count_since($user, 'day');
        if ($used >= $limits['per_day']) {
            return array('ok'=>false, 'plan'=>$plan,
                'error'=>'Лимит бесплатных проверок на сегодня исчерпан (' . $limits['per_day'] . ' в сутки). Приходите завтра или напишите нам - разберём ваш сайт вручную.');
        }
    }
    if (isset($limits['per_month'])) {
        $used = audits_count_since($user, 'month');
        if ($used >= $limits['per_month']) {
            return array('ok'=>false, 'plan'=>$plan,
                'error'=>'Лимит аудитов на месяц исчерпан (' . $limits['per_month'] . '). Повысьте тариф.');
        }
    }
    return array('ok'=>true, 'plan'=>$plan);
}

// Разрешён ли AI-фикс на текущем тарифе
function plan_allows_ai_fix($user) {
    $cfg = app_config();
    // На период тестов флаг открывает AI-исправления всем. Убрать перед боевым запуском.
    if (!empty($cfg['TESTING_NO_LIMIT'])) return true;
    $plan = $user ? $user['plan'] : 'free';
    return !empty($cfg['LIMITS'][$plan]['ai_fix']);
}

// Кол-во аудитов пользователя (или анонима по IP) за период
function audits_count_since($user, $period) {
    $interval = $period === 'month' ? 'INTERVAL 1 MONTH' : 'INTERVAL 1 DAY';
    if ($user) {
        $st = db()->prepare('SELECT COUNT(*) c FROM audits WHERE user_id = ? AND created_at > NOW() - ' . $interval);
        $st->execute(array($user['id']));
    } else {
        $st = db()->prepare('SELECT COUNT(*) c FROM audits WHERE user_id IS NULL AND ip = ? AND created_at > NOW() - ' . $interval);
        $st->execute(array(client_ip()));
    }
    $row = $st->fetch();
    return (int) $row['c'];
}

// Сохраняем результат аудита в историю. Возвращает id.
function save_audit($user, $result) {
    $st = db()->prepare('INSERT INTO audits (user_id, url, domain, score, err_count, warn_count, ok_count, scan_time, report, ip)
                         VALUES (?,?,?,?,?,?,?,?,?,?)');
    $agg = isset($result['aggregate']) ? $result['aggregate'] : array();
    $st->execute(array(
        $user ? $user['id'] : null,
        isset($result['url']) ? $result['url'] : '',
        isset($result['domain']) ? $result['domain'] : null,
        isset($result['score']) ? $result['score'] : null,
        isset($agg['errCount']) ? $agg['errCount'] : null,
        isset($agg['warnCount']) ? $agg['warnCount'] : null,
        isset($agg['okCount']) ? $agg['okCount'] : null,
        isset($result['scanTime']) ? $result['scanTime'] : null,
        json_encode($result, JSON_UNESCAPED_UNICODE),
        client_ip(),
    ));
    return (int) db()->lastInsertId();
}
