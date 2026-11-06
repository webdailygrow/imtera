#!/usr/bin/env python3
# Конструктор сайта imtera.ru.
# Каждая страница = свой файл в pages/, общие части (шапка, футер, модалка, head)
# лежат в partials/. Сборщик собирает каждую страницу в отдельный .html в dist/
# (это и уходит на прод Hostland). dist/ в .gitignore — правим только исходники.
#
# Плейсхолдеры в partials/ и pages/:
#   {{HEAD}} {{NAV}} {{FOOTER}} {{MODAL}}  — вставка общих частей
#   {{TITLE}} {{DESCRIPTION}} {{CANONICAL}} — мета из manifest.json
#   {{BASE}} — относительный путь до корня (для вложенных страниц), чтобы
#             ссылки на assets работали и локально по file://, и на проде.
#
# Запуск:  cd site && python build.py
import os, json, shutil

ROOT = os.path.dirname(os.path.abspath(__file__))
PARTIALS = os.path.join(ROOT, "partials")
PAGES = os.path.join(ROOT, "pages")
ASSETS = os.path.join(ROOT, "assets")
DIST = os.path.join(ROOT, "dist")


def read(path):
    with open(path, encoding="utf-8") as f:
        return f.read()


def base_prefix(out_path):
    """'index.html' -> '', 'uslugi/seo.html' -> '../'"""
    depth = out_path.replace("\\", "/").count("/")
    return "../" * depth


def build_page(p, partials):
    body = read(os.path.join(PAGES, p["page"]))
    base = base_prefix(p["out"])

    doc = (
        '<!doctype html>\n<html lang="ru">\n<head>\n'
        + partials["head"]
        + "\n</head>\n<body>\n"
        + partials["nav"]
        + "\n"
        + body
        + "\n"
        + partials["footer"]
        + "\n"
        + partials["modal"]
        + '\n<script src="{{BASE}}assets/js/main.js"></script>\n'
        + "</body>\n</html>\n"
    )

    repl = {
        "{{TITLE}}": p.get("title", "Imtera"),
        "{{DESCRIPTION}}": p.get("description", ""),
        "{{CANONICAL}}": p.get("canonical", "/").lstrip("/"),
        "{{BASE}}": base,
    }
    for k, v in repl.items():
        doc = doc.replace(k, v)

    out_file = os.path.join(DIST, p["out"])
    os.makedirs(os.path.dirname(out_file), exist_ok=True)
    with open(out_file, "w", encoding="utf-8", newline="\n") as f:
        f.write(doc)
    print(f"  собрано: dist/{p['out']}  ({len(doc)} байт)")


def main():
    man = json.loads(read(os.path.join(ROOT, "manifest.json")))
    partials = {
        "head": read(os.path.join(PARTIALS, "head.html")),
        "nav": read(os.path.join(PARTIALS, "nav.html")),
        "footer": read(os.path.join(PARTIALS, "footer.html")),
        "modal": read(os.path.join(PARTIALS, "modal.html")),
    }

    # чистая пересборка dist/
    if os.path.isdir(DIST):
        shutil.rmtree(DIST)
    os.makedirs(DIST, exist_ok=True)

    print("Сборка imtera.ru:")
    for p in man["pages"]:
        build_page(p, partials)

    # копируем ассеты как есть
    if os.path.isdir(ASSETS):
        shutil.copytree(ASSETS, os.path.join(DIST, "assets"))
        print("  скопированы assets/")

    print(f"Готово. Открой dist/index.html. Страниц: {len(man['pages'])}.")


if __name__ == "__main__":
    main()
