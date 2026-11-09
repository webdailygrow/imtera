// Обходная сборка Astro: путь проекта содержит "#" (#DailyApp), на котором
// спотыкается Vite/Rollup. Поэтому собираем в temp-папке без "#" и возвращаем dist.
//
// Запуск:  node build.mjs   (или npm run build:safe)
import { execSync } from 'node:child_process';
import { cpSync, rmSync, mkdirSync, existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const HERE = import.meta.dirname;
const WORK = join(tmpdir(), 'imtera-astro-build');

console.log('→ Готовлю временную папку без "#":', WORK);
rmSync(WORK, { recursive: true, force: true });
mkdirSync(WORK, { recursive: true });

// Переносим исходники и зависимости (node_modules копируем, чтобы не ставить заново).
for (const item of ['src', 'public', 'package.json', 'astro.config.mjs', 'package-lock.json', 'node_modules']) {
  const from = join(HERE, item);
  if (existsSync(from)) cpSync(from, join(WORK, item), { recursive: true });
}

console.log('→ Сборка Astro...');
execSync('npx astro build', { cwd: WORK, stdio: 'inherit' });

console.log('→ Возвращаю dist в проект...');
// Чистим СОДЕРЖИМОЕ dist, а не саму папку: на Windows rm папки падает с EPERM,
// если её держит открытой другой процесс (напр. shell с cwd внутри dist).
const outDir = join(HERE, 'dist');
mkdirSync(outDir, { recursive: true });
for (const name of readdirSync(outDir)) {
  rmSync(join(outDir, name), { recursive: true, force: true, maxRetries: 10, retryDelay: 150 });
}
cpSync(join(WORK, 'dist'), outDir, { recursive: true });

// ── Страница /seo-audit/ ──────────────────────────────────────────────────
// Это отдельный статический HTML (тяжёлый интерактивный инструмент), но его
// шапка и подвал берутся из тех же src/shared/*.html, что и у Astro-компонентов.
// Значит правка шапки/подвала в одном месте применяется и здесь.
console.log('→ Собираю /seo-audit/ с общими шапкой/подвалом...');
const auditSrc = join(HERE, 'seo-audit');
if (existsSync(join(auditSrc, 'index.html'))) {
  let nav = readFileSync(join(HERE, 'src', 'shared', 'nav.html'), 'utf8');
  const footer = readFileSync(join(HERE, 'src', 'shared', 'footer.html'), 'utf8');
  const codes = readFileSync(join(HERE, 'src', 'shared', 'third-party.html'), 'utf8');
  // На аудите CTA — ссылка на главную (модалка консультации живёт там).
  nav = nav.replace('%%CTA%%', '<a class="nav-cta" href="/">Обсудить</a>');
  let page = readFileSync(join(auditSrc, 'index.html'), 'utf8');
  page = page.replace('<!--NAV-->', nav).replace('<!--FOOTER-->', footer).replace('<!--CODES-->', codes);
  const auditOut = join(outDir, 'seo-audit');
  mkdirSync(auditOut, { recursive: true });
  writeFileSync(join(auditOut, 'index.html'), page);
  if (existsSync(join(auditSrc, 'assets'))) {
    cpSync(join(auditSrc, 'assets'), join(auditOut, 'assets'), { recursive: true });
  }
  console.log('✓ /seo-audit/ готов в dist/seo-audit/');
}

console.log('✓ Готово. Результат в astro/dist/ — заливай на Hostland.');
