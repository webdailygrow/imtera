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
import os, json, shutil, time

# Версия сборки для сброса кэша CSS/JS (в .htaccess кэш статики 30 дней).
# Подставляется в {{VER}} -> ссылки вида main.css?v=VER. Меняется каждую сборку.
VER = time.strftime("%Y%m%d%H%M")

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
        + '\n<script src="{{BASE}}assets/js/main.js?v={{VER}}"></script>\n'
        + "</body>\n</html>\n"
    )

    repl = {
        "{{TITLE}}": p.get("title", "Imtera"),
        "{{DESCRIPTION}}": p.get("description", ""),
        "{{CANONICAL}}": p.get("canonical", "/").lstrip("/"),
        "{{BASE}}": base,
        "{{VER}}": VER,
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

    # чистая пересборка dist/: чистим СОДЕРЖИМОЕ, саму папку не трогаем
    # (на Windows rmdir корня падает, если его держат как текущий каталог).
    os.makedirs(DIST, exist_ok=True)
    for name in os.listdir(DIST):
        path = os.path.join(DIST, name)
        if os.path.isdir(path):
            shutil.rmtree(path, ignore_errors=True)
        else:
            try:
                os.remove(path)
            except OSError:
                pass

    print("Сборка imtera.ru:")
    for p in man["pages"]:
        build_page(p, partials)

    # копируем ассеты как есть
    if os.path.isdir(ASSETS):
        shutil.copytree(ASSETS, os.path.join(DIST, "assets"))
        print("  скопированы assets/")

    # копируем системные файлы корня (robots.txt, .htaccess, favicon.ico и т.п.)
    STATIC = os.path.join(ROOT, "static")
    if os.path.isdir(STATIC):
        for name in os.listdir(STATIC):
            shutil.copy2(os.path.join(STATIC, name), os.path.join(DIST, name))
        print("  скопированы static/ -> корень")

    # генерируем sitemap.xml из manifest (+ внешние разделы вроде ported /seo-audit/)
    base = man.get("base_url", "https://imtera.ru").rstrip("/")
    today = __import__("datetime").date.today().isoformat()
    urls = [p.get("canonical", "/") for p in man["pages"]]
    for extra in man.get("extra_sitemap", []):
        if extra not in urls:
            urls.append(extra)
    body = "".join(
        f"  <url><loc>{base}{u}</loc><lastmod>{today}</lastmod></url>\n" for u in urls
    )
    sitemap = (
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        '<urlset xmlns="http://www.sitemap.org/schemas/sitemap/0.9">\n'.replace(
            "sitemap.org", "sitemaps.org"
        )
        + body
        + "</urlset>\n"
    )
    with open(os.path.join(DIST, "sitemap.xml"), "w", encoding="utf-8", newline="\n") as f:
        f.write(sitemap)
    print(f"  сгенерирован sitemap.xml ({len(urls)} URL)")

    print(f"Готово. Открой dist/index.html. Страниц: {len(man['pages'])}.")


if __name__ == "__main__":
    main()
