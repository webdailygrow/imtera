<?php
/**
 * Рендер клиентской презентации по результату аудита сайта.
 * Берёт сохранённый payload (site_audits) и строит самодостаточный HTML
 * в спокойной палитре: обложка, важность (критично/улучшить), инфографика,
 * «простыми словами», план от ИИ. Белый лейбл берётся из config.
 *
 * Точка входа: site_audit_render_html($res, $brand).
 */

function sar_esc($s) { return htmlspecialchars((string)($s === null ? '' : $s), ENT_QUOTES, 'UTF-8'); }

// Спидометр скорости ответа (0..3000 мс)
function sar_gauge($val, $target = 800) {
    $val = max(0, (int)$val);
    $pt = function($ms) {
        $a = M_PI * (1 - min($ms,3000)/3000.0);
        return array(100 + 90*cos($a), 110 - 90*sin($a));
    };
    $arc = function($a_ms,$b_ms,$color) {
        $a1 = M_PI*(1-$a_ms/3000.0); $a2 = M_PI*(1-$b_ms/3000.0);
        $x1=100+90*cos($a1); $y1=110-90*sin($a1); $x2=100+90*cos($a2); $y2=110-90*sin($a2);
        return sprintf('<path d="M %.1f %.1f A 90 90 0 0 1 %.1f %.1f" stroke="%s" stroke-width="15" fill="none" stroke-linecap="round"/>',$x1,$y1,$x2,$y2,$color);
    };
    list($nx,$ny) = $pt($val);
    return '<svg viewBox="0 0 200 135" width="210" height="142" xmlns="http://www.w3.org/2000/svg">'
        . $arc(0,800,'#6f9b7f') . $arc(820,2000,'#c2a265') . $arc(2020,3000,'#bd6a60')
        . sprintf('<line x1="100" y1="110" x2="%.1f" y2="%.1f" stroke="#3b4653" stroke-width="4" stroke-linecap="round"/>',$nx,$ny)
        . '<circle cx="100" cy="110" r="6.5" fill="#3b4653"/>'
        . sprintf('<text x="100" y="80" text-anchor="middle" font-size="25" font-weight="800" fill="#b05249">%s</text>', str_replace('.',',',number_format($val/1000.0,1)))
        . '<text x="100" y="98" text-anchor="middle" font-size="11" fill="#737f8c">секунды</text>'
        . '<text x="14" y="128" font-size="9" fill="#5f8a6e">0,8 с норма</text>'
        . '<text x="150" y="128" font-size="9" fill="#b05249">медленно</text></svg>';
}

// Полоса num/den (например 28 из 30)
function sar_ratio($num, $den) {
    $den = max(1, (int)$den); $num = min($den, max(0,(int)$num));
    $w = 16; $g = 3; $cells = '';
    for ($i=0; $i<$den; $i++) {
        $c = $i < $num ? '#c2695f' : '#6f9b7f';
        $cells .= sprintf('<rect x="%d" y="0" width="%d" height="26" rx="3" fill="%s"/>', $i*($w+$g), $w, $c);
    }
    $vw = $den*($w+$g);
    return '<svg viewBox="0 0 '.$vw.' 26" width="100%" height="34" preserveAspectRatio="xMidYMid meet" xmlns="http://www.w3.org/2000/svg">'.$cells.'</svg>';
}

// Схема «один H1 против нескольких»
function sar_h1diag() {
    return '<svg viewBox="0 0 440 150" width="100%" xmlns="http://www.w3.org/2000/svg">'
      .'<rect x="4" y="8" width="200" height="134" rx="10" fill="#f7edeb" stroke="#e7cdc8"/>'
      .'<text x="104" y="28" text-anchor="middle" font-size="12" font-weight="700" fill="#b05249">Сейчас: несколько H1</text>'
      .'<rect x="24" y="42" width="110" height="18" rx="4" fill="#c2695f"/><text x="30" y="55" font-size="10" fill="#fff">H1 логотип</text>'
      .'<rect x="24" y="66" width="150" height="18" rx="4" fill="#c2695f"/><text x="30" y="79" font-size="10" fill="#fff">H1 название товара</text>'
      .'<rect x="24" y="90" width="130" height="18" rx="4" fill="#c2695f"/><text x="30" y="103" font-size="10" fill="#fff">H1 блок акций</text>'
      .'<text x="104" y="130" text-anchor="middle" font-size="10" fill="#8f423b">поисковик путается</text>'
      .'<rect x="236" y="8" width="200" height="134" rx="10" fill="#eef4ef" stroke="#d4e2d9"/>'
      .'<text x="336" y="28" text-anchor="middle" font-size="12" font-weight="700" fill="#5f8a6e">Правильно: один H1</text>'
      .'<rect x="256" y="42" width="160" height="20" rx="4" fill="#5f8a6e"/><text x="262" y="56" font-size="10" fill="#fff">H1 название товара</text>'
      .'<rect x="256" y="68" width="120" height="16" rx="4" fill="#aab2bd"/><text x="262" y="80" font-size="9" fill="#fff">H2 подзаголовок</text>'
      .'<rect x="256" y="90" width="140" height="16" rx="4" fill="#aab2bd"/><text x="262" y="102" font-size="9" fill="#fff">H2 подзаголовок</text>'
      .'<text x="336" y="130" text-anchor="middle" font-size="10" fill="#4e7a5f">тема страницы ясна</text></svg>';
}

// Инфографика для элемента
function sar_viz($it) {
    if (empty($it['viz'])) return '';
    $v = $it['viz'];
    if ($v['type'] === 'gauge') return '<div style="text-align:center;margin:6px 0">'.sar_gauge($v['val'],$v['target']).'</div>';
    if ($v['type'] === 'ratio') return '<div class="block">'.sar_ratio($v['num'],$v['den']).'</div>';
    return '';
}

// Специальные иллюстрации
function sar_special($it, $res) {
    $id = $it['id'];
    if ($id === 'slash') {
        $u = sar_esc(rtrim($res['startUrl'],'/')).'/catalog/tovar';
        return '<div class="badimg">'.$u.'<br>'.$u.'<b>/</b> &larr; тот же товар, два адреса</div>';
    }
    if ($id === 'title_len' || $id === 'no_title') {
        return '<div class="ba"><div class="cell bad"><div class="lab">Было</div>Станки</div>'
             . '<div class="cell good"><div class="lab">Лучше</div>Фрезерные центры MetalTec - купить в СПб | '.sar_esc($res['domain']).'</div></div>';
    }
    if ($id === 'multi_h1' || $id === 'no_h1') return '<div class="block">'.sar_h1diag().'</div>';
    return '';
}

// Карточка одной проблемы
function sar_card($it, $res, $critical) {
    $s = isset($it['simple']) ? $it['simple'] : null;
    $cnt = (isset($it['num']) && isset($it['den'])) ? ('<span class="cnt">'.(int)$it['num'].' из '.(int)$it['den'].' страниц</span>') : '';
    $h = '';
    if ($critical) {
        $h .= '<div class="crit-card"><span class="tag">Срочно</span><h3>'.sar_esc($it['title']).'</h3>';
    } else {
        $h .= '<div class="card"><h3>'.sar_esc($it['title']).' '.$cnt.'</h3>';
    }
    $h .= sar_viz($it);
    $h .= sar_special($it, $res);
    if ($s) {
        $h .= '<div class="block"><b>Что это значит.</b> '.sar_esc($s['means']).'</div>';
        $h .= '<div class="block"><b>Почему это важно.</b> '.sar_esc($s['why']).'</div>';
        $do = $s['do'];
    } else {
        $h .= '<div class="block">'.sar_esc($it['desc']).'</div>';
        $do = isset($it['fix']['desc']) ? $it['fix']['desc'] : '';
    }
    if ($do) $h .= '<div class="do"><b>Что сделать:</b> '.sar_esc($do).'</div>';
    $h .= '</div>';
    return $h;
}

function sar_ai_html($txt) {
    if (!$txt) return '';
    $out = ''; $ul = array();
    $flush = function() use (&$out,&$ul) {
        if ($ul) { $out .= '<ul>'; foreach ($ul as $x) $out .= '<li>'.sar_esc($x).'</li>'; $out .= '</ul>'; $ul = array(); }
    };
    foreach (explode("\n", $txt) as $raw) {
        $line = trim($raw);
        if ($line === '') { $flush(); continue; }
        if (mb_substr($line,0,2) === '- ' || mb_substr($line,0,2) === '* ') { $ul[] = trim(mb_substr($line,2)); continue; }
        $letters = preg_replace('/[^\p{L}]/u','',$line);
        $upper = preg_replace('/[^\p{Lu}]/u','',$line);
        if ($letters !== '' && mb_strlen($upper) >= mb_strlen($letters)*0.6 && mb_strlen($line) < 70) {
            $flush(); $out .= '<h3>'.sar_esc($line).'</h3>'; continue;
        }
        $flush(); $out .= '<p>'.sar_esc($line).'</p>';
    }
    $flush();
    return $out;
}

function site_audit_render_html($res, $brand) {
    $site = isset($res['site']) ? $res['site'] : array();
    $cross = isset($res['cross']) ? $res['cross'] : array();
    $all = array_merge($site, $cross);
    $crit = array_values(array_filter($all, function($i){ return $i['status']==='err'; }));
    $impr = array_values(array_filter($all, function($i){ return $i['status']==='warn'; }));

    $plat = (!empty($res['platform']['name'])) ? '<span class="pill">'.sar_esc($res['platform']['name']).'</span>' : '';
    $clientLogo = !empty($res['siteLogo']) ? '<img class="cllogo" src="'.sar_esc($res['siteLogo']).'" alt="'.sar_esc($res['domain']).'" onerror="this.style.display=\'none\'">' : '';
    $byline = !empty($brand['name']) ? '<div class="by">Подготовил: '.sar_esc($brand['name']).'</div>' : '';

    $CSS = file_get_contents(__DIR__ . '/site_report.css');

    $h = '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>SEO-аудит '.sar_esc($res['domain']).'</title><style>'.$CSS.'</style></head><body>'
       . '<div class="printbar"><button onclick="window.print()">Сохранить в PDF / печать</button></div>'
       . '<div class="wrap">';

    // Обложка
    $h .= '<div class="cover">'.$clientLogo.'<h1>SEO-аудит и план улучшений сайта</h1>'
        . '<div class="site">'.sar_esc($res['domain']).'</div>'.$plat
        . '<div class="date">Подготовлено '.date('d.m.Y').'</div>'.$byline.'</div>';

    $h .= '<div class="lead">Мы прошли по сайту как поисковый робот и собрали места, которые стоит улучшить, чтобы сайт выше показывался в Яндекс и Google и не терял покупателей. Ниже по-простому: что не так, почему это важно и что конкретно сделать.</div>';

    // Карта проблем
    $h .= '<div class="sum">'
        . '<div class="box crit"><div class="n">'.count($crit).'</div><div class="t">'.($crit?'критичных - решать в первую очередь':'критичных проблем нет').'</div></div>'
        . '<div class="box impr"><div class="n">'.count($impr).'</div><div class="t">улучшений - дадут рост позиций и заявок</div></div></div>';

    if ($crit) {
        $h .= '<h2 class="sec"><span class="dot" style="background:#b05249"></span>Критично исправить</h2>';
        foreach ($crit as $it) $h .= sar_card($it, $res, true);
    }
    if ($impr) {
        $h .= '<h2 class="sec"><span class="dot" style="background:#a07c45"></span>Рекомендуем улучшить</h2>';
        $h .= '<p class="sub">Не ломает сайт, но тормозит рост в поиске. Правки в основном разовые - в шаблоне сайта.</p>';
        foreach ($impr as $it) $h .= sar_card($it, $res, false);
    }

    if (!empty($res['aiReport'])) {
        $h .= '<h2 class="sec"><span class="dot" style="background:#46607a"></span>Сводный план</h2>';
        $h .= '<div class="card" style="border-left:4px solid #46607a"><div class="ai">'.sar_ai_html($res['aiReport']).'</div></div>';
    }

    $foot = !empty($brand['name']) ? ('<b>'.sar_esc($brand['name']).'</b>'.(!empty($brand['tagline'])?' - '.sar_esc($brand['tagline']):'')) : '';
    $h .= '<div class="foot">'.$foot.'</div></div></body></html>';
    return $h;
}
