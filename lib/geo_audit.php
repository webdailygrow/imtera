<?php
/**
 * GEO-аудит карточки на Яндекс.Картах / 2ГИС для лид-магнита imtera.ru/geo-audit.
 * Берём отзывы через публичные API (lib/geo/*), считаем метрики и готовим отчёт
 * в том же формате, что SEO-аудит: балл 0-100, чеклист со статусами, рекомендации.
 * AI не используем (быстро и бесплатно): тональность приближаем по оценкам.
 */
require_once __DIR__ . '/geo/YandexClient.php';
require_once __DIR__ . '/geo/TwoGisClient.php';

// Определить площадку по ссылке. Возврат: 'yandex' | '2gis' | '' (не распознано).
function geo_detect_source($url)
{
    $u = strtolower($url);
    if (strpos($u, 'yandex.') !== false || strpos($u, 'ya.ru') !== false) return 'yandex';
    if (strpos($u, '2gis.') !== false || strpos($u, 'go.2gis') !== false) return '2gis';
    return '';
}

// Клиент площадки.
function geo_client($source)
{
    if ($source === 'yandex') return new \Geo\YandexClient();
    if ($source === '2gis')   return new \Geo\TwoGisClient();
    return null;
}

function geo_extract_id($source, $url)
{
    if ($source === 'yandex') return \Geo\YandexClient::extractOrgId($url);
    if ($source === '2gis')   return \Geo\TwoGisClient::extractOrgId($url);
    return null;
}

// Главная точка: по ссылке собрать данные и построить отчёт.
// $cfg — конфиг приложения (для DEEPSEEK_API_KEY); можно не передавать.
function geo_audit_run($url, $cfg = null)
{
    $source = geo_detect_source($url);
    if ($source === '') {
        return array('ok' => false, 'error' => 'Поддерживаются ссылки на Яндекс.Карты и 2ГИС.',
                     'hint' => 'Скопируйте адрес карточки организации из Яндекс.Карт или 2ГИС.');
    }
    $id = geo_extract_id($source, $url);
    if (!$id) {
        return array('ok' => false, 'error' => 'Не удалось найти карточку по ссылке.',
                     'hint' => 'Нужна ссылка на конкретную организацию (с её числовым id в адресе).');
    }

    $client = geo_client($source);
    $data = $client->fetchReviews($id, 150);

    $reviews = isset($data['reviews']) ? $data['reviews'] : array();
    if (empty($reviews) && empty($data['rating'])) {
        return array('ok' => false, 'error' => 'Отзывы по этой карточке получить не удалось.',
                     'hint' => 'Проверьте ссылку или попробуйте позже.');
    }

    // Имя организации
    $name = '';
    if ($source === '2gis') {
        if (!empty($data['name'])) $name = $data['name'];
        if ($name === '') foreach ($reviews as $r) { if (!empty($r['name'])) { $name = $r['name']; break; } }
    }
    if ($name === '' && $source === 'yandex') {
        $nm = \Geo\YandexClient::nameFromUrl($url);
        if ($nm) $name = $nm;
    }
    if ($name === '') $name = 'Ваша организация';
    // Яндекс отдаёт имя из slug латиницей (Chashka) — приводим к кириллице (Чашка).
    $name = geo_translit_ru($name);

    $official   = isset($data['rating']) ? $data['rating'] : null;        // официальный рейтинг площадки
    $totalCount = (int)(isset($data['ratings_count']) ? $data['ratings_count'] : 0);
    if (!$totalCount) $totalCount = (int)(isset($data['total']) ? $data['total'] : count($reviews));
    $sample = count($reviews); // по скольки отзывам считаем детальные метрики

    // --- Распределение оценок по выборке ---
    $dist = array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
    $rated = 0; $sum = 0;
    $answered = 0; $withPhoto = 0; $negative = 0; $neutral = 0; $positive = 0;
    $lastTs = 0; $negNoReply = 0;
    $oldUnTs = null; $oldUn = null; // самый старый отзыв без ответа (для блока «Ответы»)
    $photoUrls = array();   // превью фото из отзывов (для блока «Фото»)
    $photoTotal = 0;        // сколько фото встретилось во всей выборке
    $previewPhoto = null;   // фото для превью карточки: первое из позитивного отзыва (не чек/жалоба)
    $sampleReviews = array(); // выборка отзывов для блока «Отзывы» (показ)
    $aiReviews = array();     // расширенный пул отзывов для разбора ИИ (до 40)
    foreach ($reviews as $r) {
        $rt = isset($r['rating']) ? (int)$r['rating'] : 0;
        if ($rt >= 1 && $rt <= 5) { $dist[$rt]++; $rated++; $sum += $rt; }
        if (!empty($r['org_reply'])) $answered++;
        if (!empty($r['photos'])) $withPhoto++;
        if ($rt >= 4) $positive++;
        elseif ($rt == 3) $neutral++;
        elseif ($rt >= 1) { $negative++; if (empty($r['org_reply'])) $negNoReply++; }
        if (!empty($r['published_at'])) { $ts = strtotime($r['published_at']); if ($ts > $lastTs) $lastTs = $ts; }
        // Самый старый отзыв без ответа (для блока «Ответы на отзывы»)
        if (empty($r['org_reply']) && !empty($r['published_at'])) {
            $tsu = strtotime($r['published_at']);
            if ($tsu && ($oldUnTs === null || $tsu < $oldUnTs)) {
                $oldUnTs = $tsu;
                $otx = trim((string)(isset($r['text']) ? $r['text'] : ''));
                if (function_exists('mb_substr') && mb_strlen($otx, 'UTF-8') > 240) $otx = mb_substr($otx, 0, 240, 'UTF-8') . '…';
                $oldUn = array(
                    'author' => isset($r['author']) ? $r['author'] : 'Аноним',
                    'rating' => $rt,
                    'date'   => date('d.m.Y', $tsu),
                    'text'   => $otx,
                );
            }
        }
        // Фото: копим превью (до 12) и общий счётчик
        if (!empty($r['photos']) && is_array($r['photos'])) {
            $photoTotal += count($r['photos']);
            foreach ($r['photos'] as $pu) {
                if ($pu && count($photoUrls) < 12) $photoUrls[] = $pu;
            }
            // Превью: первое фото из отзыва с оценкой 4-5 (там обычно блюдо/интерьер, а не чек)
            if ($previewPhoto === null && $rt >= 4 && !empty($r['photos'][0])) $previewPhoto = $r['photos'][0];
        }
        // Текст отзыва (единый для показа и для ИИ)
        $rawTxt = trim((string)(isset($r['text']) ? $r['text'] : ''));
        if ($rawTxt !== '') {
            $author = isset($r['author']) ? $r['author'] : 'Аноним';
            $date   = !empty($r['published_at']) ? date('d.m.Y', strtotime($r['published_at'])) : '';
            // Показ: до 12 отзывов, текст до 400 символов
            if (count($sampleReviews) < 12) {
                $txt = $rawTxt;
                if (function_exists('mb_substr') && mb_strlen($txt, 'UTF-8') > 400) $txt = mb_substr($txt, 0, 400, 'UTF-8') . '…';
                $sampleReviews[] = array(
                    'author'   => $author,
                    'rating'   => $rt,
                    'text'     => $txt,
                    'answered' => !empty($r['org_reply']),
                    'date'     => $date,
                );
            }
            // Пул для ИИ: до 40 отзывов, текст до 300 символов
            if (count($aiReviews) < 40) {
                $txtA = $rawTxt;
                if (function_exists('mb_substr') && mb_strlen($txtA, 'UTF-8') > 300) $txtA = mb_substr($txtA, 0, 300, 'UTF-8') . '…';
                $aiReviews[] = array(
                    'i'        => count($aiReviews),
                    'author'   => $author,
                    'rating'   => $rt,
                    'text'     => $txtA,
                    'answered' => !empty($r['org_reply']) ? 1 : 0,
                    'date'     => $date,
                );
            }
        }
    }
    // Рейтинг: берём официальный, иначе средний по выборке
    $rating = $official !== null ? round($official, 1) : ($rated ? round($sum / $rated, 1) : null);

    $answeredRatio = $sample ? $answered / $sample : 0;
    $notAnswered   = max(0, $sample - $answered);
    $negShare      = $sample ? $negative / $sample : 0;
    $daysSinceLast = $lastTs ? floor((time() - $lastTs) / 86400) : null;

    // --- Балл 0-100 (СТРОГАЯ оценка: даже у сильных карточек видны слабые места) ---
    // Рейтинг: максимум только у 5.0; 4.7≈80, 4.5≈67, 4.0≈33, ниже 3.5 — 0.
    $cRating   = $rating !== null ? max(0, min(100, (($rating - 3.5) / 1.5) * 100)) : 50;
    $cAnswered = $answeredRatio * 100;                       // нужны ответы почти на всё
    $cNeg      = (1 - min(1, $negShare * 4)) * 100;          // 25% негатива => 0
    $cFresh    = $daysSinceLast === null ? 50 : ($daysSinceLast <= 14 ? 100 : ($daysSinceLast <= 45 ? 70 : ($daysSinceLast <= 120 ? 35 : 10)));
    $cVolume   = min(100, $totalCount / 100 * 100);          // максимум от 100+ отзывов
    $score = (int)round($cRating * 0.40 + $cAnswered * 0.25 + $cNeg * 0.15 + $cFresh * 0.10 + $cVolume * 0.10);
    $score = max(1, min(100, $score));

    // --- Чеклист (как в SEO: ok/warn/bad = «в порядке»/«можно лучше»/«мешает») ---
    $items = array();

    // Статусы считаем один раз СТРОГИМИ порогами — их же используем ниже в плане.
    $ratingSt  = $rating === null ? 'warn' : ($rating >= 4.8 ? 'ok' : ($rating >= 4.5 ? 'warn' : 'bad'));
    $repliesSt = $answeredRatio >= 0.95 ? 'ok' : ($answeredRatio >= 0.7 ? 'warn' : 'bad');
    $negSt     = $negShare <= 0.05 ? 'ok' : ($negShare <= 0.15 ? 'warn' : 'bad');
    $photoSt   = $withPhoto >= 10 ? 'ok' : ($withPhoto >= 3 ? 'warn' : 'bad');
    $freshSt   = $daysSinceLast === null ? 'warn' : ($daysSinceLast <= 14 ? 'ok' : ($daysSinceLast <= 45 ? 'warn' : 'bad'));
    $volSt     = $totalCount >= 100 ? 'ok' : ($totalCount >= 40 ? 'warn' : 'bad');

    // 1. Средний рейтинг
    $items[] = array('k' => 'Средний рейтинг и позиция', 'st' => $ratingSt,
        'v' => $rating !== null ? ($rating . ' из 5') : 'нет данных');

    // 2. Ответы организации на отзывы
    $items[] = array('k' => 'Ответы на отзывы', 'st' => $repliesSt,
        'v' => $notAnswered > 0 ? ('не отвечено ' . $notAnswered) : 'все отвечены');

    // 3. Негатив
    $items[] = array('k' => 'Негатив и работа с ним', 'st' => $negSt,
        'v' => $negative > 0 ? ($negative . ' негативных') : 'негатива нет');

    // 4. Фото в карточке/отзывах
    $items[] = array('k' => 'Фото и визуал карточки', 'st' => $photoSt,
        'v' => $withPhoto > 0 ? ('фото в ' . $withPhoto . ' отзывах') : 'мало фото');

    // 5. Свежесть отзывов
    $freshV = $daysSinceLast === null ? 'нет данных' : ($daysSinceLast == 0 ? 'сегодня' : ('последний ' . $daysSinceLast . ' дн. назад'));
    $items[] = array('k' => 'Свежесть и поток отзывов', 'st' => $freshSt, 'v' => $freshV);

    // 6. Количество отзывов (объём соц.доказательства)
    $items[] = array('k' => 'Количество отзывов', 'st' => $volSt, 'v' => $totalCount . ' всего');

    // --- Разбор отзывов ИИ (DeepSeek): какие удалять, жалобы, рекомендации ---
    // Работает только при наличии ключа. Если ИИ недоступен — падаем на эвристику.
    $aiKey = (is_array($cfg) && !empty($cfg['DEEPSEEK_API_KEY'])) ? $cfg['DEEPSEEK_API_KEY'] : null;
    $ai = null;
    if ($aiKey && !empty($aiReviews)) {
        $ai = geo_ai_analyze($aiKey, $name, $source, $rating, $totalCount, $negShare, $notAnswered, $aiReviews);
    }

    // Список отзывов-кандидатов на удаление (по разметке ИИ idx → отзыв из пула)
    $delReviews = array();
    if ($ai && !empty($ai['deletable']) && is_array($ai['deletable'])) {
        foreach ($ai['deletable'] as $dd) {
            $idx = isset($dd['i']) ? (int)$dd['i'] : -1;
            if ($idx < 0 || !isset($aiReviews[$idx])) continue;
            $src = $aiReviews[$idx];
            $delReviews[] = array(
                'author' => $src['author'], 'rating' => $src['rating'], 'date' => $src['date'],
                'text'   => $src['text'],
                'reason' => isset($dd['reason']) ? (string)$dd['reason'] : 'нарушает правила площадки',
            );
            if (count($delReviews) >= 20) break;
        }
    }
    $delCount = count($delReviews);

    // Жалобы из негативных отзывов (сгруппированные ИИ)
    $complaints = ($ai && !empty($ai['complaints']) && is_array($ai['complaints'])) ? array_slice($ai['complaints'], 0, 6) : array();
    // Общие рекомендации ИИ по карточке
    $aiRecs = ($ai && !empty($ai['recommendations']) && is_array($ai['recommendations'])) ? array_slice($ai['recommendations'], 0, 6) : array();
    $aiSummary = ($ai && !empty($ai['summary'])) ? (string)$ai['summary'] : '';

    // Негативные отзывы БЕЗ ОТВЕТА — для правой колонки блока «Негатив» (примеры)
    $negReviews = array();
    foreach ($aiReviews as $ar) {
        if ($ar['rating'] >= 1 && $ar['rating'] <= 3 && empty($ar['answered'])) {
            $negReviews[] = array('author'=>$ar['author'],'rating'=>$ar['rating'],'date'=>$ar['date'],'text'=>$ar['text']);
            if (count($negReviews) >= 8) break;
        }
    }

    // Самый старый отзыв без ответа + сколько дней ждёт
    $oldUnDays = $oldUnTs !== null ? (int)floor((time() - $oldUnTs) / 86400) : null;
    $oldestUn = ($oldUn && $oldUnDays !== null) ? array_merge($oldUn, array('days' => $oldUnDays)) : null;

    // Блок отзывов: сначала негативные, которые можно удалить, потом без ответа. Максимум 10.
    $sampleReviews = array();
    $seenRv = array();
    $rvKey = function($t){ return function_exists('mb_substr') ? mb_substr($t, 0, 40, 'UTF-8') : substr($t, 0, 40); };
    foreach ($delReviews as $dr) {
        $k = $rvKey($dr['text']); if (isset($seenRv[$k])) continue; $seenRv[$k] = 1;
        $sampleReviews[] = array('author'=>$dr['author'],'rating'=>$dr['rating'],'text'=>$dr['text'],'date'=>$dr['date'],'del'=>1,'reason'=>$dr['reason']);
        if (count($sampleReviews) >= 10) break;
    }
    if (count($sampleReviews) < 10) {
        $un = array();
        foreach ($aiReviews as $ar) { if (empty($ar['answered'])) $un[] = $ar; }
        usort($un, function($a, $b) { return $a['rating'] - $b['rating']; }); // сначала самые плохие
        foreach ($un as $ar) {
            $k = $rvKey($ar['text']); if (isset($seenRv[$k])) continue; $seenRv[$k] = 1;
            $sampleReviews[] = array('author'=>$ar['author'],'rating'=>$ar['rating'],'text'=>$ar['text'],'date'=>$ar['date'],'del'=>0);
            if (count($sampleReviews) >= 10) break;
        }
    }

    // Хелпер: конкретная рекомендация от ИИ или дефолт.
    $aiAdv = function($key, $fallback) use ($ai) {
        return ($ai && !empty($ai[$key])) ? (string)$ai[$key] : $fallback;
    };

    // --- Проблемы для левой колонки (сортировка high→mid, с деталями для панели) ---
    $sevRank = array('high'=>0, 'mid'=>1, 'low'=>2);
    $stToSev = array('bad'=>'high', 'warn'=>'mid', 'ok'=>'low');
    $problems = array();

    // 0. Отзывы на удаление (только если ИИ что-то нашёл)
    if ($delCount > 0) {
        $problems[] = array(
            'code'=>'reviews_del', 'sev'=> ($delCount >= 5 ? 'high' : 'mid'),
            'title'=>'Отзывы', 'sub'=>'можно оспорить '.$delCount.' '.geo_plural($delCount,'отзыв','отзыва','отзывов'),
            'pts'=>0,
            'recs'=>array(
                'Проверить и оспорить на удаление '.$delCount.' отзывов, нарушающих правила площадки (спам, оскорбления, не по адресу).',
                'На спорные отзывы оставить публичный ответ с фактами — это ослабляет их вес.',
            ),
            'result'=>'чище карточка и выше рейтинг',
        );
    }

    // 1. Рейтинг
    if ($ratingSt !== 'ok') {
        $pts = (int)round((100-$cRating)*0.40);
        $problems[] = array(
            'code'=>'rating', 'sev'=>$stToSev[$ratingSt],
            'title'=>'Средний рейтинг', 'sub'=>($rating!==null?($rating.' из 5'):'нет данных'),
            'pts'=>$pts,
            'recs'=>array($aiAdv('rating_advice','Системно собирать отзывы у довольных клиентов и довести рейтинг до 4.7+.')),
            'result'=>'выше в выдаче и больше кликов',
            'dist'=>$dist,
        );
    }

    // 2. Ответы на отзывы
    if ($repliesSt !== 'ok') {
        $pts = (int)round((100-$cAnswered)*0.25);
        $problems[] = array(
            'code'=>'replies', 'sev'=>$stToSev[$repliesSt],
            'title'=>'Ответы на отзывы', 'sub'=>($notAnswered>0?('не отвечено '.$notAnswered):'все отвечены'),
            'pts'=>$pts,
            'recs'=>array($aiAdv('replies_advice','Отвечать на все новые отзывы в первые 24 часа и закрыть накопленные без ответа.')),
            'result'=>'меньше негатива, выше доверие',
            'oldest'=>$oldestUn,
        );
    }

    // 3. Негатив и работа с ним
    if ($negSt !== 'ok') {
        $pts = (int)round((100-$cNeg)*0.15);
        $recsNeg = array($aiAdv('negative_advice','Отработать негатив: разобрать причины, ответить и позвать клиента вернуться.'));
        $problems[] = array(
            'code'=>'negative', 'sev'=>$stToSev[$negSt],
            'title'=>'Негатив и работа с ним', 'sub'=>($negative>0?($negative.' негативных'):'негатива нет'),
            'pts'=>$pts,
            'recs'=>$recsNeg,
            'result'=>'чище карточка, выше рейтинг',
            'complaints'=>$complaints,
            'reviews'=>$negReviews,
        );
    }

    // 4. Фото и визуал
    if ($photoSt !== 'ok') {
        $problems[] = array(
            'code'=>'photos', 'sev'=>$stToSev[$photoSt],
            'title'=>'Фото и визуал', 'sub'=>($withPhoto>0?('фото в '.$withPhoto.' отзывах'):'мало фото'),
            'pts'=>0,
            'recs'=>array($aiAdv('photos_advice','Добавить 5–10 живых фото (зал, продукт, команда) и стимулировать отзывы с фото.')),
            'result'=>'больше доверия и заявок',
            'photos'=>array_slice($photoUrls, 0, 8),
        );
    }

    // 5. Свежесть отзывов
    if ($freshSt !== 'ok') {
        $pts = (int)round((100-$cFresh)*0.10);
        $problems[] = array(
            'code'=>'fresh', 'sev'=>$stToSev[$freshSt],
            'title'=>'Актуальность отзывов', 'sub'=>$freshV,
            'pts'=>$pts,
            'recs'=>array('Возобновить поток свежих отзывов — без новых карточка проседает в ранжировании.'),
            'result'=>'стабильный рост позиций',
        );
    }

    // 6. Количество отзывов
    if ($volSt !== 'ok') {
        $pts = (int)round((100-$cVolume)*0.10);
        $problems[] = array(
            'code'=>'volume', 'sev'=>$stToSev[$volSt],
            'title'=>'Количество отзывов', 'sub'=>$totalCount.' всего',
            'pts'=>$pts,
            'recs'=>array('Нарастить число отзывов до уровня лидеров ниши — это прямой фактор ранжирования.'),
            'result'=>'сильнее социальное доказательство',
        );
    }

    // Сортировка по тяжести, затем по прибавке к баллу
    usort($problems, function($a,$b) use ($sevRank){
        $d = $sevRank[$a['sev']] - $sevRank[$b['sev']];
        if ($d !== 0) return $d;
        return $b['pts'] - $a['pts'];
    });

    // Метки тяжести для чипов
    $sevLabel = array('high'=>'Высокий', 'mid'=>'Средний', 'low'=>'Низкий');
    foreach ($problems as &$pp) { $pp['sev_label'] = $sevLabel[$pp['sev']]; }
    unset($pp);

    // Потенциал роста: сумма прибавок проблемных пунктов
    $sumGains = 0; foreach ($problems as $pp2) $sumGains += (int)$pp2['pts'];
    $potential = min(100, $score + $sumGains);
    $growth = array('score' => $potential, 'delta' => max(0, $potential - $score));

    return array(
        'ok'       => true,
        'source'   => $source,
        'name'     => $name,
        'rating'   => $rating,
        'total'    => $totalCount,
        'sample'   => $sample,
        'score'    => $score,
        'grade'    => array('label'=>geo_grade($score), 'cls'=>geo_grade_cls($score)),
        'dist'     => $dist,
        'tone'     => array('pos' => $positive, 'neu' => $neutral, 'neg' => $negative),
        'not_answered' => $notAnswered,
        'negative'     => $negative,
        'with_photo'   => $withPhoto,
        'photo_total'  => $photoTotal,
        'photos'       => $photoUrls,
        'preview'      => $previewPhoto !== null ? $previewPhoto : (count($photoUrls) ? $photoUrls[0] : null),
        'reviews'      => $sampleReviews,
        'days_last'    => $daysSinceLast,
        'problems'     => $problems,
        'growth'       => $growth,
        'ai'           => array('summary'=>$aiSummary, 'recommendations'=>$aiRecs, 'enabled'=>($ai!==null)),
    );
}

// Грейд по баллу (текст и класс цвета) — используется и на фронте, но считаем и тут.
function geo_grade($sc)     { return $sc>=90?'Отлично':($sc>=75?'Хорошее состояние':($sc>=60?'Нормально':($sc>=45?'Слабо':'Критично'))); }
function geo_grade_cls($sc) { return $sc>=70?'ok':($sc>=45?'warn':'bad'); }

// Транслит латиницы в кириллицу для имени карточки (Яндекс отдаёт slug латиницей).
// Если в строке уже есть кириллица или нет латинских букв — возвращаем как есть.
function geo_translit_ru($s) {
    $s = (string)$s;
    if (preg_match('/[\x{0400}-\x{04FF}]/u', $s)) return $s; // уже кириллица
    if (!preg_match('/[a-z]/i', $s)) return $s;
    $digr = array('shch'=>'щ','sch'=>'щ','yo'=>'ё','zh'=>'ж','kh'=>'х','ts'=>'ц','ch'=>'ч','sh'=>'ш','yu'=>'ю','ya'=>'я','ye'=>'е','iy'=>'ий');
    $one  = array('a'=>'а','b'=>'б','v'=>'в','g'=>'г','d'=>'д','e'=>'е','z'=>'з','i'=>'и','y'=>'й','j'=>'ж','k'=>'к','l'=>'л','m'=>'м','n'=>'н','o'=>'о','p'=>'п','r'=>'р','s'=>'с','t'=>'т','u'=>'у','f'=>'ф','h'=>'х','c'=>'к','w'=>'в','x'=>'кс','q'=>'к');
    $parts = preg_split('/(\s+|[-_])/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($parts as $w) {
        if ($w === '' || preg_match('/^(\s+|[-_])$/u', $w)) { $out .= $w; continue; }
        $lw = mb_strtolower($w, 'UTF-8');
        $res = ''; $i = 0; $len = mb_strlen($lw, 'UTF-8');
        while ($i < $len) {
            $matched = false;
            foreach (array(4,3,2) as $n) {
                $chunk = mb_substr($lw, $i, $n, 'UTF-8');
                if (isset($digr[$chunk])) { $res .= $digr[$chunk]; $i += $n; $matched = true; break; }
            }
            if ($matched) continue;
            $ch = mb_substr($lw, $i, 1, 'UTF-8');
            $res .= isset($one[$ch]) ? $one[$ch] : $ch;
            $i++;
        }
        // Вернуть заглавную первую букву, если в оригинале она заглавная
        if (preg_match('/^\p{Lu}/u', $w)) {
            $res = mb_strtoupper(mb_substr($res, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($res, 1, null, 'UTF-8');
        }
        $out .= $res;
    }
    return $out;
}

// Простое склонение для русских числительных.
function geo_plural($n, $one, $few, $many) {
    $m10 = $n % 10; $m100 = $n % 100;
    if ($m10 === 1 && $m100 !== 11) return $one;
    if ($m10 >= 2 && $m10 <= 4 && ($m100 < 10 || $m100 >= 20)) return $few;
    return $many;
}

/**
 * Разбор отзывов через DeepSeek. Возвращает массив с ключами
 * summary, deletable[{i,reason,sev}], complaints[{title,count,example}],
 * recommendations[], rating_advice, replies_advice, negative_advice, photos_advice.
 * При ошибке — null.
 */
function geo_ai_analyze($apiKey, $name, $source, $rating, $total, $negShare, $notAnswered, $reviews)
{
    $platform = $source === '2gis' ? '2ГИС' : 'Яндекс.Картах';
    // Компактный список отзывов для промпта
    $list = array();
    foreach ($reviews as $r) {
        $list[] = array('i'=>$r['i'], 'r'=>$r['rating'], 'ans'=>$r['answered'], 'd'=>$r['date'], 't'=>$r['text']);
    }
    $j = json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $p  = "Ты эксперт по локальному маркетингу и работе с карточками организаций на картах ($platform).\n";
    $p .= "Организация: «$name». Рейтинг: ".($rating!==null?$rating:'н/д').", всего отзывов: $total, без ответа: $notAnswered.\n\n";
    $p .= "Вот выборка отзывов (i — индекс, r — оценка 1-5, ans — есть ли ответ организации 1/0, d — дата, t — текст):\n";
    $p .= $j . "\n\n";
    $p .= "ЗАДАЧИ:\n";
    $p .= "1. deletable — найди отзывы, которые реально можно оспорить на удаление по правилам площадки: спам/реклама, оскорбления и мат, не относится к этой организации, явный фейк/конкурент, отзыв без фактов об услуге, дубли, угрозы/шантаж. Для каждого укажи i и короткую причину (reason, до 6 слов) и sev (high/mid). НЕ включай просто негативные, но правдивые отзывы.\n";
    $p .= "2. complaints — сгруппируй реальные претензии клиентов из негативных отзывов в 2-5 повторяющихся тем. Для каждой: title (до 4 слов), count (примерное число упоминаний), example (короткая цитата до 10 слов).\n";
    $p .= "3. recommendations — 4-6 конкретных шагов именно для этой карточки (учитывай найденные претензии), каждый до 14 слов, без воды.\n";
    $p .= "4. Короткие адресные советы: rating_advice, replies_advice, negative_advice, photos_advice — по одному предложению до 16 слов каждый, конкретно под эту карточку.\n";
    $p .= "5. summary — 1 предложение: главная проблема карточки и что даст её решение.\n\n";
    $p .= "Верни СТРОГО JSON без markdown:\n";
    $p .= '{"summary":"..","deletable":[{"i":0,"reason":"..","sev":"high"}],"complaints":[{"title":"..","count":3,"example":".."}],"recommendations":["..",".."],"rating_advice":"..","replies_advice":"..","negative_advice":"..","photos_advice":".."}';

    $payload = json_encode(array(
        'model' => 'deepseek-chat',
        'max_tokens' => 2600,
        'temperature' => 0.2,
        'response_format' => array('type' => 'json_object'),
        'messages' => array(
            array('role'=>'system', 'content'=>'Ты аналитик карточек на картах. Отвечай строго одним валидным JSON-объектом без markdown.'),
            array('role'=>'user', 'content'=>$p),
        ),
    ), JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.deepseek.com/chat/completions');
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 90,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json', 'Authorization: Bearer ' . $apiKey),
        CURLOPT_POSTFIELDS => $payload,
    ));
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !$raw) return null;

    $d = json_decode($raw, true);
    $content = isset($d['choices'][0]['message']['content']) ? $d['choices'][0]['message']['content'] : '';
    if ($content === '') return null;
    $content = trim($content);
    $content = preg_replace('/^```(json)?/i', '', $content);
    $content = preg_replace('/```$/', '', trim($content));
    if (preg_match('/\{.*\}/s', $content, $m)) $content = $m[0];
    $res = json_decode($content, true);
    return is_array($res) ? $res : null;
}
