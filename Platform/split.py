#!/usr/bin/env python3
# Разовая нарезка монолита dailygrow_platform.html на модули src/ по границам блоков.
# Режем строго по строкам; build.py собирает обратно байт-в-байт.
import json, os

SRC = "dailygrow_platform.html"
OUT = "src"

# (имя файла, первая строка, последняя строка)  — 1-индексация, включительно
SLICES = [
    ("00-head.html",              1,  224),  # doctype/meta/title + <style>…</style>
    ("01-markup.html",          225,  522),  # разметка: AUTH + APP + статичные панели (тут base64-иконки)
    ("10-core.js",              523,  566),  # <script> + базовые данные, go(), система панелей
    ("20-records-card.js",      567,  804),  # v3: карточка записи, оплаты, доступы, онлайн-запись
    ("30-journal-clients.js",   805, 1317),  # v5: журнал Д/Н/М, фильтры, клиенты, сотрудники
    ("40-cards-drawers.js",    1318, 1417),  # карточки Клиента/Сотрудника (drawers)
    ("50-fill.js",             1418, 1540),  # наполнение Дашборд/Сценарии/Интеграции
    ("60-modules-nav.js",      1541, 1625),  # v15: модули → разделы с вкладками
    ("70-dashboard-settings.js",1626,1774),  # v18: дашборд из модулей + Настройки вкладками
    ("80-integrations.js",     1775, 1832),  # v19: Интеграции (Подключения, статусы) + </script>
    ("90-records-subtabs.js",  1833, 1902),  # v20: Записи — подвкладки + линзы (свой <script>) + хвост
]

with open(SRC, "rb") as f:
    data = f.read()
lines = data.split(b"\n")
total = len(lines)
print("строк в исходнике:", total)

os.makedirs(OUT, exist_ok=True)
manifest = {"version": "v20", "source": SRC, "modules": []}
covered = 0
for name, a, b in SLICES:
    chunk = b"\n".join(lines[a-1:b])
    with open(os.path.join(OUT, name), "wb") as f:
        f.write(chunk)
    manifest["modules"].append(name)
    covered += (b - a + 1)
    print(f"  {name:26} строки {a}-{b}  ({b-a+1})")

print("покрыто строк:", covered, "из", total, "->", "OK" if covered == total else "MISMATCH")
with open("manifest.json", "w", encoding="utf-8") as f:
    json.dump(manifest, f, ensure_ascii=False, indent=2)
print("manifest.json записан")
