// Конфиг сборки сайта imtera.ru на Astro.
// Вывод — статика в dist/ (как и у старого build.py), деплой тем же FTP на Hostland.
// robots.txt и sitemap.xml лежат статикой в public/ (совпадают с текущими на проде).
import { defineConfig } from 'astro/config';

export default defineConfig({
  site: 'https://imtera.ru',
  trailingSlash: 'ignore',
  outDir: './dist',
  build: { format: 'directory' }, // politika.astro -> /politika/index.html
});
