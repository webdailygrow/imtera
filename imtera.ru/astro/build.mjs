// Обходная сборка Astro: путь проекта содержит "#" (#DailyApp), на котором
// спотыкается Vite/Rollup. Поэтому собираем в temp-папке без "#" и возвращаем dist.
//
// Запуск:  node build.mjs   (или npm run build:safe)
import { execSync } from 'node:child_process';
import { cpSync, rmSync, mkdirSync, existsSync, readdirSync } from 'node:fs';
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

console.log('✓ Готово. Результат в astro/dist/ — заливай на Hostland.');
