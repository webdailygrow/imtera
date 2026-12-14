// Run before publishing. Keep the two Telegram entry points on the same release.
import {readFileSync,writeFileSync} from 'node:fs'
import {createHash} from 'node:crypto'
const file=name=>new URL('./www/mini/'+name,import.meta.url)
const html=readFileSync(file('index.html'),'utf8').replace(/\?v=[a-z0-9]+/g,'')
const hash=createHash('sha256').update(html)
for(const name of ['app.js','levels.js','levels.css','head.ttf','body.ttf','logo.webp'])
 hash.update(readFileSync(file(name)))
const version=hash.digest('hex').slice(0,16)
const output=html.replace(/(?<!-)(app\.js|levels\.js|levels\.css|head\.ttf|body\.ttf)(?=["\)])/g,'$1?v='+version)
writeFileSync(file('../widget/app.html'),output.replace('<meta charset="utf-8">','<meta charset="utf-8"><base href="/mini/">'))
writeFileSync(file('index.html'),output)
console.log(version)
