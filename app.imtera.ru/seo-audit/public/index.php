<?php
// Лендинг SEO Audit AI - лид-магнит ИМТЕРА. Только первый экран.
// Живой аудит одной страницы через /api/audit.php.
// Конфиг грузим через app_config() (ищет config.php выше web-root), как и весь остальной код.
// На хосте app.imtera.ru корень — это вход в ЛК, а не лендинг (лендинг только на seo-audit-ai.ru).
$host = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
if (strpos($host, 'app.imtera.ru') !== false) {
    header('X-Robots-Tag: noindex, nofollow', true);
    header('Location: /app/');
    exit;
}

require_once __DIR__ . '/lib/db.php';
$cfg = app_config();

// Реальная статистика для строки доверия (без выдуманных цифр).
// Если БД недоступна или аудитов ещё нет - строку не показываем.
$stats = null;
try {
    $r = db()->query("SELECT COUNT(*) a, COUNT(DISTINCT domain) s, COALESCE(SUM(err_count+warn_count),0) i FROM audits")->fetch();
    if ($r && (int)$r['a'] > 0) {
        $stats = array('a' => (int)$r['a'], 's' => (int)$r['s'], 'i' => (int)$r['i']);
    }
} catch (Throwable $e) {
    $stats = null;
}

// Антибот: подписанный токен страницы + публичный ключ SmartCaptcha (если включена).
require_once __DIR__ . '/lib/security.php';
$pageToken = sec_page_token($cfg);
$captchaClient = isset($cfg['SMARTCAPTCHA_CLIENT']) ? $cfg['SMARTCAPTCHA_CLIENT'] : '';
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="index, follow">
<meta name="google-site-verification" content="0l2V_4ztSOD19MayHBo4l-XXM72sZUvmBSQ0-OjudZc">
<link rel="icon" type="image/png" sizes="32x32" href="/assets/favicon-32.png?v=2">
<link rel="apple-touch-icon" href="/assets/favicon-180.png?v=2">
<title>SEO и GEO аудит сайта онлайн - бесплатная проверка</title>
<meta name="description" content="Бесплатный SEO и GEO аудит сайта за 30 секунд: мета-теги, структура, Schema.org и готовность к AI-поиску. Без регистрации, с рекомендациями по исправлению.">
<link rel="alternate" hreflang="ru" href="https://seo-audit-ai.ru/">
<link rel="alternate" hreflang="x-default" href="https://seo-audit-ai.ru/">
<meta name="keywords" content="seo аудит, seo аудит сайта онлайн, бесплатный seo аудит, geo аудит, проверка сайта на ошибки, аудит под ai поиск, оптимизация под chatgpt">
<link rel="canonical" href="https://seo-audit-ai.ru/">
<meta property="og:type" content="website">
<meta property="og:site_name" content="SEO Audit AI">
<meta property="og:title" content="SEO и GEO аудит сайта онлайн бесплатно">
<meta property="og:description" content="Проверьте сайт под Яндекс, Google и AI-поиск за 30 секунд. Мета-теги, структура, Schema.org, готовность к ответам нейросетей и рекомендации по исправлению.">
<meta property="og:url" content="https://seo-audit-ai.ru/">
<meta property="og:image" content="https://seo-audit-ai.ru/assets/favicon-180.png?v=2">
<meta property="og:locale" content="ru_RU">
<meta name="twitter:card" content="summary">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
<link rel="stylesheet" href="/assets/styles.css?v=13">
<?php if ($captchaClient): ?><script src="https://smartcaptcha.yandexcloud.net/captcha.js?render=onload" defer></script><?php endif; ?>
<style>
/* Рабочая область сайта - 1200px (шапка, контент, подвал) */
.wrap{max-width:1200px}
.a-back{display:inline-block;color:var(--ink-soft);text-decoration:none;font-weight:600;font-size:14px;margin-bottom:14px;cursor:pointer}
.a-back:hover{color:var(--brand)}
/* Логотип Imtera в шапке */
.brand-logo{height:52px;width:auto;display:block}
@media(max-width:560px){.brand-logo{height:40px}}
/* Контурная кнопка «Обсудить» - без заливки */
.btn-outline{background:transparent;border:1.5px solid var(--line);color:var(--ink);border-radius:100px;padding:11px 22px}
.btn-outline:hover{border-color:var(--ink);background:rgba(255,255,255,.04)}
.btn-outline .arr{font-size:13px;opacity:.8}

/* Первый экран - центрированный герой */
.hero{padding-block:clamp(40px,8vh,88px) 56px;text-align:center;position:relative;overflow:hidden}
.hero-wave{position:absolute;right:-60px;top:-40px;width:min(720px,72%);opacity:.55;pointer-events:none;z-index:0}
@media(max-width:700px){.hero-wave{opacity:.3;top:-20px}}
.hero-in{max-width:760px;margin-inline:auto;position:relative;z-index:1}
.eyebrow{display:inline-flex;align-items:center;gap:9px;font-weight:700;font-size:13px;color:var(--ai);background:var(--ai-soft);padding:7px 14px;border-radius:100px}
.eyebrow .ver{font-style:normal;font-size:11px;font-weight:800;color:#fff;background:var(--ai);padding:2px 8px;border-radius:100px}
.dot{width:7px;height:7px;border-radius:50%;background:var(--ai);animation:pulse 1.8s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.35}}
.hero h1{font-size:clamp(34px,6vw,60px);font-weight:800;letter-spacing:-.025em;margin-top:22px;line-height:1.05}
.hero h1 .grad{background:linear-gradient(100deg,var(--brand),var(--ai) 70%);-webkit-background-clip:text;background-clip:text;color:transparent}
.hero .lead{font-size:clamp(16px,2.3vw,19px);color:var(--ink-soft);max-width:60ch;margin:18px auto 0;text-wrap:pretty}

/* Переключатель охвата */
.scan-tabs{display:inline-flex;gap:8px;margin-top:30px;background:var(--surface-2);border:1px solid var(--line);padding:5px;border-radius:14px}
.scan-tab{display:inline-flex;align-items:center;gap:8px;font:inherit;font-weight:700;font-size:14px;color:var(--ink-soft);
  background:transparent;border:0;border-radius:10px;padding:10px 18px;cursor:pointer;transition:.15s}
.scan-tab.active{background:linear-gradient(180deg,var(--brand),var(--brand-ink));color:#fff;box-shadow:0 8px 20px -10px var(--ring)}

/* Тумблер GEO */
.geo-row{display:flex;align-items:center;gap:14px;text-align:left;max-width:620px;margin:16px auto 0;
  background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:14px 18px;cursor:pointer}
.sw{position:relative;flex:none;width:46px;height:26px}
.sw input{position:absolute;opacity:0;width:0;height:0}
.sw .track{position:absolute;inset:0;border-radius:100px;background:var(--surface-2);border:1px solid var(--line);transition:.2s}
.sw .track::after{content:"";position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:var(--ink-soft);transition:.2s}
.sw input:checked + .track{background:var(--ai);border-color:var(--ai)}
.sw input:checked + .track::after{transform:translateX(20px);background:#fff}
.geo-txt b{display:block;font-size:14.5px;font-weight:800}
.geo-txt .nw{font-style:normal;font-size:10px;font-weight:800;color:#fff;background:var(--ai);padding:2px 7px;border-radius:100px;margin-left:7px;vertical-align:middle}
.geo-txt span{display:block;font-size:13px;color:var(--ink-soft);margin-top:2px}

/* Форма проверки */
.scan-wrap{max-width:620px;margin:16px auto 0}
.scan-wrap .checkform{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:12px;
  box-shadow:0 24px 60px -34px #000;gap:12px}
.scan-wrap .field{background:var(--surface-2)}
.scan-wrap .btn{padding-inline:26px}
/* Кнопка «Сканировать» неактивна, пока строка пустая */
#go:disabled{opacity:.5;cursor:not-allowed;filter:grayscale(.25)}
.hint{text-align:center}

/* Чипы выгод */
.chips{display:flex;justify-content:center;flex-wrap:wrap;gap:10px 22px;margin-top:22px;font-size:14px;font-weight:600;color:var(--ink-soft)}
.chip{display:inline-flex;align-items:center;gap:7px}
.chip svg{width:17px;height:17px;color:var(--ai)}

/* Строка статистики */
.stats{display:flex;justify-content:center;flex-wrap:wrap;gap:8px 16px;margin-top:22px;font-size:14px;color:var(--ink-soft)}
.stats b{color:var(--ink);font-weight:800}
.stats i{color:var(--line);font-style:normal}

.results-sec{padding-block:6px 48px}
/* Сообщение загрузки: по центру и ближе к строке ввода */
.scan-loading{text-align:center;color:var(--ink-soft);font-size:15px;margin-top:-30px}
footer{border-top:1px solid var(--line);padding-block:26px;color:var(--ink-soft);font-size:13.5px}
.notice.mini-cta{margin-top:14px}

/* Прогресс обхода */
.prog{height:7px;border-radius:100px;background:var(--surface-2);overflow:hidden;margin-top:10px}
.prog span{display:block;height:100%;background:linear-gradient(90deg,var(--brand),var(--ai));transition:width .2s}

/* Сводный отчёт по сайту */
.site-rep{text-align:left}
.site-head{display:flex;align-items:center;gap:18px;background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:20px}
.site-score{flex:none;width:74px;height:74px;border-radius:16px;display:grid;place-items:center;font-size:30px;font-weight:800;color:#fff}
.site-score.o{background:var(--good)}.site-score.w{background:var(--warn)}.site-score.e{background:var(--bad)}
.site-dom{font-weight:800;font-size:18px;word-break:break-all}
.site-sub{color:var(--ink-soft);font-size:13.5px;margin-top:4px}
.site-block{margin-top:16px;background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:16px 18px}
.site-bt{font-weight:800;font-size:13px;letter-spacing:.04em;text-transform:uppercase;color:var(--ink-soft);margin-bottom:10px}
.issue-row{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-top:1px solid var(--line);font-size:14.5px}
.issue-row:first-of-type{border-top:0}
.issue-row b{color:var(--warn);white-space:nowrap}
.pg-row{display:grid;grid-template-columns:48px 1fr auto;gap:12px;align-items:center;padding:8px 0;border-top:1px solid var(--line);font-size:13.5px}
.pg-row:first-of-type{border-top:0}
.pg-s{width:40px;height:40px;border-radius:10px;display:grid;place-items:center;font-weight:800;color:#fff;font-size:15px}
.pg-s.o{background:var(--good)}.pg-s.w{background:var(--warn)}.pg-s.e{background:var(--bad)}
.pg-u{color:var(--ink);text-decoration:none;word-break:break-all}
.pg-u:hover{color:var(--brand)}
.pg-i{color:var(--ink-soft);white-space:nowrap}

/* Богатый отчёт после аудита (прототип) */
.rep2{text-align:left}
.a-sum{display:flex;align-items:center;gap:26px;flex-wrap:wrap;background:linear-gradient(120deg,var(--surface),var(--surface-2));border:1px solid var(--line);border-radius:18px;padding:20px 26px}
.a-score{--v:0;position:relative;width:116px;height:116px;flex:none;border-radius:50%;background:conic-gradient(var(--sc,var(--good)) calc(var(--v)*1%),var(--surface-2) 0)}
.a-score::after{content:"";position:absolute;inset:10px;background:var(--surface);border-radius:50%}
.a-score b{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;flex-direction:column;font-size:33px;font-weight:800;z-index:1;line-height:1}
.a-score b small{font-size:12px;color:var(--ink-soft);font-weight:600}
.a-site{flex:1;min-width:220px}
.a-site h2{font-size:19px;margin:0}
.a-site h2 a{color:var(--ink);text-decoration:none;word-break:break-all}
.a-site h2 a:hover{color:var(--brand)}
.a-meta{color:var(--ink-soft);font-size:13px;margin-top:4px}
.a-chips{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
.a-chip{font-size:12.5px;font-weight:700;padding:7px 12px;border-radius:9px;background:rgba(40,192,122,.15);color:var(--good)}
.a-chip.e{background:rgba(240,104,91,.16);color:var(--bad)}
.a-chip.w{background:rgba(230,162,60,.16);color:var(--warn)}
.a-geo-wrap{flex:none;display:flex;gap:12px;align-items:stretch}
.a-geo{flex:none;min-width:200px;display:flex;flex-direction:column;justify-content:center;background:var(--surface);border:1px solid rgba(34,211,197,.32);border-radius:14px;padding:14px 16px}
.a-geo .t{font-size:12.5px;color:var(--ink-soft);display:flex;align-items:center;gap:7px}
.a-geo .v{font-size:15px;font-weight:800;margin:6px 0 9px;color:var(--ai)}
.a-geo-info{flex:none;min-width:230px;display:flex;flex-direction:column;justify-content:center;background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:14px 16px}
.a-geo-info b{display:block;font-size:11.5px;color:var(--ink-soft);font-weight:700;margin-bottom:7px}
.a-geo-info i{display:flex;justify-content:space-between;gap:10px;font-style:normal;font-size:11.5px;color:var(--ink-soft);font-weight:500;padding:3px 0}
.a-geo-info i em{font-style:normal;color:var(--ink);font-weight:700}
.a-step{margin:10px 0;font-size:13.5px;color:var(--ink-soft);font-weight:500}
.a-step b{color:var(--ink);font-weight:700}
#audDownload{background:transparent;border:1px solid rgba(255,255,255,.4);color:var(--ink)}
#audDownload:hover{border-color:var(--ai);color:var(--ai)}
.a-geo .bar{height:8px;border-radius:100px;background:var(--surface-2);overflow:hidden}
.a-geo .bar span{display:block;height:100%;background:linear-gradient(90deg,var(--ai),var(--brand))}
.a-tabs{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}
.a-tab{background:var(--surface-2);border:1px solid var(--line);color:var(--ink-soft);font:inherit;font-weight:700;font-size:14px;padding:11px 20px;border-radius:12px;cursor:pointer}
.a-tab.active{background:linear-gradient(100deg,var(--brand),var(--ai));color:#fff;border-color:transparent}
.a-work{display:grid;grid-template-columns:1.1fr .72fr 1.5fr;gap:14px;align-items:stretch}
@media(max-width:1100px){.a-work{grid-template-columns:1fr 1fr}.a-detail{grid-column:1/-1}}
@media(max-width:700px){.a-work{grid-template-columns:1fr}.a-detail{grid-column:auto}}
.a-panel{background:var(--surface);border:1px solid var(--line);border-radius:15px;overflow:hidden;min-width:0}
.a-panel>h3{font-size:14px;margin:0;padding:15px 18px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:8px}
.a-panel>h3 .r{margin-left:auto;font-size:12px;color:var(--ink-soft);font-weight:600}
.a-find{display:flex;align-items:center;gap:12px;padding:13px 16px;border-bottom:1px solid var(--line)}
.a-find:last-child{border-bottom:0}
.a-find .n{width:26px;height:26px;border-radius:50%;background:var(--ai-soft);color:var(--ai);display:grid;place-items:center;flex:none;font-weight:800;font-size:13px}
.a-find main{flex:1;min-width:0}
.a-find strong{display:block;font-size:13px;font-weight:600;line-height:1.4}
.a-cat{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:12px 16px;border-bottom:1px solid var(--line);cursor:pointer;font-size:13.5px;font-weight:700}
.a-cat:last-child{border-bottom:0}
.a-cat:hover,.a-cat.sel{background:var(--surface-2)}
.a-cat .b{font-size:12px;font-weight:800;border-radius:100px;padding:3px 10px;background:rgba(230,162,60,.18);color:var(--warn)}
.a-cat .b.e{background:rgba(240,104,91,.18);color:var(--bad)}
.a-cat .b.ok{background:rgba(40,192,122,.18);color:var(--good)}
.a-db{padding:18px}
.a-wb{font-size:12px;font-weight:800;color:var(--warn);text-transform:uppercase;letter-spacing:.02em}
.a-wb.e,.a-wb.cr{color:var(--bad)}
.a-wb.md{color:var(--warn)}
.a-wb.rc{color:var(--brand)}
.a-db h4{font-size:18px;margin:10px 0 8px;line-height:1.25}
.a-db p{font-size:13px;color:var(--ink-soft);line-height:1.55;margin:0}
.a-desc{font-size:14px;color:var(--ink-soft);line-height:1.6;margin:12px 0 54px}
.a-row{display:grid;grid-template-columns:170px 1fr;gap:16px;align-items:start;background:var(--surface-2);border:1px solid var(--line);border-radius:14px;padding:17px 20px;margin-bottom:12px}
.a-row-l{display:flex;align-items:center;gap:11px}
.a-row-l b{font-size:14.5px;font-weight:700;color:var(--ink)}
.a-row-r{font-size:13.5px;color:var(--ink-soft);line-height:1.55}
.a-ic{display:inline-grid;place-items:center;width:32px;height:32px;border-radius:9px;font-size:15px;flex:none}
.a-ic svg{width:17px;height:17px}
.a-ic.w{background:rgba(230,162,60,.16);color:var(--warn)}
.a-ic.ai{background:rgba(34,211,197,.16);color:var(--ai)}
/* Кнопки действий: во всю ширину, «Исправить» прижата справа */
.a-detail .a-acts{display:flex;gap:12px;margin-top:16px}
.a-detail .a-acts .btn{flex:1;justify-content:center;padding:11px 18px;font-size:13.5px}
.a-detail .a-acts #audNext{flex:0 1 auto;min-width:150px}
.a-fixbtn{margin-left:auto}
@media(max-width:560px){.a-row{grid-template-columns:1fr;gap:9px}}
.a-imp{background:rgba(230,162,60,.12);border:1px solid rgba(230,162,60,.3);border-radius:10px;padding:10px 12px;font-size:12.5px;color:var(--warn);margin-top:12px}
.a-cmp{display:grid;grid-template-columns:1fr 22px 1fr;align-items:stretch;gap:10px;margin:16px 0}
@media(max-width:560px){.a-cmp{grid-template-columns:1fr}.a-cmp .ar{display:none}}
.a-cmp article{border:1px solid var(--line);border-radius:12px;padding:12px;font-size:12.5px;line-height:1.5;overflow-wrap:anywhere}
.a-cmp article.to{border-color:rgba(34,211,197,.5);background:rgba(34,211,197,.06)}
.a-cmp small{display:block;color:var(--ink-soft);margin-bottom:7px}
.a-cmp .ar{display:grid;place-items:center;color:var(--ai);font-size:18px}
.a-cmp pre{margin:0;white-space:pre-wrap;font-family:"IBM Plex Mono",monospace;font-size:11.5px}
.a-reason{background:var(--surface-2);border:1px solid var(--line);border-radius:12px;padding:13px 14px;font-size:13px;color:var(--ink-soft);margin-bottom:14px}
.a-reason b{display:block;color:var(--ai);margin-bottom:5px}
.a-genbox{border:1px dashed var(--line);border-radius:12px;padding:18px;text-align:center;margin:16px 0}
.a-genr{display:flex;align-items:center;justify-content:center;min-height:64px}
.a-acts{display:flex;gap:10px;flex-wrap:wrap}
/* Модалка «Исправить всё» - сбор обращений */
.fm-ov{position:fixed;inset:0;z-index:200;background:rgba(6,10,18,.72);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;overflow:auto;padding:24px 16px}
.fm{position:relative;margin:auto;width:100%;max-width:880px;background:var(--surface);border:1px solid var(--line);border-radius:22px;padding:34px 38px;box-shadow:0 40px 100px -30px #000}
.fm-x{position:absolute;top:18px;right:20px;width:34px;height:34px;border-radius:50%;border:1px solid var(--line);background:var(--surface-2);color:var(--ink-soft);font-size:20px;line-height:1;cursor:pointer}
.fm-x:hover{color:var(--ink);border-color:var(--ai)}
.fm-grid{display:grid;grid-template-columns:1fr 290px;gap:34px}
.fm-h{font-size:28px;font-weight:800;color:var(--ink);line-height:1.15;padding-right:30px}
.fm-sub{font-size:14px;color:var(--ink-soft);margin:10px 0 20px;line-height:1.55}
.fm-stat{display:flex;align-items:center;gap:16px;flex-wrap:nowrap;border:1px solid var(--line);border-radius:16px;padding:16px 18px;background:var(--surface-2)}
.fm-dom{flex:none}
.fm-dom b{display:block;font-size:16px;font-weight:800;color:var(--ink);white-space:nowrap}
.fm-dom span{font-size:11.5px;color:var(--ink-soft);white-space:nowrap}
.fm-n{flex:none;border-left:1px solid var(--line);padding-left:16px}
.fm-n b{display:block;font-size:23px;font-weight:800;color:var(--ink);line-height:1.1}
.fm-n b.e{color:var(--bad)}.fm-n b.w{color:var(--warn)}
.fm-n span{font-size:11.5px;color:var(--ink-soft);white-space:nowrap}
.fm-wi{font-size:18px;font-weight:800;color:var(--ink);margin:22px 0 12px}
.fm-ul{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:11px}
.fm-ul li{display:flex;align-items:center;gap:12px;font-size:14.5px;color:var(--ink)}
.fm-ck{display:inline-grid;place-items:center;width:23px;height:23px;border-radius:50%;background:rgba(40,192,122,.18);color:var(--good);font-size:12px;font-weight:800;flex:none}
.fm-ul li em{font-style:normal;color:var(--ink-soft);font-size:13px}
.fm-side{border-left:1px solid var(--line);padding-left:30px;display:flex;flex-direction:column}
.fm-side-h{font-size:20px;font-weight:800;color:var(--ink);line-height:1.2;padding-right:34px}
.fm-side-s{font-size:13px;color:var(--ink-soft);line-height:1.6;margin:12px 0 20px}
.fm-side .btn{justify-content:flex-start;gap:11px;margin-bottom:12px;padding:14px 22px}
.btn-tg{background:#2aabee;color:#fff;border:0}
.btn-tg:hover{filter:brightness(1.07)}
/* Контурные CTA-кнопки в модалках - фон отличается от цветных иконок */
.fm-cta{background:var(--surface-2);border:1px solid var(--line);color:var(--ink)}
.fm-cta:hover{border-color:var(--ai);background:var(--surface)}
.fm-side .btn svg{width:18px;height:18px;flex:none}
.btn-ic{width:24px;height:24px;flex:none;border-radius:6px;overflow:hidden;display:inline-block;line-height:0}
.btn-ic img{width:125%;height:125%;margin:-12.5%;display:block}
/* Иконка скачивания в такой же скруглённой плашке, как у мессенджеров */
.dl-ic{width:24px;height:24px;flex:none;border-radius:6px;display:inline-grid;place-items:center;background:linear-gradient(135deg,var(--brand),var(--ai));color:#fff}
.dl-ic svg{width:15px;height:15px}
@media(max-width:720px){.fm{padding:26px 22px}.fm-grid{grid-template-columns:1fr;gap:24px}.fm-h{font-size:23px}.fm-side{border-left:0;border-top:1px solid var(--line);padding-left:0;padding-top:22px}.fm-stat{flex-wrap:wrap}}
/* Модалка «Скачать отчёт» */
.dm{max-width:720px}
.dm-main h3{font-size:30px;font-weight:800;color:var(--ink);margin:0 40px 0 0;line-height:1.15}
.dm-sub{font-size:14.5px;color:var(--ink-soft);line-height:1.55;margin:12px 0 22px}
.dm-feats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.dm-feat{font-size:12.5px;color:var(--ink-soft);line-height:1.4}
.dm-feat svg{width:26px;height:26px;color:var(--ai);margin-bottom:9px}
.dm-fmt{display:flex;align-items:center;gap:14px;flex-wrap:wrap;border:1px solid var(--line);border-radius:14px;padding:12px 16px;background:var(--surface-2);margin-bottom:22px}
.dm-fmt>span{font-size:13.5px;color:var(--ink-soft);font-weight:600}
.dm-opt{flex:1;min-width:180px;display:flex;align-items:center;gap:11px;border:1px solid var(--line);border-radius:11px;padding:12px 15px;cursor:pointer;font-size:14px;font-weight:600;color:var(--ink)}
.dm-opt.on{border-color:var(--ai);background:rgba(34,211,197,.08)}
.dm-opt .rd{width:18px;height:18px;border-radius:50%;border:2px solid var(--ink-soft);flex:none;display:grid;place-items:center}
.dm-opt.on .rd{border-color:var(--ai)}
.dm-opt.on .rd::after{content:"";width:8px;height:8px;border-radius:50%;background:var(--ai)}
.dm-acts{display:flex;justify-content:flex-end;gap:12px}
.dm-acts .btn{padding:14px 26px;font-size:14.5px}
.dm-acts .btn-dl{display:inline-flex;align-items:center;gap:9px}
.dm-acts .btn-dl svg{width:18px;height:18px}
@media(max-width:620px){.dm-main h3{font-size:24px}.dm-feats{grid-template-columns:repeat(2,1fr)}.dm-fmt{flex-direction:column;align-items:stretch}.dm-acts{justify-content:stretch}.dm-acts .btn{flex:1;justify-content:center}}
.a-plan .task{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;padding:14px 18px;border-bottom:1px solid var(--line);cursor:pointer}
.a-plan .task:last-child{border-bottom:0}
.a-plan .task:hover{background:var(--surface-2)}
.a-plan .task small{color:var(--ink-soft)}
.a-plan .task .pr{font-size:11px;font-weight:800;border-radius:100px;padding:4px 10px;white-space:nowrap}
.a-plan .task .pr.hi{background:rgba(240,104,91,.16);color:var(--bad)}
.a-plan .task .pr.md{background:rgba(230,162,60,.16);color:var(--warn)}
/* Выводы ИИ - короткие цветные строки */
.a-ins{display:flex;align-items:center;gap:10px;padding:11px 16px;border-bottom:1px solid var(--line);cursor:pointer}
.a-ins:last-child{border-bottom:0}
.a-ins:hover,.a-ins.sel{background:var(--surface-2)}
.a-ins .dot{width:9px;height:9px;border-radius:50%;flex:none}
.a-ins .dot.cr{background:var(--bad)}.a-ins .dot.md{background:var(--warn)}.a-ins .dot.rc{background:var(--brand)}
.a-ins .tx{flex:1;min-width:0;font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.a-ins .tg{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.03em;flex:none}
.a-ins .tg.cr{color:var(--bad)}.a-ins .tg.md{color:var(--warn)}.a-ins .tg.rc{color:var(--brand)}
/* Все страницы - таблица */
.a-pages .tablewrap{overflow:auto}
.a-pages table{width:100%;border-collapse:collapse;table-layout:fixed}
.a-pages td,.a-pages th{text-align:left;padding:13px 16px;border-bottom:1px solid var(--line);font-size:13px;vertical-align:middle}
.a-pages th:nth-child(2),.a-pages td:nth-child(2),.a-pages th:nth-child(3),.a-pages td:nth-child(3){width:130px}
.a-pages th{color:var(--ink-soft);font-weight:700;white-space:nowrap}
.a-pages tr:last-child td{border-bottom:0}
.a-pages td:first-child a{color:var(--brand);text-decoration:none;overflow-wrap:anywhere;word-break:normal}
.a-pages td:first-child a:hover{text-decoration:underline}
.pg-s2{display:inline-grid;place-items:center;width:36px;height:28px;border-radius:7px;color:#fff;font-weight:800;font-size:13px}
.pg-s2.o{background:var(--good)}.pg-s2.w{background:var(--warn)}.pg-s2.e{background:var(--bad)}
.a-pages tr.pg-click{cursor:pointer}
.a-pages tr.pg-click:hover{background:var(--surface-2)}
.a-pages tr.pg-trow{cursor:pointer}
.a-pages tr.pg-trow:hover{background:var(--surface-2)}
.a-pages th.pg-th{cursor:pointer;user-select:none}
.a-pages th.pg-th:hover{color:var(--ink)}
.a-pages th.pg-th.on{color:var(--ai)}
.a-pages .pg-go{color:var(--brand);font-weight:700;white-space:nowrap;text-align:right}

/* ── SEO/GEO контент-секции ───────────────────────────────── */
.sec{padding-block:clamp(44px,7vh,72px)}
.sec-head{max-width:760px;margin:0 auto 34px;text-align:center}
.sec-head h2{font-size:clamp(25px,3.6vw,36px);font-weight:800;letter-spacing:-.02em;line-height:1.1}
.sec-head p{color:var(--ink-soft);font-size:clamp(15px,2vw,17px);margin-top:14px;text-wrap:pretty}
.sec-text{max-width:860px;margin:0 auto;color:var(--ink-soft);font-size:16px;line-height:1.75;text-wrap:pretty}
.sec-kicker{display:inline-block;font-weight:800;font-size:12px;letter-spacing:.08em;text-transform:uppercase;color:var(--ai);background:var(--ai-soft);padding:6px 13px;border-radius:100px;margin-bottom:16px}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
@media(max-width:860px){.cards{grid-template-columns:repeat(2,1fr)}}
@media(max-width:560px){.cards{grid-template-columns:1fr}}
.card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:22px}
.card .ic{width:42px;height:42px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:21px;background:var(--surface-2);margin-bottom:14px}
.card.geo .ic{background:var(--ai-soft)}
.card h3{font-size:17px;font-weight:700;margin-bottom:7px}
.card p{color:var(--ink-soft);font-size:14.5px;line-height:1.55}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;counter-reset:st}
@media(max-width:700px){.steps{grid-template-columns:1fr}}
.step{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:24px;position:relative}
.step .n{width:36px;height:36px;border-radius:50%;background:linear-gradient(180deg,var(--brand),var(--brand-ink));color:#fff;font-weight:800;display:flex;align-items:center;justify-content:center;margin-bottom:14px}
.step h3{font-size:17px;font-weight:700;margin-bottom:6px}
.step p{color:var(--ink-soft);font-size:14.5px;line-height:1.55}
.why{display:flex;flex-wrap:wrap;gap:12px;max-width:820px;margin:0 auto;justify-content:center}
.why span{display:inline-flex;align-items:center;gap:9px;background:var(--surface);border:1px solid var(--line);border-radius:100px;padding:11px 18px;font-weight:600;font-size:14.5px}
.why span::before{content:"✓";color:var(--ai);font-weight:800}
.faq{max-width:820px;margin:0 auto;display:flex;flex-direction:column;gap:12px}
.faq details{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:4px 20px}
.faq summary{cursor:pointer;font-weight:700;font-size:16px;padding:16px 0;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:12px}
.faq summary::-webkit-details-marker{display:none}
.faq summary::after{content:"+";font-size:22px;color:var(--ink-soft);font-weight:400}
.faq details[open] summary::after{content:"−"}
.faq details p{color:var(--ink-soft);font-size:15px;line-height:1.6;padding:0 0 18px}
.cta-band{background:linear-gradient(120deg,var(--brand),var(--ai));border-radius:22px;padding:clamp(28px,5vw,48px);text-align:center;color:#fff}
.cta-band h2{font-size:clamp(23px,3.4vw,32px);font-weight:800;line-height:1.1}
.cta-band p{opacity:.92;margin:12px auto 22px;max-width:56ch;font-size:16px}
.cta-band .btn{background:#fff;color:var(--brand);border:0;font-weight:800}
.cta-band .btn:hover{opacity:.92}
.cap-note{color:var(--ink-soft);font-size:12.5px;opacity:.75}
.cap-note a{color:inherit}
</style>
<!-- Yandex.Metrika counter -->
<script type="text/javascript">
    (function(m,e,t,r,i,k,a){
        m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
    })(window, document,'script','https://mc.yandex.ru/metrika/tag.js?id=114103835', 'ym');

    ym(114103835, 'init', {ssr:true, webvisor:true, clickmap:true, ecommerce:"dataLayer", referrer: document.referrer, url: location.href, accurateTrackBounce:true, trackLinks:true});
</script>
<noscript><div><img src="https://mc.yandex.ru/watch/114103835" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
<!-- /Yandex.Metrika counter -->

<!-- Микроразметка для поисковиков и AI -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "Organization",
      "@id": "https://seo-audit-ai.ru/#org",
      "name": "ИМТЕРА",
      "url": "https://seo-audit-ai.ru/",
      "logo": "https://seo-audit-ai.ru/assets/favicon-180.png?v=2"
    },
    {
      "@type": "WebSite",
      "@id": "https://seo-audit-ai.ru/#website",
      "url": "https://seo-audit-ai.ru/",
      "name": "SEO Audit AI",
      "inLanguage": "ru-RU",
      "publisher": { "@id": "https://seo-audit-ai.ru/#org" }
    },
    {
      "@type": "BreadcrumbList",
      "itemListElement": [
        { "@type": "ListItem", "position": 1, "name": "Главная", "item": "https://seo-audit-ai.ru/" },
        { "@type": "ListItem", "position": 2, "name": "SEO и GEO аудит сайта", "item": "https://seo-audit-ai.ru/" }
      ]
    },
    {
      "@type": "WebApplication",
      "name": "SEO и GEO аудит сайта",
      "url": "https://seo-audit-ai.ru/",
      "applicationCategory": "BusinessApplication",
      "operatingSystem": "Any",
      "inLanguage": "ru-RU",
      "offers": { "@type": "Offer", "price": "0", "priceCurrency": "RUB" },
      "description": "Бесплатная проверка сайта под SEO (Яндекс, Google) и GEO (AI-поиск: ChatGPT, DeepSeek, Perplexity, Алиса AI) с рекомендациями по исправлению."
    },
    {
      "@type": "FAQPage",
      "mainEntity": [
        { "@type": "Question", "name": "Что проверяет SEO-аудит?", "acceptedAnswer": { "@type": "Answer", "text": "Мета-теги (Title, Description), заголовки H1-H3, микроразметку Schema.org, Open Graph, alt у изображений, технические параметры (viewport, charset, lang, canonical), robots.txt и sitemap.xml, скорость ответа и дубли страниц." } },
        { "@type": "Question", "name": "Что такое GEO-аудит?", "acceptedAnswer": { "@type": "Answer", "text": "GEO (Generative Engine Optimization) - проверка готовности сайта к AI-поисковикам: ChatGPT, Perplexity, Google AI Overview, Алиса AI. Анализируем структурированные данные, FAQ-разметку, E-E-A-T сигналы, семантику и блоки, удобные для цитирования нейросетями." } },
        { "@type": "Question", "name": "Нужна ли регистрация?", "acceptedAnswer": { "@type": "Answer", "text": "Нет. Проверка сайта бесплатная и без регистрации - введите адрес и получите отчёт за несколько секунд." } },
        { "@type": "Question", "name": "Чем проверка страницы отличается от сканирования сайта?", "acceptedAnswer": { "@type": "Answer", "text": "Проверка одной страницы анализирует конкретный URL. Сканирование всего сайта обходит страницы из sitemap.xml и показывает проблемы на уровне всего ресурса." } },
        { "@type": "Question", "name": "Как часто нужно проводить SEO-аудит?", "acceptedAnswer": { "@type": "Answer", "text": "После крупных изменений на сайте и далее раз в 1-3 месяца, чтобы вовремя находить новые технические ошибки и поддерживать позиции в поиске." } }
      ]
    }
  ]
}
</script>
</head>
<body>
<header class="top"><div class="wrap row">
  <a class="brand" href="/"><img src="/assets/logo-imtera.webp?v=2" alt="Imtera" class="brand-logo" width="120" height="40"></a>
  <nav class="nav">
    <a href="https://t.me/imtera_bot" target="_blank" rel="noopener" class="btn btn-outline">Обсудить <span class="arr">↗</span></a>
  </nav>
</div></header>

<main>
  <section class="hero wrap">
    <img class="hero-wave" src="/assets/wave.svg?v=1" alt="" aria-hidden="true">
    <div class="hero-in">
      <span class="eyebrow"><span class="dot"></span> SEO Audit AI <i class="ver">AI-движок</i></span>
      <h1>SEO и GEO аудит<br><span class="grad">вашего сайта</span></h1>
      <p class="lead">Комплексная проверка под Яндекс, Google и AI-системы. Смотрим мета-теги, структуру, разметку Schema.org и готовность контента к&nbsp;ответам&nbsp;нейросетей.</p>

      <!-- Выбор охвата временно скрыт: режим «весь сайт» на доработке (капча). Работает «одна страница». -->
      <div class="scan-tabs" role="tablist" style="display:none">
        <button class="scan-tab active" data-mode="page" type="button">Одна страница</button>
        <button class="scan-tab" data-mode="site" type="button">Весь сайт</button>
      </div>

      <label class="geo-row">
        <span class="sw"><input type="checkbox" id="geo" checked><span class="track"></span></span>
        <span class="geo-txt"><b>GEO-анализ<i class="nw">NEW</i></b><span>Готовность к ответам ChatGPT, DeepSeek, Алиса AI и Claude</span></span>
      </label>

      <div class="scan-wrap">
        <form class="checkform" id="f">
          <label class="field"><input id="url" class="mono" placeholder="https://site.ru/page" autocomplete="off"></label>
          <!-- honeypot: люди не видят и не заполняют -->
          <input type="text" id="hp" name="hp" tabindex="-1" autocomplete="off" aria-hidden="true"
                 style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;opacity:0">
          <button class="btn btn-primary" id="go" type="submit">Сканировать</button>
        </form>
        <!-- Якорь невидимой SmartCaptcha (плашка скрыта, уведомление - в подвале) -->
        <div id="captcha" style="display:none"></div>
      </div>

      <?php if ($stats): ?>
      <div class="stats">
        <span><b><?= number_format($stats['a'], 0, '', ' ') ?></b> аудитов</span><i>·</i>
        <span><b><?= number_format($stats['s'], 0, '', ' ') ?></b> сайтов</span><i>·</i>
        <span><b><?= number_format($stats['i'], 0, '', ' ') ?></b> проблем найдено</span>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Сюда рендерится отчёт после проверки -->
  <section class="wrap results-sec"><div id="result"></div></section>

  <!-- Что это -->
  <section class="sec wrap">
    <div class="sec-head">
      <span class="sec-kicker">SEO + GEO</span>
      <h2>Что такое SEO и GEO аудит сайта</h2>
    </div>
    <p class="sec-text">SEO-аудит это анализ технических и контентных факторов сайта для классических поисковиков Яндекс и Google: корректность мета-тегов Title и Description, иерархия заголовков H1-H3, микроразметка Schema.org, скорость ответа сервера, настройки индексации в robots.txt и sitemap.xml, отсутствие дублей и битых ссылок. GEO-аудит, или Generative Engine Optimization, это проверка готовности сайта к поисковикам нового поколения на основе нейросетей: ChatGPT, DeepSeek, Perplexity, Google AI Overview и Алиса AI. Такие системы отвечают пользователю готовым текстом и цитируют только те сайты, контент которых удобно разобрать. Поэтому для GEO важны структурированные данные, FAQ-разметка, сигналы экспертности E-E-A-T, семантические теги и самодостаточные абзацы. Наш бесплатный инструмент проверяет оба направления за один проход, показывает отдельную оценку по SEO и по GEO и даёт конкретные рекомендации по исправлению каждой найденной проблемы. Отчёт формируется автоматически за несколько секунд и подходит и владельцу сайта, и подрядчику по продвижению.</p>
  </section>

  <!-- Что проверяем -->
  <section class="sec wrap" id="features">
    <div class="sec-head">
      <h2>Что проверяет аудит</h2>
      <p>Более 40 факторов SEO и готовности к AI-поиску - за один проход, без регистрации.</p>
    </div>
    <div class="cards">
      <article class="card"><div class="ic">🏷</div><h3>Мета-теги</h3><p>Title, Description и их длина. От них зависит, как сайт выглядит в выдаче и его кликабельность.</p></article>
      <article class="card"><div class="ic">📝</div><h3>Структура заголовков</h3><p>Иерархия H1-H3. Правильная структура помогает поисковикам понять содержание страницы.</p></article>
      <article class="card"><div class="ic">🧩</div><h3>Разметка Schema.org</h3><p>JSON-LD структурированные данные для расширенных сниппетов: цена, рейтинг, хлебные крошки.</p></article>
      <article class="card"><div class="ic">🔗</div><h3>Open Graph</h3><p>og:title, og:description и og:image для корректного превью при репостах в соцсети и мессенджеры.</p></article>
      <article class="card"><div class="ic">🖼</div><h3>Alt у изображений</h3><p>Находим картинки без alt-текста - это важно для SEO, поиска по картинкам и доступности.</p></article>
      <article class="card"><div class="ic">⚙️</div><h3>Технические параметры</h3><p>viewport, charset, lang, canonical, robots.txt, sitemap.xml, редиректы, дубли и скорость ответа.</p></article>
    </div>
  </section>

  <!-- GEO -->
  <section class="sec wrap" id="geo-section">
    <div class="sec-head">
      <span class="sec-kicker">GEO-анализ</span>
      <h2>Готовность к AI-поиску</h2>
      <p>AI-поисковики анализируют контент иначе, чем классические системы. Проверяем, попадёт ли ваш сайт в ответы нейросетей.</p>
    </div>
    <div class="cards">
      <article class="card geo"><div class="ic">🤖</div><h3>Speakable и FAQ-разметка</h3><p>AI-системы охотно цитируют ответы из структурированных FAQ и Speakable-блоков.</p></article>
      <article class="card geo"><div class="ic">🎓</div><h3>E-E-A-T сигналы</h3><p>Автор, дата публикации, Organization Schema - нейросети больше доверяют контенту с авторством.</p></article>
      <article class="card geo"><div class="ic">📑</div><h3>Блоки для цитирования</h3><p>Самодостаточные абзацы 130-170 слов, которые AI удобно цитировать в ответах целиком.</p></article>
      <article class="card geo"><div class="ic">🏛</div><h3>Семантическая разметка</h3><p>HTML5-теги article, section, main, nav помогают AI понять структуру и смысл контента.</p></article>
      <article class="card geo"><div class="ic">🔎</div><h3>Доступ для AI-ботов</h3><p>Проверяем, не закрыты ли GPTBot, ClaudeBot и Perplexity в robots.txt.</p></article>
      <article class="card geo"><div class="ic">🌐</div><h3>Сканирование всего сайта</h3><p>Обход страниц из sitemap.xml - находим проблемы на уровне всего ресурса, а не одной страницы.</p></article>
    </div>
  </section>

  <!-- Как работает -->
  <section class="sec wrap">
    <div class="sec-head"><h2>Как это работает</h2></div>
    <div class="steps">
      <div class="step"><div class="n">1</div><h3>Введите адрес</h3><p>Укажите URL страницы или домен сайта. Включите GEO-анализ, если нужна проверка под AI-поиск.</p></div>
      <div class="step"><div class="n">2</div><h3>Дождитесь анализа</h3><p>Система проверит SEO и GEO параметры за 10-30 секунд - загружать ничего не нужно.</p></div>
      <div class="step"><div class="n">3</div><h3>Получите отчёт</h3><p>Оценка, список проблем с приоритетами и конкретные рекомендации по исправлению каждой.</p></div>
    </div>
  </section>

  <!-- Зачем -->
  <section class="sec wrap">
    <div class="sec-head"><h2>Зачем нужен аудит</h2></div>
    <div class="why">
      <span>Улучшить позиции в Яндекс и Google</span>
      <span>Попадать в ответы ChatGPT, DeepSeek и Алиса AI</span>
      <span>Увеличить органический трафик</span>
      <span>Подготовить сайт к AI-поиску</span>
      <span>Найти технические ошибки</span>
      <span>Улучшить структурированные данные</span>
    </div>
  </section>

  <!-- FAQ -->
  <section class="sec wrap" id="faq">
    <div class="sec-head"><h2>Частые вопросы</h2></div>
    <div class="faq">
      <details><summary>Что проверяет SEO-аудит?</summary><p>Мета-теги (Title, Description), заголовки H1-H3, микроразметку Schema.org, Open Graph, alt у изображений, технические параметры (viewport, charset, lang, canonical), robots.txt и sitemap.xml, скорость ответа и дубли страниц.</p></details>
      <details><summary>Что такое GEO-анализ?</summary><p>GEO (Generative Engine Optimization) - проверка готовности сайта к AI-поисковикам: ChatGPT, Perplexity, Google AI Overview, Алиса AI. Анализируем структурированные данные, FAQ-разметку, E-E-A-T сигналы, семантику и блоки, удобные для цитирования нейросетями.</p></details>
      <details><summary>Нужна ли регистрация?</summary><p>Нет. Проверка сайта бесплатная и без регистрации - введите адрес и получите отчёт за несколько секунд.</p></details>
      <details><summary>Чем проверка страницы отличается от сканирования сайта?</summary><p>Проверка одной страницы анализирует конкретный URL. Сканирование всего сайта обходит страницы из sitemap.xml и показывает проблемы на уровне всего ресурса.</p></details>
      <details><summary>Как часто нужно проводить SEO-аудит?</summary><p>После крупных изменений на сайте и далее раз в 1-3 месяца, чтобы вовремя находить новые технические ошибки и поддерживать позиции в поиске.</p></details>
    </div>
  </section>

  <!-- CTA агентства -->
  <section class="sec wrap">
    <div class="cta-band">
      <h2>Нужна помощь с SEO и GEO?</h2>
      <p>Команда ИМТЕРА проведёт полный аудит, устранит найденные ошибки и возьмёт продвижение под Яндекс, Google и AI-поиск под ключ.</p>
      <a class="btn" href="https://t.me/imtera_bot" target="_blank" rel="noopener">Обсудить проект ↗</a>
    </div>
  </section>
</main>

<footer><div class="wrap" style="display:flex;gap:16px;flex-wrap:wrap;justify-content:space-between;align-items:center">
  <div>© <?= date('Y') ?> ООО «ИМТЕРА» · ИНН 4345489100 · <a href="/privacy.html" style="color:inherit">Политика конфиденциальности</a></div>
  <?php if ($captchaClient): ?>
  <div class="cap-note">Защита от спама <a href="https://yandex.ru/legal/smartcaptcha_notice/" target="_blank" rel="noopener nofollow">Yandex SmartCaptcha</a></div>
  <?php endif; ?>
</div></footer>

<script src="/assets/report.js?v=6"></script>
<script>
// Живой аудит на лендинге: анонимная бесплатная проверка одной страницы.
(function(){
  var form=document.getElementById('f'), input=document.getElementById('url'),
      go=document.getElementById('go'), out=document.getElementById('result'),
      geo=document.getElementById('geo'),
      tabs=document.querySelectorAll('.scan-tab'), mode='page';
  window.SA.bindUrlField(input);
  // Кнопка «Сканировать» неактивна, пока поле пустое (цель и лид тогда не сработают)
  function syncGoDisabled(){ go.disabled = (input.value.trim()===''); }
  input.addEventListener('input', syncGoDisabled);
  syncGoDisabled();
  function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});}

  // ДЕМО-режим: мгновенные данные imtera.ru без реальных проверок.
  // Выключить перед продом: DEMO=false.
  var DEMO=false;
  function demoAudit(){
    out.innerHTML='<div class="muted">Демо imtera.ru…</div>';
    out.scrollIntoView({behavior:'smooth',block:'start'});
    fetch('/assets/demo_audit.json?v=7').then(function(r){return r.json();}).then(function(d){ renderAudit(out, d); out.scrollIntoView({behavior:'smooth',block:'start'}); });
  }
  function demoSite(){
    out.innerHTML='<div class="muted">Демо imtera.ru…</div>';
    out.scrollIntoView({behavior:'smooth',block:'start'});
    fetch('/assets/demo_site.json?v=7').then(function(r){return r.json();}).then(function(d){ renderAudit(out, d); out.scrollIntoView({behavior:'smooth',block:'start'}); });
  }
  // Сводная «шапка» таблицы страниц (без вкладок) - средний балл + счётчики
  function siteSummaryHead(domain, pages){
    var sum=0, prob=0; pages.forEach(function(p){ sum+=p.score||0; prob+=p.problems||0; });
    var avg=pages.length?Math.round(sum/pages.length):0;
    return '<div class="a-sum"><div class="a-score" style="--v:'+avg+';--sc:'+scoreColor(avg)+'"><b>'+avg+'<small>/100</small></b></div>'+
      '<div class="a-site"><h2>'+esc(domain)+'</h2><div class="a-meta">Проверено страниц: '+pages.length+' · Проблем найдено: '+prob+'</div></div></div>';
  }
  // Весь сайт: сначала таблица страниц, по клику - разбор страницы
  function showSite(domain, pages, resolve){
    function table(){
      var h='<div class="rep2">'+siteSummaryHead(domain, pages)+
        '<div class="a-panel a-pages" style="margin-top:18px"><h3>Проверенные страницы ('+pages.length+')</h3><div class="tablewrap"><table>'+
        '<thead><tr><th>Страница</th><th>Оценка</th><th>Проблемы</th><th></th></tr></thead><tbody>';
      pages.map(function(p,i){return {p:p,i:i};}).sort(function(a,b){return (a.p.score||0)-(b.p.score||0);}).forEach(function(o){
        var p=o.p, cls=(p.score>=80?'o':(p.score>=50?'w':'e'));
        h+='<tr class="pg-click" data-pi="'+o.i+'"><td><a href="'+esc(p.url)+'" target="_blank" rel="noopener" onclick="event.stopPropagation()">'+esc(p.url)+'</a></td>'+
           '<td><span class="pg-s2 '+cls+'">'+(p.score!=null?p.score:'—')+'</span></td>'+
           '<td>'+(p.problems!=null?p.problems:'—')+'</td><td class="pg-go">Разобрать →</td></tr>';
      });
      h+='</tbody></table></div></div></div>';
      out.innerHTML=h;
      out.querySelectorAll('.pg-click').forEach(function(tr){ tr.addEventListener('click',function(){ open(+tr.getAttribute('data-pi')); }); });
      out.scrollIntoView({behavior:'smooth',block:'start'});
    }
    function open(i){
      out.innerHTML='<div class="muted">Анализирую '+esc(pages[i].url)+'…</div>';
      out.scrollIntoView({behavior:'smooth',block:'start'});
      resolve(i, function(data){ renderAudit(out, data, table); out.scrollIntoView({behavior:'smooth',block:'start'}); });
    }
    table();
  }
  // Склейка результатов обхода в один «сайтовый» отчёт (3 панели как у страницы)
  function buildSiteAudit(domain, results){
    var ok=results.filter(function(r){return r && r.sections;});
    var sumE=0,sumW=0,sumO=0,sumScore=0, secMap={}, order=[];
    ok.forEach(function(r){
      sumE+=r.errCount||0; sumW+=r.warnCount||0; sumO+=r.okCount||0; sumScore+=r.score||0;
      (r.sections||[]).forEach(function(s){
        if(!secMap[s.id]){ secMap[s.id]={id:s.id,icon:s.icon||'',title:s.title,items:[],_k:{}}; order.push(s.id); }
        var S=secMap[s.id];
        (s.items||[]).forEach(function(it){
          if(it.status==='err'||it.status==='warn'||it.status==='info'){
            var key=it.id||it.title;
            if(!S._k[key]){ var c={}; for(var p in it) c[p]=it[p]; c.count=1; S._k[key]=c; S.items.push(c); }
            else S._k[key].count++;
          }
        });
      });
    });
    var sections=order.map(function(id){ var s=secMap[id]; delete s._k; return s; });
    var avg=ok.length?Math.round(sumScore/ok.length):0;
    var pages=ok.map(function(r){ return {url:r.url, score:r.score, problems:((r.errCount||0)+(r.warnCount||0))}; });
    return {domain:domain, score:avg, scanTime:ok.length+' страниц', statusCode:null,
            sections:sections, aggregate:{errCount:sumE,warnCount:sumW,okCount:sumO,ctx:{}},
            _pages:pages, _geoPct:null, _site:true};
  }

  // Переключатель охвата: одна страница vs весь сайт
  function switchTab(m){
    mode=m;
    tabs.forEach(function(x){x.classList.toggle('active', x.getAttribute('data-mode')===m);});
    if(m==='site'){
      input.placeholder='https://site.ru';
      go.textContent='Проверить весь сайт';
    } else {
      input.placeholder='https://site.ru/page';
      go.textContent='Сканировать';
    }
  }
  tabs.forEach(function(t){ t.addEventListener('click', function(){ switchTab(t.getAttribute('data-mode')); }); });

  // ── Обход сайта по sitemap.xml (анонимно, демо-крючок) ──
  function scanSite(domain){
    out.innerHTML='<div class="scan-loading">Ищу sitemap.xml и собираю страницы…</div>';
    out.scrollIntoView({behavior:'smooth',block:'start'});
    var sf=secFields();
    fetch('/api/sitemap_audit.php',{method:'POST',headers:{'Content-Type':'application/json'},
      body:JSON.stringify({action:'start',url:domain, t:sf.t, hp:sf.hp, cap:sf.cap})})
      .then(function(r){return r.json();})
      .then(function(d){
        if(!d || !d.ok){
          out.innerHTML='<div class="notice err">'+esc((d&&d.error)||'Не удалось начать обход сайта.')+
            '<div style="margin-top:10px"><button type="button" class="btn btn-ghost mini" id="toPage">Проверить одну страницу</button></div></div>';
          var tp=document.getElementById('toPage'); if(tp) tp.addEventListener('click',function(){switchTab('page');input.focus();});
          return;
        }
        runPages(d.domain, d.urls);
      })
      .catch(function(){ out.innerHTML='<div class="notice err">Ошибка сети, попробуйте ещё раз.</div>'; });
  }
  function runPages(domain, urls){
    var results=[], total=urls.length, i=0, sfp=secFields(); // токен страницы для постраничных запросов
    function tick(){
      out.innerHTML='<div class="notice">Проверяю страницы: '+i+' из '+total+'…'+
        '<div class="prog"><span style="width:'+Math.round(i/total*100)+'%"></span></div></div>';
    }
    function next(){
      if(i>=total){ renderAudit(out, buildSiteAudit(domain, results)); out.scrollIntoView({behavior:'smooth',block:'start'}); return; }
      tick();
      fetch('/api/sitemap_audit.php',{method:'POST',headers:{'Content-Type':'application/json'},
        body:JSON.stringify({action:'page',url:urls[i], t:sfp.t, hp:sfp.hp})})
        .then(function(r){return r.json();})
        .then(function(d){ if(d && d.ok) results.push(d); i++; next(); })
        .catch(function(){ i++; next(); });
    }
    next();
  }
  function renderSiteReport(domain, pages){
    if(!pages.length){ out.innerHTML='<div class="notice err">Не удалось проверить ни одной страницы сайта.</div>'; return; }
    var sum=0, err=0, warn=0, freq={};
    pages.forEach(function(p){
      sum+=p.score||0; err+=p.errCount||0; warn+=p.warnCount||0;
      (p.top||[]).forEach(function(t){ freq[t]=(freq[t]||0)+1; });
    });
    var avg=Math.round(sum/pages.length);
    var cls=function(s){return s>=80?'o':(s>=50?'w':'e');};
    var issues=Object.keys(freq).map(function(k){return {t:k,n:freq[k]};})
                 .sort(function(a,b){return b.n-a.n;}).slice(0,6);
    var h='<div class="site-rep">';
    h+='<div class="site-head"><div class="site-score '+cls(avg)+'">'+avg+'</div>'+
       '<div><div class="site-dom">'+esc(domain)+'</div>'+
       '<div class="site-sub">Проверено страниц: '+pages.length+' · Ошибок: '+err+' · Предупреждений: '+warn+'</div></div></div>';
    if(issues.length){
      h+='<div class="site-block"><div class="site-bt">Повторяющиеся проблемы</div>';
      issues.forEach(function(it){ h+='<div class="issue-row"><span>'+esc(it.t)+'</span><b>'+it.n+' из '+pages.length+'</b></div>'; });
      h+='</div>';
    }
    pages.sort(function(a,b){return (a.score||0)-(b.score||0);});
    h+='<div class="site-block"><div class="site-bt">Страницы по возрастанию оценки</div>';
    pages.forEach(function(p){
      h+='<div class="pg-row"><span class="pg-s '+cls(p.score||0)+'">'+(p.score!=null?p.score:'—')+'</span>'+
         '<a href="'+esc(p.url)+'" target="_blank" rel="noopener" class="pg-u">'+esc(p.url)+'</a>'+
         '<span class="pg-i">'+((p.errCount||0)+(p.warnCount||0))+' проблем</span></div>';
    });
    h+='</div>';
    h+='<div class="notice ok mini-cta">Команда ИМТЕРА устранит найденные ошибки на всех страницах и возьмёт продвижение сайта под ключ. <a class="btn btn-primary mini" href="'+CONTACT.tg+'" target="_blank" rel="noopener" style="margin-left:6px">Обсудить</a></div>';
    h+='</div>';
    out.innerHTML=h;
    out.scrollIntoView({behavior:'smooth',block:'start'});
  }

  // GEO переключили - перерисовываем отчёт (с AI-блоком или без)
  var A=null; // состояние богатого отчёта одной страницы
  geo.addEventListener('change', function(){ if(A) renderAudit(out, A.d); });

  // ── Богатый отчёт по одной странице (сводка + вкладки + панели) ──
  function scoreColor(s){ return s>=80?'var(--good)':(s>=50?'var(--warn)':'var(--bad)'); }
  function geoLabel(p){ var w=p>=80?'Высокая':(p>=50?'Средняя':'Низкая'); return w+' · '+p+'%'; }
  function aiLines(t){ if(!t) return []; return String(t).split(/\n+/).map(function(l){return l.replace(/^\s*\d+[.)]\s*/,'').trim();}).filter(Boolean).slice(0,5); }

  function renderAudit(container, d, onBack){
    var geoOff = geo && !geo.checked;
    var sections = (d.sections||[]).filter(function(s){ return !(geoOff && s.id==='ai_search'); });
    var findings=[];
    sections.forEach(function(s){ (s.items||[]).forEach(function(it){
      if(it.status==='err'||it.status==='warn'||it.status==='info'){
        findings.push({sec:s.title, secId:s.id, it:it, sev:(it.status==='err'?'cr':it.status==='warn'?'md':'rc')});
      }
    }); });
    var rank={cr:0,md:1,rc:2};
    findings.sort(function(a,b){ return rank[a.sev]-rank[b.sev]; });
    var isSite = !!d._pages;
    var geoPct;
    if(isSite){ geoPct = (typeof d._geoPct==='number' ? d._geoPct : null); }
    else { geoPct=null; (d.sections||[]).forEach(function(s){ if(s.id==='ai_search'){ var items=s.items||[]; var ok=items.filter(function(i){return i.status==='ok';}).length; geoPct=items.length?Math.round(ok/items.length*100):null; } }); }
    var ag=d.aggregate||{};
    var pages = isSite ? d._pages : [{url:d.url, score:d.score, problems:((ag.errCount||0)+(ag.warnCount||0))}];
    A={d:d, box:container, sections:sections, findings:findings, geoPct:(geoOff?null:geoPct), sel:(findings.length?0:-1), tab:'overview', isSite:isSite, pages:pages, gen:{}, onBack:onBack, lockH:0, detH:0, sortKey:'score', sortDir:1};
    audPaint();
  }
  function audDetail(){
    var f=A.findings[A.sel];
    if(!f){ return '<div class="a-db"><p>Критичных проблем на странице не найдено. Отличный результат.</p></div>'; }
    var it=f.it, fix=it.fix||{};
    var sevTxt = f.sev==='cr'?'Критично':(f.sev==='md'?'Средне':'Рекомендация');
    var h='<div class="a-db"><span class="a-wb '+f.sev+'">● '+sevTxt+' · '+esc(f.sec)+'</span>';
    h+='<h4>'+esc(it.title)+'</h4>';
    if(A.isSite && it.count) h+='<p class="muted" style="font-size:12px;margin:2px 0 0">Найдено на '+it.count+' страницах сайта</p>';
    if(it.desc) h+='<p class="a-desc">'+esc(it.desc)+'</p>';
    // Карточка «Влияние»
    if(it.impact) h+='<div class="a-row"><div class="a-row-l"><span class="a-ic w">⚡</span><b>Влияние</b></div>'+
      '<div class="a-row-r">'+esc(it.impact)+'</div></div>';
    // Карточка «Рекомендация»
    var rec = fix.desc || fix.title || '';
    if(rec) h+='<div class="a-row"><div class="a-row-l"><span class="a-ic ai">'+
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>'+
      '</span><b>Рекомендация</b></div><div class="a-row-r">'+esc(rec)+'</div></div>';
    h+='<div class="a-acts">';
    if(A.findings.length>1) h+='<button type="button" class="btn btn-ghost" id="audNext">Следующая →</button>';
    h+='<button type="button" class="btn btn-primary a-fixbtn" id="audFix">Исправить проблемы</button>';
    h+='</div></div>';
    return h;
  }
  function audOverview(){
    var d=A.d, h='<div class="a-work">';
    h+='<div class="a-panel"><h3>Выводы ИИ<span class="r">'+A.findings.length+'</span></h3>';
    if(A.findings.length){ A.findings.forEach(function(f,i){
      var lbl=f.sev==='cr'?'Критично':(f.sev==='md'?'Средне':'Рекоменд.');
      if(A.isSite && f.it.count) lbl+=' · '+f.it.count+' стр';
      h+='<div class="a-ins'+(i===A.sel?' sel':'')+'" data-find="'+i+'"><span class="dot '+f.sev+'"></span><span class="tx">'+esc(f.it.title)+'</span><span class="tg '+f.sev+'">'+lbl+'</span></div>';
    }); }
    else h+='<div class="a-db"><p>Проблем не найдено - отличный результат.</p></div>';
    h+='</div>';
    h+='<div class="a-panel"><h3>Состояние по разделам</h3>';
    A.sections.forEach(function(s){
      var items=s.items||[], e=items.filter(function(i){return i.status==='err';}).length, w=items.filter(function(i){return i.status==='warn';}).length;
      var badge=e?'<span class="b e">'+e+'</span>':(w?'<span class="b">'+w+'</span>':'<span class="b ok">✓</span>');
      h+='<div class="a-cat" data-sec="'+esc(s.id)+'"><span>'+esc(s.title)+'</span>'+badge+'</div>';
    });
    h+='</div>';
    h+='<div class="a-panel a-detail"'+(A.detH?' style="min-height:'+A.detH+'px"':'')+'><h3>Детали проблемы</h3>'+audDetail()+'</div></div>';
    return h;
  }
  function audPages(){
    // Сортировка по выбранному столбцу
    var k=A.sortKey, dir=A.sortDir;
    var rows=A.pages.slice().sort(function(a,b){
      var va, vb;
      if(k==='url'){ va=String(a.url||''); vb=String(b.url||''); return va.localeCompare(vb)*dir; }
      va=(k==='problems'?a.problems:a.score); vb=(k==='problems'?b.problems:b.score);
      return ((va||0)-(vb||0))*dir;
    });
    function th(key,label){ var ar=(k===key?(dir>0?' ↑':' ↓'):''); return '<th class="pg-th'+(k===key?' on':'')+'" data-sort="'+key+'">'+label+ar+'</th>'; }
    var h='<div class="a-panel a-pages"><h3>Проверенные страницы'+(A.isSite?' ('+A.pages.length+')':'')+'</h3><div class="tablewrap"><table>'+
      '<thead><tr>'+th('url','Страница')+th('score','Оценка')+th('problems','Проблемы')+'</tr></thead><tbody>';
    rows.forEach(function(p){
      var cls=(p.score>=80?'o':(p.score>=50?'w':'e'));
      h+='<tr class="pg-trow"><td><a href="'+esc(p.url)+'" target="_blank" rel="noopener">'+esc(p.url)+'</a></td>'+
         '<td><span class="pg-s2 '+cls+'">'+(p.score!=null?p.score:'—')+'</span></td>'+
         '<td>'+(p.problems!=null?p.problems:'—')+'</td></tr>';
    });
    h+='</tbody></table></div></div>';
    return h;
  }
  function audPaint(){
    var d=A.d, agg=d.aggregate||{}, box=A.box, sc=d.score;
    var h='<div class="rep2"'+(A.lockH?' style="min-height:'+A.lockH+'px"':'')+'>';
    if(A.onBack) h+='<a class="a-back" id="audBack">← К списку страниц</a>';
    h+='<div class="a-sum">';
    h+='<div class="a-score" style="--v:'+sc+';--sc:'+scoreColor(sc)+'"><b>'+sc+'<small>/100</small></b></div>';
    var dLink = d.url ? '<a href="'+esc(d.url)+'" target="_blank" rel="noopener">'+esc(d.domain)+' ↗</a>' : esc(d.domain);
    var dMeta = A.isSite ? ('Проверено страниц: '+A.pages.length) : ('Проверено за '+esc(d.scanTime||'')+(d.statusCode?' · HTTP '+d.statusCode:''));
    h+='<div class="a-site"><h2>'+dLink+'</h2>'+
       '<div class="a-meta">'+dMeta+'</div>'+
       '<div class="a-chips"><span class="a-chip e">'+(agg.errCount||0)+' ошибок</span>'+
       '<span class="a-chip w">'+(agg.warnCount||0)+' предупреждений</span>'+
       '<span class="a-chip">'+(agg.okCount||0)+' в норме</span></div></div>';
    if(A.geoPct!=null) h+='<div class="a-geo-wrap"><div class="a-geo"><div class="t">Готовность к AI-поиску</div>'+
      '<div class="v">'+geoLabel(A.geoPct)+'</div><div class="bar"><span style="width:'+A.geoPct+'%"></span></div></div>'+
      '<div class="a-geo-info"><b>Как считается показатель</b>'+
        '<i>Структура и разметка<em>40%</em></i>'+
        '<i>Доступность контента<em>30%</em></i>'+
        '<i>Смысловая релевантность<em>20%</em></i>'+
        '<i>Упоминание бренда и источники<em>10%</em></i>'+
      '</div></div>';
    h+='</div>';
    h+='<div class="a-tabs"><button type="button" class="a-tab'+(A.tab==='overview'?' active':'')+'" data-tab="overview">Обзор аудита</button>'+
       (A.onBack?'':'<button type="button" class="a-tab'+(A.tab==='pages'?' active':'')+'" data-tab="pages">Все страницы'+(A.isSite?' ('+A.pages.length+')':'')+'</button>')+
       '<button type="button" class="btn btn-ghost mini" id="audDownload" style="margin-left:auto">Скачать отчёт</button></div>';
    h+=(A.tab==='pages'?audPages():audOverview());
    h+='</div>';
    var _sy=window.pageYOffset; // зафиксировать прокрутку, чтобы страница не дёргалась
    box.innerHTML=h;
    window.scrollTo(0,_sy);
    box.querySelectorAll('.a-tab').forEach(function(b){ b.addEventListener('click',function(){
      var rep=box.querySelector('.rep2'); if(rep) A.lockH=rep.offsetHeight; // зафиксировать высоту, чтобы подвал не прыгал
      A.tab=b.getAttribute('data-tab'); audPaint();
    }); });
    // зафиксировать высоту блока деталей, чтобы при переключении ошибок он не прыгал
    function lockDet(){ var dt=box.querySelector('.a-detail'); if(dt) A.detH=Math.max(A.detH, dt.offsetHeight); }
    box.querySelectorAll('.a-cat').forEach(function(c){ c.addEventListener('click',function(){
      var sid=c.getAttribute('data-sec'), idx=-1;
      for(var i=0;i<A.findings.length;i++){ if(A.findings[i].secId===sid){ idx=i; break; } }
      lockDet(); A.sel=idx; A.tab='overview'; audPaint();
    }); });
    box.querySelectorAll('[data-find]').forEach(function(x){ x.addEventListener('click',function(){ lockDet(); A.sel=+x.getAttribute('data-find'); A.tab='overview'; audPaint(); }); });
    // Сортировка таблицы по клику на заголовок столбца
    box.querySelectorAll('.pg-th').forEach(function(t){ t.addEventListener('click',function(){
      var key=t.getAttribute('data-sort');
      if(A.sortKey===key) A.sortDir=-A.sortDir; else { A.sortKey=key; A.sortDir=(key==='url'?1:1); }
      audPaint();
    }); });
    // Клик по строке (кроме ссылки) открывает обзор аудита
    box.querySelectorAll('.pg-trow').forEach(function(r){ r.addEventListener('click',function(e){
      if(e.target.closest('a')) return;
      var rep=box.querySelector('.rep2'); if(rep) A.lockH=rep.offsetHeight;
      A.tab='overview'; audPaint();
    }); });
    var nb=box.querySelector('#audNext'); if(nb) nb.addEventListener('click',function(){ if(A.findings.length){ lockDet(); A.sel=(A.sel+1)%A.findings.length; audPaint(); } });
    var fb=box.querySelector('#audFix'); if(fb) fb.addEventListener('click',function(){ openFixModal(); });
    var bk=box.querySelector('#audBack'); if(bk) bk.addEventListener('click',function(){ if(A.onBack) A.onBack(); });
    // Заглушка: скачивание отчёта в PDF пока не подключено
    var dl=box.querySelector('#audDownload'); if(dl) dl.addEventListener('click',function(){ openDownloadModal(); });
  }

  // Контакты ИМТЕРА для призыва в модалке (заменить на реальные ссылки)
  var CONTACT={ max:'https://max.ru/id4345489100_1_bot', tg:'https://t.me/imtera_bot' };

  // Отправка цели в Яндекс.Метрику (счётчик лендинга). Идентификаторы целей
  // нужно завести в Метрике как JavaScript-событие с теми же именами.
  var YM_ID=114103835;
  function ymGoal(id){ try{ if(window.ym) ym(YM_ID,'reachGoal',id); }catch(e){} }

  // Антибот: токен страницы и ключ SmartCaptcha (с сервера)
  var PAGE_TOKEN=<?= json_encode($pageToken) ?>;
  var CAPTCHA_CLIENT=<?= json_encode($captchaClient) ?>;
  var capWidget=null, capToken='', capPendingSilent=false;
  var ICON_MAX='<span class="btn-ic"><img src="/assets/max.png?v=2" alt=""></span>';
  var ICON_TG='<span class="btn-ic"><img src="/assets/telegram.png?v=2" alt=""></span>';
  var ICON_DL='<span class="dl-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12M7 10l5 5 5-5M4 21h16"/></svg></span>';

  // Домен текущего аудита (для имени файла и шапки отчёта)
  function reportDomain(){ var url=A.isSite?(A.pages[0]&&A.pages[0].url):A.d.url; return url?String(url).replace(/^https?:\/\//,'').replace(/\/.*$/,''):'site'; }

  // Светлая печатная версия отчёта (HTML-строка) для PDF
  function buildReportHTML(){
    var dom=reportDomain(), d=A.d;
    var cE=0,cW=0,cI=0;
    A.sections.forEach(function(s){ (s.items||[]).forEach(function(it){ if(it.status==='err')cE++; else if(it.status==='warn')cW++; else if(it.status==='info')cI++; }); });
    var date=new Date().toLocaleDateString('ru-RU');
    var score=(d.score!=null?d.score:'—');
    var geo=(A.geoPct!=null?A.geoPct+'%':'не оценивалась');
    var col={cr:'#e0574f',md:'#d08a1f',rc:'#3f6aff'};
    var nm={cr:'Критично',md:'Средне',rc:'Рекомендация'};
    var h='';
    h+='<div style="display:flex;justify-content:space-between;align-items:flex-end;border-bottom:3px solid #3f6aff;padding-bottom:12px;margin-bottom:20px">'+
       '<div style="font-size:21px;font-weight:800;color:#3f6aff">Imtera · SEO &amp; GEO аудит сайта '+esc(dom)+'</div>'+
       '<div style="font-size:12px;color:#6b7690">'+date+'</div></div>';
    h+='<h1 style="font-size:22px;margin:0 0 4px">Отчёт по аудиту</h1>'+
       '<div style="font-size:14px;color:#3f6aff;font-weight:700;margin-bottom:16px">'+esc(dom)+(A.isSite?' · весь сайт ('+A.pages.length+' стр.)':'')+'</div>';
    h+='<table style="width:100%;border-collapse:collapse;margin-bottom:22px"><tr>'+
       cell('Итоговая оценка',score+' / 100')+cell('Готовность к AI-поиску',geo)+
       cell('Критичных',cE)+cell('Предупреждений',cW)+cell('Рекомендаций',cI)+'</tr></table>';
    function cell(t,v){ return '<td style="border:1px solid #e3e8f0;border-radius:8px;padding:10px 12px;text-align:center;vertical-align:top">'+
      '<div style="font-size:20px;font-weight:800">'+v+'</div><div style="font-size:11px;color:#6b7690">'+t+'</div></td>'; }
    h+='<h2 style="font-size:16px;margin:0 0 12px;border-bottom:1px solid #e3e8f0;padding-bottom:6px">Найденные проблемы и рекомендации</h2>';
    A.findings.forEach(function(f,i){
      var it=f.it, fix=it.fix||{}, rec=fix.desc||fix.title||'';
      h+='<div style="page-break-inside:avoid;border:1px solid #e3e8f0;border-radius:10px;padding:13px 15px;margin-bottom:11px">'+
         '<div style="font-size:11px;font-weight:800;text-transform:uppercase;color:'+col[f.sev]+'">'+(i+1)+'. '+nm[f.sev]+' · '+esc(f.sec)+(A.isSite&&it.count?' · '+it.count+' стр.':'')+'</div>'+
         '<div style="font-size:15px;font-weight:700;margin:4px 0 6px">'+esc(it.title)+'</div>'+
         (it.desc?'<div style="color:#44506b;margin-bottom:7px">'+esc(it.desc)+'</div>':'')+
         (it.impact?'<div style="margin-bottom:3px"><b>Влияние:</b> '+esc(it.impact)+'</div>':'')+
         (rec?'<div style="margin-bottom:10px"><b>Рекомендация:</b> '+esc(rec)+'</div>':'')+
         reportFixRow()+
         '</div>';
    });
    if(A.isSite && A.pages.length){
      h+='<h2 style="font-size:16px;margin:18px 0 10px;border-bottom:1px solid #e3e8f0;padding-bottom:6px;page-break-before:auto">Проверенные страницы</h2>'+
         '<table style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr>'+
         '<th style="text-align:left;padding:7px 8px;border-bottom:2px solid #e3e8f0">Страница</th>'+
         '<th style="text-align:left;padding:7px 8px;border-bottom:2px solid #e3e8f0;width:70px">Оценка</th>'+
         '<th style="text-align:left;padding:7px 8px;border-bottom:2px solid #e3e8f0;width:80px">Проблемы</th></tr></thead><tbody>';
      A.pages.slice().sort(function(a,b){return (a.score||0)-(b.score||0);}).forEach(function(p){
        h+='<tr><td style="padding:6px 8px;border-bottom:1px solid #eef1f6;word-break:break-all">'+esc(p.url)+'</td>'+
           '<td style="padding:6px 8px;border-bottom:1px solid #eef1f6">'+(p.score!=null?p.score:'—')+'</td>'+
           '<td style="padding:6px 8px;border-bottom:1px solid #eef1f6">'+(p.problems!=null?p.problems:'—')+'</td></tr>';
      });
      h+='</tbody></table>';
    }
    return h;
  }

  // Строка кнопок "Исправить ошибку" + MAX/Telegram для каждого блока отчёта.
  // В PDF это кликабельные ссылки на ботов.
  function reportFixRow(){
    var btn='display:inline-flex;align-items:center;gap:6px;text-decoration:none;border:1px solid #d7deec;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:700;color:#1a2540';
    var ic='width:16px;height:16px;border-radius:4px;display:block';
    return '<div style="display:flex;align-items:center;gap:9px;flex-wrap:wrap;padding-top:11px;border-top:1px solid #eef1f6">'+
      '<span style="font-size:12px;font-weight:700;color:#8a93a8">Исправить ошибку:</span>'+
      '<a href="'+CONTACT.max+'" style="'+btn+'"><img src="/assets/max.png?v=2" style="'+ic+'" alt="">MAX</a>'+
      '<a href="'+CONTACT.tg+'" style="'+btn+'"><img src="/assets/telegram.png?v=2" style="'+ic+'" alt="">Telegram</a>'+
      '</div>';
  }

  // Отдать PDF-отчёт через нативную печать браузера (надёжно, векторная кириллица)
  function downloadPdf(btn){
    // Печать отчёта через скрытый iframe: пользователю не показываем
    // промежуточную страницу, сразу открывается сохранение в PDF.
    var dom=reportDomain();
    // margin:0 на @page убирает браузерную шапку/подвал печати (дата, название, URL),
    // внутренний отступ делаем через padding body.
    var doc='<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Imtera SEO-GEO аудит '+esc(dom)+'</title>'+
      '<style>@page{size:A4;margin:0}html,body{margin:0;padding:0}'+
      'body{color:#1a2540;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.55;padding:12mm;-webkit-print-color-adjust:exact;print-color-adjust:exact}'+
      '</style></head><body>'+buildReportHTML()+'</body></html>';
    var f=document.createElement('iframe');
    f.setAttribute('aria-hidden','true');
    f.style.cssText='position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';
    document.body.appendChild(f);
    var done=false;
    function fire(){
      if(done) return; done=true;
      try{
        var w=f.contentWindow;
        w.focus();
        w.print();
      }catch(e){}
      // Убираем iframe после закрытия диалога печати
      setTimeout(function(){ try{ document.body.removeChild(f); }catch(e){} }, 60000);
      if(w){ w.onafterprint=function(){ try{ document.body.removeChild(f); }catch(e){} }; }
    }
    var d=f.contentWindow.document;
    d.open(); d.write(doc); d.close();
    // Ждём отрисовку контента внутри iframe, затем печать
    if(f.contentWindow.document.readyState==='complete'){ setTimeout(fire,350); }
    else { f.onload=function(){ setTimeout(fire,350); }; setTimeout(fire,900); }
  }

  function openFixModal(){
    ymGoal('fix_open');
    var url = A.isSite ? (A.pages[0]&&A.pages[0].url) : A.d.url;
    var dom = url ? String(url).replace(/^https?:\/\//,'').replace(/\/.*$/,'') : 'вашем сайте';
    // Реальные счётчики по всем разделам аудита
    var cE=0,cW=0,cI=0;
    A.sections.forEach(function(s){ (s.items||[]).forEach(function(it){
      if(it.status==='err') cE++; else if(it.status==='warn') cW++; else if(it.status==='info') cI++;
    }); });
    var total=cE+cW+cI;
    // Что исправим: выбранная проблема первой, затем остальные (до 4 строк + «и другие»)
    var order=[]; if(A.sel>=0) order.push(A.sel);
    A.findings.forEach(function(_,i){ if(i!==A.sel) order.push(i); });
    var show=order.slice(0,4), li='';
    show.forEach(function(idx){
      var f=A.findings[idx];
      li+='<li><i class="fm-ck">✓</i><span>'+esc(f.it.title)+(idx===A.sel?' <em>(текущая проблема)</em>':'')+'</span></li>';
    });
    if(total>show.length) li+='<li><i class="fm-ck">✓</i><span>И другие найденные замечания <em>(всего '+total+' '+plural(total,'задача','задачи','задач')+')</em></span></li>';
    var ov=document.createElement('div');
    ov.className='fm-ov';
    ov.innerHTML='<div class="fm"><button type="button" class="fm-x" id="fmX" aria-label="Закрыть">×</button>'+
      '<div class="fm-grid"><div class="fm-main">'+
        '<div class="fm-h">Исправим проблемы<br>на вашем сайте</div>'+
        '<div class="fm-sub">Устраним найденные ошибки, выполним все рекомендации и улучшим SEO и GEO показатели сайта.</div>'+
        '<div class="fm-stat"><div class="fm-dom"><b>'+esc(dom)+'</b><span>Найдено в аудите:</span></div>'+
          '<div class="fm-n"><b class="e">'+cE+'</b><span>'+plural(cE,'критичная','критичных','критичных')+'</span></div>'+
          '<div class="fm-n"><b class="w">'+cW+'</b><span>'+plural(cW,'предупреждение','предупреждения','предупреждений')+'</span></div>'+
          '<div class="fm-n"><b>'+cI+'</b><span>'+plural(cI,'рекомендация','рекомендации','рекомендаций')+'</span></div></div>'+
        '<div class="fm-wi">Что исправим</div><ul class="fm-ul">'+li+'</ul>'+
      '</div><div class="fm-side">'+
        '<div class="fm-side-h">Обсудим исправление и оптимальное решение</div>'+
        '<div class="fm-side-s">Напишите нам в MAX или Telegram. Изучим результаты аудита, согласуем объём работ, сроки и стоимость.</div>'+
        '<a class="btn fm-cta" href="'+CONTACT.max+'" target="_blank" rel="noopener" data-goal="fix_max">'+ICON_MAX+'Написать в MAX</a>'+
        '<a class="btn fm-cta" href="'+CONTACT.tg+'" target="_blank" rel="noopener" data-goal="fix_tg">'+ICON_TG+'Написать в Telegram</a>'+
      '</div></div></div>';
    document.body.appendChild(ov);
    document.documentElement.style.overflow='hidden';
    function close(){ ov.remove(); document.documentElement.style.overflow=''; document.removeEventListener('keydown',onKey); }
    function onKey(e){ if(e.key==='Escape') close(); }
    ov.addEventListener('click',function(e){ if(e.target===ov) close(); });
    ov.querySelector('#fmX').addEventListener('click',close);
    ov.querySelector('[data-goal="fix_max"]').addEventListener('click',function(){ ymGoal('fix_max'); });
    ov.querySelector('[data-goal="fix_tg"]').addEventListener('click',function(){ ymGoal('fix_tg'); });
    document.addEventListener('keydown',onKey);
  }

  // Модалка «Скачать отчёт» - та же компоновка, что «Исправить проблемы», доставка в мессенджер
  function openDownloadModal(){
    ymGoal('download_open');
    var url = A.isSite ? (A.pages[0]&&A.pages[0].url) : A.d.url;
    var dom = url ? String(url).replace(/^https?:\/\//,'').replace(/\/.*$/,'') : 'вашем сайте';
    var cE=0,cW=0,cI=0;
    A.sections.forEach(function(s){ (s.items||[]).forEach(function(it){
      if(it.status==='err') cE++; else if(it.status==='warn') cW++; else if(it.status==='info') cI++;
    }); });
    var feats=['Все найденные ошибки и предупреждения','Рекомендации по исправлению каждой проблемы','Приоритеты и влияние на SEO и AI-поиск','Готовый список задач для вашего подрядчика'];
    var li=''; feats.forEach(function(f){ li+='<li><i class="fm-ck">✓</i><span>'+f+'</span></li>'; });
    var ov=document.createElement('div');
    ov.className='fm-ov';
    ov.innerHTML='<div class="fm"><button type="button" class="fm-x" id="fmX" aria-label="Закрыть">×</button>'+
      '<div class="fm-grid"><div class="fm-main">'+
        '<div class="fm-h">Скачать отчёт по аудиту</div>'+
        '<div class="fm-sub">Пришлём полный отчёт с найденными проблемами, рекомендациями и приоритетами по исправлению.</div>'+
        '<div class="fm-stat"><div class="fm-dom"><b>'+esc(dom)+'</b><span>Найдено в аудите:</span></div>'+
          '<div class="fm-n"><b class="e">'+cE+'</b><span>'+plural(cE,'критичная','критичных','критичных')+'</span></div>'+
          '<div class="fm-n"><b class="w">'+cW+'</b><span>'+plural(cW,'предупреждение','предупреждения','предупреждений')+'</span></div>'+
          '<div class="fm-n"><b>'+cI+'</b><span>'+plural(cI,'рекомендация','рекомендации','рекомендаций')+'</span></div></div>'+
        '<div class="fm-wi">Что в отчёте</div><ul class="fm-ul">'+li+'</ul>'+
      '</div><div class="fm-side">'+
        '<div class="fm-side-h">Получите отчёт</div>'+
        '<div class="fm-side-s">Скачайте PDF или пришлём отчёт в удобный мессенджер.</div>'+
        '<button type="button" class="btn fm-cta fm-dl" id="dmPdf">'+ICON_DL+'Скачать PDF</button>'+
        '<a class="btn fm-cta" href="'+CONTACT.max+'" target="_blank" rel="noopener" data-goal="download_max">'+ICON_MAX+'Получить в MAX</a>'+
        '<a class="btn fm-cta" href="'+CONTACT.tg+'" target="_blank" rel="noopener" data-goal="download_tg">'+ICON_TG+'Получить в Telegram</a>'+
      '</div></div></div>';
    document.body.appendChild(ov);
    document.documentElement.style.overflow='hidden';
    function close(){ ov.remove(); document.documentElement.style.overflow=''; document.removeEventListener('keydown',onKey); }
    function onKey(e){ if(e.key==='Escape') close(); }
    ov.addEventListener('click',function(e){ if(e.target===ov) close(); });
    ov.querySelector('#fmX').addEventListener('click',close);
    ov.querySelector('#dmPdf').addEventListener('click',function(){ ymGoal('download_pdf'); downloadPdf(this); });
    ov.querySelector('[data-goal="download_max"]').addEventListener('click',function(){ ymGoal('download_max'); });
    ov.querySelector('[data-goal="download_tg"]').addEventListener('click',function(){ ymGoal('download_tg'); });
    document.addEventListener('keydown',onKey);
  }

  // Склонение русского числительного
  function plural(n,one,few,many){
    var m10=n%10, m100=n%100;
    if(m10===1&&m100!==11) return one;
    if(m10>=2&&m10<=4&&(m100<10||m100>=20)) return few;
    return many;
  }

  // Поля антибота в теле запроса: токен страницы, honeypot, токен капчи
  function secFields(){
    var hp=document.getElementById('hp');
    return { t:PAGE_TOKEN, hp:hp?hp.value:'', cap:capToken };
  }

  // Отправка лида в Б24: по введённому адресу сервер спарсит сайт (телефон/почта)
  // и заведёт лид. Fire-and-forget, не блокирует показ отчёта.
  function sendLead(raw){
    var u=window.SA.normUrl(raw);
    if(!u) return;
    var utm={}; try{
      var q=new URLSearchParams(location.search);
      ['utm_source','utm_medium','utm_campaign','utm_content','utm_term'].forEach(function(k){ if(q.get(k)) utm[k]=q.get(k); });
    }catch(e){}
    var sf=secFields();
    try{
      fetch('/api/lead.php',{method:'POST',headers:{'Content-Type':'application/json'},
        credentials:'omit',keepalive:true,body:JSON.stringify({url:u, utm:utm, t:sf.t, hp:sf.hp, cap:sf.cap})});
    }catch(e){}
  }

  // Основной прогон. silent=true при открытии по ссылке из лида (менеджер смотрит
  // отчёт): не шлём лид и не дёргаем капчу.
  function runCheck(silent){
    var url=window.SA.normUrl(input.value);
    // Пустая/невалидная строка — ничего не делаем: ни цели, ни лида, ни прогона.
    if(!url){ if(!silent && input){ input.focus(); } return; }

    if(!silent){ ymGoal('check_submit'); sendLead(input.value); }

    // ДЕМО: мгновенно показываем захардкоженные данные imtera.ru
    if(DEMO){ if(mode==='site'){ demoSite(); } else { demoAudit(); } return; }

    // Весь сайт - обход по sitemap.xml
    if(mode==='site'){ scanSite(url); return; }

    var sf=secFields();
    go.disabled=true; var old=go.textContent; go.innerHTML='<span class="spinner"></span> Анализирую…';
    out.innerHTML='<div class="scan-loading">Загружаю страницу и проверяю по 40+ факторам, это занимает 10–30 секунд…</div>';
    fetch('/api/audit.php',{method:'POST',headers:{'Content-Type':'application/json'},credentials:'omit',
      body:JSON.stringify({url:url, lead:true, t:sf.t, hp:sf.hp, cap:sf.cap})})
      .then(function(r){return r.json().then(function(d){return {status:r.status,d:d};});})
      .then(function(res){
        go.disabled=false; go.textContent=old;
        if(res.status===429 || (res.d && res.d.limit)){
          out.innerHTML='<div class="notice err">'+ (res.d.error||'Лимит бесплатных проверок на сегодня исчерпан. Попробуйте завтра.') +
            '<div style="margin-top:10px"><a class="btn btn-primary mini" href="'+CONTACT.max+'" target="_blank" rel="noopener">Написать в MAX</a></div></div>';
          return;
        }
        if(res.d && res.d.ok){
          renderAudit(out, res.d);
        } else {
          out.innerHTML='<div class="notice err">'+esc((res.d&&res.d.error)||'Не удалось проверить страницу.')+
            ((res.d&&res.d.hint)?'<div class="muted" style="margin-top:8px">'+esc(res.d.hint)+'</div>':'')+'</div>';
        }
        out.scrollIntoView({behavior:'smooth',block:'start'});
      })
      .catch(function(){ go.disabled=false; go.textContent=old; out.innerHTML='<div class="notice err">Ошибка сети, попробуйте ещё раз.</div>'; });
  }

  // Невидимая SmartCaptcha: при submit запрашиваем токен, в колбэке прогоняем проверку.
  // Для хороших посетителей проходит молча; при подозрении Яндекс показывает задание.
  function capCallback(tok){ capToken=tok; runCheck(capPendingSilent); }
  function capInit(){
    if(!CAPTCHA_CLIENT || !window.smartCaptcha || capWidget!==null) return;
    try{ capWidget=window.smartCaptcha.render('captcha',{sitekey:CAPTCHA_CLIENT, invisible:true, hideShield:true, callback:capCallback}); }catch(e){}
  }
  if(CAPTCHA_CLIENT){ var capT=setInterval(function(){ if(window.smartCaptcha){ clearInterval(capT); capInit(); } }, 200); setTimeout(function(){ clearInterval(capT); }, 8000); }

  // Капча обязательна (если включена): ждём готовности виджета и прогоняем через неё.
  function capRunWhenReady(tries){
    if(window.smartCaptcha && capWidget===null) capInit();
    if(capWidget!==null){ capToken=''; try{ window.smartCaptcha.execute(capWidget); }catch(e){ runCheck(false); } return; }
    if(tries>0){ setTimeout(function(){ capRunWhenReady(tries-1); }, 250); return; }
    out.innerHTML='<div class="notice err">Не удалось загрузить защиту от ботов. Отключите блокировщик рекламы и обновите страницу.</div>';
    out.scrollIntoView({behavior:'smooth',block:'start'});
  }

  form.addEventListener('submit', function(e){
    e.preventDefault();
    // Пустая строка — не запускаем ни капчу, ни прогон, ни цель/лид.
    if(input.value.trim()===''){ input.focus(); return; }
    capPendingSilent=false; // обычная проверка с лендинга: с лидом
    if(CAPTCHA_CLIENT){ capRunWhenReady(16); return; } // ~4 сек ожидания виджета
    runCheck(false); // капча выключена - работаем без неё
  });

  // Открытие по ссылке из лида: ?u=домен (или ?a=id) → показать УЖЕ сделанный аудит
  // из кэша, без повторного обхода. Если в кэше нет - прогоняем тихо, без лида.
  (function autoRun(){
    try{
      var q=new URLSearchParams(location.search);
      var u=q.get('u')||q.get('url'), aid=q.get('a');
      if(!u && !aid) return;
      if(u) input.value=u;
      function runFresh(){ capPendingSilent=true; if(CAPTCHA_CLIENT){ capRunWhenReady(16); } else { runCheck(true); } }
      var qs = aid ? ('id='+encodeURIComponent(aid)) : ('domain='+encodeURIComponent(u));
      out.innerHTML='<div class="scan-loading">Открываю сохранённый аудит…</div>';
      fetch('/api/audit_get.php?'+qs).then(function(r){return r.json();}).then(function(d){
        if(d && d.ok){ renderAudit(out, d); out.scrollIntoView({behavior:'smooth',block:'start'}); }
        else { runFresh(); }
      }).catch(runFresh);
    }catch(e){}
  })();
})();
</script>
</body>
</html>
