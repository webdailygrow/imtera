#!/usr/bin/env python3
# Основной прототип DailyGrow. Всё в одной папке Prototype/.
# Собирает ДВА артефакта рядом с собой:
#   prototype_cabinet.html — только личный кабинет (внутренний кусок);
#   prototype.html         — ОБЪЕДИНЁННЫЙ прототип: сайт-виджет + кабинет в одном файле,
#                            сверху тумблер Сайт/Личный кабинет, две изолированные iframe (srcdoc).
# Входной файл сайта-виджета: prototype_client_pc.html
# Запуск: cd Prototype && python build.py
import os

OUT = "prototype_cabinet.html"
SITE = "prototype_client_pc.html"
COMBINED = "prototype.html"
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
BOOT_SRC = ["99-sv-boot.js", "99-sv-mail.js"]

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
    '<title>DailyGrow — прототип</title><style>'
    '*{box-sizing:border-box}html,body{margin:0;height:100%}'
    "body{font:600 13px/1 Inter,system-ui,sans-serif;background:#141b2e}"
    '.svbar{display:flex;align-items:center;gap:8px;height:44px;padding:0 16px;background:#141b2e;color:#fff}'
    '.svbar .t{opacity:.6;margin-right:6px}'
    '.svbar button{border:1px solid rgba(255,255,255,.35);border-radius:8px;padding:7px 15px;font:inherit;cursor:pointer;background:transparent;color:#fff}'
    '.svbar button.on{background:#fff;color:#141b2e;border-color:#fff}'
    '.svview{position:fixed;left:0;right:0;top:44px;bottom:0}'
    '.svview iframe{width:100%;height:100%;border:0;display:block;background:#fff}'
    '.svview iframe.hidden{display:none}'
    '</style></head><body>'
    '<div class="svbar"><span class="t">DailyGrow · прототип</span>'
    '<button id="b-site" onclick="svSwitch(\'site\')">Сайт</button>'
    '<button id="b-lk" class="on" onclick="svSwitch(\'lk\')">Личный кабинет</button></div>'
    '<div class="svview">'
    '<iframe id="v-site" class="hidden" srcdoc="' + srcdoc(site_html) + '"></iframe>'
    '<iframe id="v-lk" srcdoc="' + srcdoc(cabinet_html) + '"></iframe>'
    '</div><script>'
    'function svSwitch(w){'
    'document.getElementById("v-site").classList.toggle("hidden",w!=="site");'
    'document.getElementById("v-lk").classList.toggle("hidden",w!=="lk");'
    'document.getElementById("b-site").classList.toggle("on",w==="site");'
    'document.getElementById("b-lk").classList.toggle("on",w==="lk");}'
    'window.svSwitch=svSwitch;'
    '</script></body></html>'
)

with open(COMBINED, "w", encoding="utf-8") as f:
    f.write(wrapper)
print(f"объединено: {COMBINED}  ({len(wrapper)} символов)")
