#!/usr/bin/env python3
# Отдельная лёгкая сборка «только Диалоги Б24» для разработчика.
# Берёт те же модули src/ (голова + сцена Б24 + страницы), без кабинета/регистрации/оплаты.
# -> dist/dialogs_b24.html
import os

OUT = "dist/dialogs_b24.html"
HEAD = "src/00-head.html"
MODULES = ["94-b24-scenario.js", "96-dialog-analytics.js", "97-dialogs.js", "98-b24-pages.js"]

with open(HEAD, "rb") as f:
    head = f.read()

parts = []
for name in MODULES:
    with open(os.path.join("src", name), "rb") as f:
        parts.append(f.read())
body = b"\n".join(parts)

boot = b'<script>(function(){var s=document.getElementById("st-b24");if(s)s.classList.add("on");if(window.goB24Default)goB24Default();})();</script>'

doc = (b'<!doctype html><html lang="ru"><head><meta charset="utf-8">'
       b'<meta name="viewport" content="width=device-width,initial-scale=1">\n'
       + head
       + b'\n</head><body>\n'
       + body
       + b'\n'
       + boot
       + b'\n</body></html>\n')

os.makedirs("dist", exist_ok=True)
with open(OUT, "wb") as f:
    f.write(doc)
print(f"собрано: {OUT}  ({len(doc)} байт)")
