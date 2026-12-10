<?php
/**
 * Покрытие товарного фида Директа продажами из Б24.
 * Отвечает на вопрос: какие ходовые товары продаются, но НЕ представлены в фиде
 * (их не рекламируют), и какова доля выручки, покрытая фидом.
 *
 * Сопоставление эвристическое: единого ключа между 1С-номенклатурой Б24 и
 * site-офферами фида нет, поэтому матчим по значимым словам-материалам из названия.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/b24_products.php';

// Общие/служебные слова, которые НЕ являются материалом (не годятся как ключ сопоставления).
$GLOBALS['FC_GENERIC'] = array_flip(array(
    'лист','листовой','листовая','профиль','пруток','сотовый','монолитный','сварочный',
    'доставка','услуга','услуги','работа','работы','набор','комплект','упаковка','подрезка','резка','распил',
    'прозрачный','прозрачная','белый','белая','серый','серая','чёрный','черный','чёрная','черная','цветной',
    'матовый','матовая','глянцевый','глянцевая','гладкий','однотонный','песок','мелкий','крупный',
    'для','под','над','без','или','при','это','того','штук','пленкой','плёнкой','плёнка','пленка',
    'неразъёмный','неразъемный','разъёмный','разъемный','соединительный','торцевой','пристенный',
    'коньковый','угловой','стыковочный','крепёжный','крепежный','уплотнительный','новый','россия',
));

// Токены названия: только буквенные слова без цифр (размеры отсекаются), длина >= 3.
function fc_tokens($s) {
    $s = html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    $s = preg_replace('~[^\p{L}\p{N}]+~u', ' ', $s);
    $out = array();
    foreach (preg_split('~\s+~u', trim($s)) as $t) {
        if ($t === '') continue;
        if (preg_match('~\d~u', $t)) continue;          // содержит цифру — это размер/код
        if (mb_strlen($t, 'UTF-8') < 3) continue;        // слишком короткое
        $out[] = $t;
    }
    return $out;
}

// Значимые (не-служебные) токены — кандидаты на материал.
function fc_material_tokens($name) {
    $g = $GLOBALS['FC_GENERIC'];
    $out = array();
    foreach (fc_tokens($name) as $t) { if (!isset($g[$t])) $out[] = $t; }
    return $out;
}

// URL(ы) фида проекта из конфига выше вебрута (htdocs/config.feeds.php).
// Значение может быть строкой или массивом строк (несколько категорийных фидов).
function fc_feed_url($project_id) {
    $f = dirname(dirname(__DIR__)) . '/config.feeds.php';
    if (!is_file($f)) return '';
    $map = include $f;
    return (is_array($map) && isset($map[(string)$project_id])) ? $map[(string)$project_id] : '';
}

// Нормализуем значение конфига в список непустых URL.
function fc_feed_urls($url) {
    if (is_array($url)) { $out = array(); foreach ($url as $u) { $u = trim((string)$u); if ($u !== '') $out[] = $u; } return $out; }
    $url = trim((string)$url);
    return $url !== '' ? array($url) : array();
}

function fc_feed_cache_path($url) { return sys_get_temp_dir() . '/imtera_feed_' . md5(is_array($url) ? implode('|', $url) : $url) . '.json'; }

// Скачать один фид (сырой XML) или '' при ошибке.
function fc_feed_fetch($url) {
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 45, CURLOPT_CONNECTTIMEOUT => 12, CURLOPT_FOLLOWLOCATION => true,
    ));
    $xml = curl_exec($ch); curl_close($ch);
    return ($xml === false) ? '' : $xml;
}

// Загрузка и разбор фида(ов) в набор токенов (кэш на сутки). Несколько URL объединяются.
function fc_feed_load($url) {
    $urls = fc_feed_urls($url);
    if (!$urls) return array('error' => 'no_feed');
    $p = fc_feed_cache_path($urls);
    if (is_file($p) && (time() - filemtime($p) < 86400)) {
        $j = json_decode(file_get_contents($p), true);
        if (is_array($j) && isset($j['tokens'])) return $j;
    }
    $tokens = array(); $offerCount = 0; $catCount = 0;
    foreach ($urls as $u) {
        $xml = fc_feed_fetch($u);
        if ($xml === '') continue;
        preg_match_all('~<offer\b~', $xml, $mo);
        preg_match_all('~<name>(.*?)</name>~us', $xml, $mn);
        preg_match_all('~<category[^>]*>(.*?)</category>~us', $xml, $mc);
        foreach ($mn[1] as $n) foreach (fc_tokens($n) as $t) $tokens[$t] = 1;
        foreach ($mc[1] as $c) foreach (fc_tokens($c) as $t) $tokens[$t] = 1;
        $offerCount += count($mo[0]); $catCount += count($mc[1]);
    }
    if (!$tokens && !$offerCount) return array('error' => 'feed_fetch_failed');
    $data = array('offerCount' => $offerCount, 'catCount' => $catCount, 'tokens' => array_keys($tokens));
    @file_put_contents($p, json_encode($data, JSON_UNESCAPED_UNICODE));
    return $data;
}

// Индекс фида для статуса товара: токен-материал → представительный оффер (url + путь категории).
// Кэш на сутки, отдельно от fc_feed_load.
function fc_feed_index($url) {
    $urls = fc_feed_urls($url);
    if (!$urls) return array('error' => 'no_feed');
    $p = sys_get_temp_dir() . '/imtera_feedidx_' . md5(implode('|', $urls)) . '.json';
    if (is_file($p) && (time() - filemtime($p) < 86400)) {
        $j = json_decode(file_get_contents($p), true);
        if (is_array($j) && isset($j['byToken'])) return $j;
    }
    $byToken = array(); $offers = 0;
    foreach ($urls as $u) {
        $xml = fc_feed_fetch($u);
        if ($xml === '') continue;
        // Категории: id → имя (+ путь с родителем)
        $catName = array(); $catParent = array();
        if (preg_match_all('~<category id="(\d+)"(?:\s+parentId="(\d+)")?\s*>(.*?)</category>~us', $xml, $mc, PREG_SET_ORDER)) {
            foreach ($mc as $c) { $catName[$c[1]] = html_entity_decode(trim($c[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'); $catParent[$c[1]] = $c[2]; }
        }
        $catPath = function($id) use ($catName, $catParent) {
            $parts = array(); $cur = (string)$id; $g = 0;
            while ($cur !== '' && isset($catName[$cur]) && $g++ < 8) { array_unshift($parts, $catName[$cur]); $cur = isset($catParent[$cur]) ? $catParent[$cur] : ''; }
            return implode(' / ', $parts);
        };
        if (preg_match_all('~<offer\b[^>]*>(.*?)</offer>~us', $xml, $mo, PREG_SET_ORDER)) {
            foreach ($mo as $o) {
                $body = $o[1];
                if (!preg_match('~<name>(.*?)</name>~us', $body, $mn)) continue;
                $name = $mn[1];
                $ourl = preg_match('~<url>(.*?)</url>~us', $body, $mu) ? html_entity_decode(trim($mu[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
                $cid  = preg_match('~<categoryId>(\d+)</categoryId>~u', $body, $mi) ? $mi[1] : '';
                $cat  = $cid !== '' ? $catPath($cid) : '';
                foreach (fc_material_tokens($name) as $t) {
                    if (!isset($byToken[$t])) $byToken[$t] = array('url' => $ourl, 'cat' => $cat);
                }
            }
            $offers += count($mo);
        }
    }
    if (!$byToken && !$offers) return array('error' => 'feed_fetch_failed');
    $data = array('byToken' => $byToken, 'offers' => $offers);
    @file_put_contents($p, json_encode($data, JSON_UNESCAPED_UNICODE));
    return $data;
}

// Статус товара по фиду: ['in'=>bool, 'url'=>.., 'cat'=>..]
function fc_feed_match($idx, $name) {
    if (!is_array($idx) || empty($idx['byToken'])) return array('in' => false, 'url' => '', 'cat' => '');
    foreach (fc_material_tokens($name) as $t) {
        if (isset($idx['byToken'][$t])) return array('in' => true, 'url' => $idx['byToken'][$t]['url'], 'cat' => $idx['byToken'][$t]['cat']);
    }
    return array('in' => false, 'url' => '', 'cat' => '');
}

/**
 * Расчёт покрытия: что из проданного есть/нет в фиде.
 * Возвращает долю покрытой выручки и топ-семейства-пробелы («продаётся, нет в фиде»).
 */
function fc_coverage($project_id, $d1, $d2) {
    $url = fc_feed_url($project_id);
    if (!$url) return array('ok' => true, 'linked' => false);
    $feed = fc_feed_load($url);
    if (isset($feed['error'])) return array('ok' => false, 'error' => $feed['error']);
    $ft = array_flip($feed['tokens']);

    $agg = b24p_aggregate($project_id, $d1, $d2, 1000);
    $coveredRev = 0.0; $totalRev = 0.0; $gaps = array();
    foreach ($agg['rows'] as $r) {
        if (b24p_is_service($r['name'])) continue;           // услуги (резка, доставка и т.п.) не рекламируем
        $mt = fc_material_tokens($r['name']);
        if (!$mt) continue; // «Доставка», «Услуги» и т.п. — не товар для рекламы
        $totalRev += $r['amount'];
        $cov = false;
        foreach ($mt as $t) { if (isset($ft[$t])) { $cov = true; break; } }
        if ($cov) { $coveredRev += $r['amount']; continue; }
        // Нет в фиде — группируем по первому значимому слову (семейство/материал)
        $fam = $mt[0];
        if (!isset($gaps[$fam])) $gaps[$fam] = array('key' => $fam, 'amount' => 0.0, 'qty' => 0.0, 'deals' => 0, 'items' => array());
        $gaps[$fam]['amount'] += $r['amount'];
        $gaps[$fam]['qty']    += $r['qty'];
        $gaps[$fam]['deals']  += $r['deals'];
        if (count($gaps[$fam]['items']) < 5) $gaps[$fam]['items'][] = $r['name'];
    }
    $gaps = array_values($gaps);
    usort($gaps, function($a, $b){ return ($b['amount'] <=> $a['amount']); });

    return array(
        'ok' => true, 'linked' => true,
        'feedOffers' => $feed['offerCount'], 'feedCats' => $feed['catCount'],
        'totalRev' => round($totalRev, 2), 'coveredRev' => round($coveredRev, 2),
        'coveragePct' => $totalRev > 0 ? round($coveredRev / $totalRev * 100, 1) : null,
        'gaps' => $gaps,
    );
}
