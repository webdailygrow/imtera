# -*- coding: utf-8 -*-
"""
Сборка прототипа новой страницы /answers/ (DailyGrow, светлая тема в стиле vivaCRM).

Исходник один: answers_src.html (шаблон с плейсхолдерами логотипов).
Запуск:  cd dailygrow.ru/answers-prototype && python build.py

Пишет два файла:
  - prototype-answers-v4-light.html  -> в dailygrow.ru/ (ОСНОВНОЙ деливерабл, открывать в браузере).
      Фото отзывов подключаются по ссылкам с гита (webdailygrow/assets).
  - answers-prototype.html           -> рядом со скриптом (вариант для claude.ai Artifact).
      Фото встроены как base64 (в артефакте внешние картинки блокируются CSP).

Плейсхолдеры логотипов площадок (__Y__, __G2__, __GM__, __YE__, __PD__) и __LOGO__
заменяются на data-URI из assets/. Фото отзывов в шаблоне заданы прямыми ссылками
на raw.githubusercontent.com/webdailygrow/assets/main/dg-review-N.webp.
"""
import json, os

HERE = os.path.dirname(os.path.abspath(__file__))
A = os.path.join(HERE, 'assets')

def load():
    logo = open(os.path.join(A, 'logo_datauri.txt'), encoding='utf-8').read().strip()
    p = json.load(open(os.path.join(A, 'plat_datauris.json'), encoding='utf-8'))
    ph = json.load(open(os.path.join(A, 'photos_datauris.json'), encoding='utf-8'))
    return logo, p, ph

GIT = 'https://raw.githubusercontent.com/webdailygrow/assets/main/dg-review-%d.webp'

HEAD = ('<!doctype html>\n<html lang="ru">\n<head>\n<meta charset="utf-8">\n'
        '<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">\n'
        '<link rel="preconnect" href="https://fonts.googleapis.com">\n'
        '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>\n'
        '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap">\n'
        '<style>html{-webkit-text-size-adjust:100%}img{max-width:100%}[hidden]{display:none!important}</style>\n')

def main():
    logo, p, ph = load()
    src = open(os.path.join(HERE, 'answers_src.html'), encoding='utf-8').read()
    for a, b in [('__LOGO__', logo), ('__Y__', p['ymaps']), ('__G2__', p['2gis']),
                 ('__GM__', p['gmaps']), ('__YE__', p['yandex-eda']), ('__PD__', p['prodoctors'])]:
        src = src.replace(a, b)
    std = src                       # standalone: фото по ссылкам с гита (как в шаблоне)
    art = src                       # artifact: подменяем ссылки на base64
    for n in range(1, 6):
        art = art.replace(GIT % n, ph['__PHOTO%d__' % n])

    body = std.split('</style>')[1]
    assert '—' not in body, 'найдено длинное тире — в видимом тексте запрещено'
    assert 'raw.githubusercontent.com/webdailygrow/assets' not in art.split('</style>')[1], 'artifact: остались внешние ссылки на фото'

    # artifact-вариант (inner-формат, без doctype) — для публикации в claude.ai
    open(os.path.join(HERE, 'answers-prototype.html'), 'w', encoding='utf-8').write(art)

    # standalone-деливерабл
    i = std.index('</style>') + len('</style>')
    head, b = std[:i], std[i:]
    doc = HEAD + head + '\n</head>\n<body>\n' + b.strip() + '\n</body>\n</html>\n'
    out = os.path.normpath(os.path.join(HERE, '..', 'prototype-answers-v4-light.html'))
    open(out, 'w', encoding='utf-8').write(doc)

    print('OK  standalone -> %s (%d KB)' % (out, len(doc) // 1024))
    print('OK  artifact   -> %s (%d KB)' % (os.path.join(HERE, 'answers-prototype.html'), len(art) // 1024))

if __name__ == '__main__':
    main()
