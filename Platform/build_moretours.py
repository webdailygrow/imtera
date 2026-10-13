#!/usr/bin/env python3
# Отдельная лёгкая сборка слайса «Море Туров» для отладки до написания ТЗ.
# Берёт голову (стили/токены DailyGrow) + самодостаточный модуль рассылок турагентства.
# В общий manifest.json НЕ входит (пока отлаживаем изолированно).
# -> ../More Turov/moretours.html
import os

OUT = "../More Turov/moretours.html"
HEAD = "src/00-head.html"
MODULE = "src/moretours.js"

with open(HEAD, "rb") as f:
    head = f.read()
with open(MODULE, "rb") as f:
    body = f.read()

doc = (b'<!doctype html><html lang="ru"><head><meta charset="utf-8">'
       b'<meta name="viewport" content="width=device-width,initial-scale=1">\n'
       + head
       + b'\n</head><body>\n'
       + body
       + b'\n</body></html>\n')

os.makedirs("dist", exist_ok=True)
with open(OUT, "wb") as f:
    f.write(doc)
print(f"собрано: {OUT}  ({len(doc)} байт)")
