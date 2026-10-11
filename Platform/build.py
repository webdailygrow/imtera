#!/usr/bin/env python3
# Сборка модулей src/ обратно в один самодостаточный HTML -> dist/dailygrow_platform.html
# Порядок берётся из manifest.json. Склейка строк через '\n' — байт-в-байт с исходником.
import json, os

OUT = "dist/dailygrow_platform.html"

with open("manifest.json", encoding="utf-8") as f:
    man = json.load(f)

parts = []
for name in man["modules"]:
    with open(os.path.join("src", name), "rb") as f:
        parts.append(f.read())

result = b"\n".join(parts)
os.makedirs("dist", exist_ok=True)
with open(OUT, "wb") as f:
    f.write(result)
# корневой снапшот рядом с src/ (его открывают локально по file://)
with open("dailygrow_platform.html", "wb") as f:
    f.write(result)
print(f"собрано: {OUT} + dailygrow_platform.html  ({len(result)} байт, версия {man.get('version')})")
