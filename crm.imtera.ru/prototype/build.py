#!/usr/bin/env python3
# Основной прототип DailyGrow. Всё в одной папке Prototype/.
# Собирает ДВА артефакта рядом с собой:
#   prototype_cabinet.html — только личный кабинет (внутренний кусок);
#   prototype.html         — ОБЪЕДИНЁННЫЙ прототип: сайт-виджет + кабинет в одном файле,
#                            сверху тумблер Сайт/Личный кабинет, две изолированные iframe (srcdoc).
# Входной файл сайта-виджета: prototype_client_pc.html
# Запуск: cd Prototype && python build.py
import os, json

OUT = "cabinet.html"
SITE = "prototype_client_pc.html"
COMBINED = "index.html"
HEAD = "src/00-head.html"
# порядок как в общей сборке, но только нужные модули
MODULES = [
    "01-markup.html",        # оболочка приложения + панели (лишние скрываем в boot)
    "10-core.js",            # навигация go(), модалка записи, openBuilder/closeBuilder
    "20-records-card.js",    # ВИДЖЕТ ЗАПИСИ (openBookWidget), оплаты, роли, дровер записи
    "30-journal-clients.js", # расписание + общая база клиентов/сотрудников
    "40-cards-drawers.js",   # дроверы клиента и сотрудника
    "50-fill.js",            # наполнение (замыкает общую IIFE 30+40+50; заполняет Интеграции)
    "80-integrations.js",    # подключения и каналы (интеграции для рассылок)
    "90-records-subtabs.js", # подвкладки Записей (Расписание/Клиенты/Команда/Услуги)
]

# boot: вынесен в отдельные модули src/99-sv-*.js (правим их, а не этот сборщик).
#   99-sv-boot.js — вход в кабинет, скрытие навигации, Настройки, restructure(), левое подменю, виджет;
#   99-sv-mail.js — раздел «Рассылки»: список, предпросмотр, редактор, подтверждение отправки.
BOOT_SRC = ["99-sv-boot.js", "99-sv-mail.js", "99-sv-bill.js", "zz-sunvolley.js"]

with open(HEAD, "rb") as f:
    head = f.read()

parts = []
for name in MODULES:
    with open(os.path.join("src", name), "rb") as f:
        parts.append(f.read())
body = b"\n".join(parts)

# собрать boot-обёртку из вынесенных модулей
boot_inner = b"\n".join(
    open(os.path.join("src", n), "rb").read() for n in BOOT_SRC
)
BOOT = (
    "<script>\n/* boot: урезаем кабинет под клиента */\n(function(){\n".encode("utf-8")
    + boot_inner
    + "\n  setTimeout(restructure,60);\n})();\n</script>".encode("utf-8")
)

doc = (b'<!doctype html><html lang="ru"><head><meta charset="utf-8">'
       b'<meta name="viewport" content="width=device-width,initial-scale=1">\n'
       + head
       + b'\n</head><body>\n'
       + body
       + b'\n'
       + BOOT
       + b'\n</body></html>\n')

_outdir = os.path.dirname(OUT)
if _outdir:
    os.makedirs(_outdir, exist_ok=True)
with open(OUT, "wb") as f:
    f.write(doc)
print(f"собрано: {OUT}  ({len(doc)} байт)")

# ---- раздел «Отзывы»: отдельное приложение из манифеста (страница = свой файл) ----
REV_DIR = "src/reviews"
REV_OUT = "prototype_reviews.html"
ICONS = {
    "star": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15 9 22 9.3 17 14 18.5 21 12 17.3 5.5 21 7 14 2 9.3 9 9"/></svg>',
    "map":  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>',
    "card": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
    "mail": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><polyline points="3 7 12 13 21 7"/></svg>',
    "widget": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><path d="M17.5 14v7M14 17.5h7"/></svg>',
    "chat": '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5 8.6 8.6 0 0 1-4-1L3 20l1-5a8.4 8.4 0 0 1-1-4 8.5 8.5 0 0 1 17 0z"/></svg>',
}

def _read(path):
    with open(path, encoding="utf-8") as f:
        return f.read()

def sec_file(sid):
    return "prototype_%s.html" % sid

def build_reviews():
    """Каждый РАЗДЕЛ собирается в свой файл. Вверху — выпадающий список разделов (в иерархии по group),
    выбор раздела = переход в другой файл; страницы раздела — в левом меню. Возвращает файл раздела по умолчанию."""
    man = json.loads(_read("manifest.json"))
    design = _read(os.path.join(REV_DIR, "design.css"))
    core = _read(os.path.join(REV_DIR, "core.js"))
    data = _read(os.path.join(REV_DIR, "data.js"))
    shell = _read(os.path.join(REV_DIR, "shell.html"))

    pages_by_section = {}
    for p in man["pages"]:
        pages_by_section.setdefault(p["section"], []).append(p)

    # выпадающий список разделов с группами (иерархия), текущий раздел — selected
    group_order, groups = [], {}
    for s in man["sections"]:
        g = s.get("group", "Разделы")
        groups.setdefault(g, []).append(s)
        if g not in group_order:
            group_order.append(g)
    def select_html(current):
        out = ['<select id="sec-select">']
        for g in group_order:
            out.append('<optgroup label="%s">' % g)
            for s in groups[g]:
                sel = " selected" if s["id"] == current else ""
                target = s.get("file", sec_file(s["id"]))
                out.append('<option value="%s"%s>%s</option>' % (target, sel, s["title"]))
            out.append('</optgroup>')
        out.append('</select>')
        return "".join(out)

    def page_inner(p):
        hp = os.path.join(REV_DIR, "pages", p["id"] + ".html")
        if os.path.exists(hp):
            return _read(hp)
        return ('<div class="page-head"><div><div class="page-title">%s</div>'
                '<div class="page-sub">Раздел в разработке</div></div></div>'
                '<div class="card stub"><div class="big">%s</div>'
                '<div>Страница появится в следующем билде прототипа.</div></div>'
                % (p["title"], p["title"]))

    own = [s for s in man["sections"] if not s.get("file")]  # разделы, которые реально собираем в файл
    default_file = sec_file(own[0]["id"])
    for s in man["sections"]:
        if s.get("file"):      # внешний раздел (напр. кабинет) — только пункт в списке, файл не собираем
            continue
        sid = s["id"]
        pages = pages_by_section.get(sid, [])
        # левое меню: страница с "sub" рендерится как вложенный подпункт (с отступом) под предыдущим верхним
        nav_parts = []
        for p in pages:
            cls = "nav-item nav-child" if p.get("sub") else "nav-item"
            nav_parts.append('<a class="%s" data-go="%s">%s</a>' % (cls, p["id"], p["title"]))
        nav = "".join(nav_parts)
        sections_html, page_js = [], []
        for p in pages:
            sections_html.append('<section class="page" data-page="%s" hidden>%s</section>' % (p["id"], page_inner(p)))
            jp = os.path.join(REV_DIR, "pages", p["id"] + ".js")
            if os.path.exists(jp):
                page_js.append(";(function(){\n%s\n})();" % _read(jp))
        body = (shell
                .replace("<!--SECTION_SELECT-->", select_html(sid))
                .replace("<!--SECTION_TITLE-->", s["title"])
                .replace("<!--NAV-->", nav)
                .replace("<!--PAGES-->", "\n".join(sections_html)))
        default_page = pages[0]["id"] if pages else ""
        scripts = "\n".join([core, data] + page_js + ["DG.boot('%s');" % default_page])
        html = (
            '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
            '<meta name="viewport" content="width=device-width,initial-scale=1">'
            '<title>%s · %s</title>'
            '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">'
            '<style>\n%s\n</style></head><body>\n%s\n<script>\n%s\n</script></body></html>'
            % (man.get("title", "DailyGrow"), s["title"], design, body, scripts)
        )
        with open(sec_file(sid), "w", encoding="utf-8") as f:
            f.write(html)
        print(f"собрано: {sec_file(sid)}  ({len(html)} символов, страниц: {len(pages)})")
    return default_file

# Sunvolley: раздел «Отзывы» не входит в пакет «Записи» — сборку пропускаем.
# reviews_default_file = build_reviews()

# ---- объединённый прототип: сайт-виджет + кабинет в одном файле ----
with open(SITE, encoding="utf-8") as f:
    site_html = f.read()
cabinet_html = doc.decode("utf-8")

def srcdoc(s):
    # значение атрибута srcdoc в двойных кавычках. Экранируем & И кавычку, иначе
    # сущности внутри кабинета (напр. &lt;/script&gt; в сниппете виджета) при разборе
    # iframe декодируются и ломают разметку (преждевременно закрывают <script>).
    return s.replace("&", "&amp;").replace('"', "&quot;")

wrapper = (
    '<!doctype html><html lang="ru"><head><meta charset="utf-8">'
    '<meta name="viewport" content="width=device-width,initial-scale=1">'
    '<title>Sunvolley — запись · прототип</title><style>'
    '*{box-sizing:border-box}html,body{margin:0;height:100%}'
    "body{font:600 13px/1 Inter,system-ui,sans-serif;background:#141b2e}"
    '.svbar{display:flex;align-items:center;gap:8px;height:44px;padding:0 16px;background:#141b2e;color:#fff}'
    '.svbar .t{opacity:.6;margin-right:6px}'
    '.svbar button{border:1px solid rgba(255,255,255,.35);border-radius:8px;padding:7px 15px;font:inherit;cursor:pointer;background:transparent;color:#fff}'
    '.svbar button.on{background:#fff;color:#141b2e;border-color:#fff}'
    '.svbar .sp{margin-left:auto}'
    '.svbar .mbtn{display:inline-flex;align-items:center;gap:7px}'
    '.svbar .mbtn svg{width:16px;height:16px}'
    '.svview{position:fixed;left:0;right:0;top:44px;bottom:0}'
    '.svview iframe{width:100%;height:100%;border:0;display:block;background:#fff}'
    '.svview iframe.hidden{display:none}'
    # мобильный режим: активный iframe в телефонной рамке по центру
    '.svview.mobile{display:flex;justify-content:center;align-items:flex-start;overflow:auto;background:#1b2238;padding:16px}'
    '.svview.mobile iframe:not(.hidden){width:390px;height:calc(100vh - 44px - 32px);min-height:560px;max-height:880px;border:10px solid #0b0f1a;border-radius:32px;box-shadow:0 16px 50px rgba(0,0,0,.5);background:#fff}'
    '</style></head><body>'
    '<div class="svbar"><span class="t">Sunvolley · запись</span>'
    '<button id="b-site" onclick="svSwitch(\'site\')">Сайт</button>'
    '<button id="b-lk" class="on" onclick="svSwitch(\'lk\')">Личный кабинет</button>'
    '<button id="b-mob" class="mbtn sp" onclick="svMobile()" title="Переключить вид (десктоп/мобильный)">'
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="7" y="2" width="10" height="20" rx="2.5"/><line x1="11" y1="18" x2="13" y2="18"/></svg>'
    '<span id="b-mob-t">Мобильный</span></button></div>'
    '<div class="svview" id="svview">'
    '<iframe id="v-site" class="hidden" srcdoc="' + srcdoc(site_html) + '"></iframe>'
    # кабинет грузим по src (реальный файл), а не srcdoc — чтобы относительный переход
    # «Отзывы» → prototype_reviews.html (и обратно) работал внутри объединённого прототипа.
    '<iframe id="v-lk" src="' + OUT + '"></iframe>'
    '</div><script>'
    'function svSwitch(w){var v={site:"v-site",lk:"v-lk"},b={site:"b-site",lk:"b-lk"};'
    'for(var k in v){document.getElementById(v[k]).classList.toggle("hidden",k!==w);'
    'document.getElementById(b[k]).classList.toggle("on",k===w);}}'
    'window.svSwitch=svSwitch;'
    'function svMobile(){var sv=document.getElementById("svview"),on=sv.classList.toggle("mobile");'
    'document.getElementById("b-mob").classList.toggle("on",on);'
    'document.getElementById("b-mob-t").textContent=on?"Десктоп":"Мобильный";}'
    'window.svMobile=svMobile;'
    '</script></body></html>'
)

with open(COMBINED, "w", encoding="utf-8") as f:
    f.write(wrapper)
print(f"объединено: {COMBINED}  ({len(wrapper)} символов)")
