import {loadNodeRuntime} from '@php-wasm/node';
import {PHP} from '@php-wasm/universal';
import fs from 'node:fs';
const php=new PHP(await loadNodeRuntime('8.2',{emscriptenOptions:{processId:1}}));
import crypto from 'node:crypto'
import assert from 'node:assert/strict'
import {fileURLToPath} from 'node:url'
const root=fileURLToPath(new URL('../../www/',import.meta.url))
const read=f=>fs.readFileSync(root+f,'utf8')
for(let f of ['api/mini.php','api/admin.php','api/tg_handler.php','api/public.php','api/tg_events.php','admin/index.php','_lib.php']){
 php.writeFile('/file.php',read(f))
 assert.equal((await php.run({code:"<?php token_get_all(file_get_contents('/file.php'), TOKEN_PARSE);echo 'ok';"})).text,'ok')
}
php.mkdir('/www');php.mkdir('/www/api');php.mkdir('/www/mini');php.writeFile('/www/mini/index.html',read('mini/index.html'))
php.writeFile('/config.php',"<?php return ['tg_bot_token'=>'fixture'];")
php.writeFile('/www/_lib.php',read('_lib.php').replace(/function db\(\)[\s\S]*?function cors_public/,"function db(): PDO {return new PDO('sqlite:/db');} function cors_public"))
php.writeFile('/www/api/tg_events.php',read('api/tg_events.php'))
for(const f of ['_channels.php','api/tg_handler.php','api/_profiles.php'])php.writeFile('/www/'+f,read(f))
// SQLite lacks InnoDB row locks. Exercise contention separately on MySQL.
php.writeFile('/www/api/mini.php',read('api/mini.php').replaceAll(' FOR UPDATE','').replace('ON DUPLICATE KEY UPDATE skill=VALUES(skill)','ON CONFLICT(tg_id) DO UPDATE SET skill=excluded.skill').replace('ON DUPLICATE KEY UPDATE tg_id=tg_id','ON CONFLICT(tg_id) DO NOTHING'))
const sql=`
create table mini_player_levels(tg_id integer primary key,skill int);
create table mini_avatars(client_id integer primary key,project_id int,photo text);
create table beach_matches(id integer primary key,project_id int,game_id int,a1 int,a2 int,b1 int,b2 int,score_a int,score_b int,tournament text,created_by int,voided int default 0);
create table projects(id int,name text,slug text);
insert into projects values(1,'SunVolley','sunvolley'),(2,'Клуб Б','second'),(3,'C','third');
create table clients(id integer primary key,name text,project_id int,tg_id int,phone text,messenger text,messenger_id text);
insert into clients(id,name,project_id,tg_id,phone) values(1,'A',1,10,null),(2,'B',1,20,null),(3,'A',2,10,null);
create table bot_users(tg_id integer primary key,active_project_id int default 1,username text,first_name text,last_name text,started int default 0);
insert into bot_users(tg_id,active_project_id) values(10,1),(20,1),(40,2);
create table mini_roles(project_id int,tg_id int,access_level int);
create table mini_settings(project_id int,player_games int);
insert into mini_settings values(1,1);
create table mini_owners(game_id int,project_id int,tg_id int,request_id text);
create table trainers(id int,project_id int,name text,active int,sort int);
insert into trainers values(1,1,'Тренер А',1,1),(2,2,'Тренер Б',1,2),(3,1,'Архив',0,3);
create table venues(name text,project_id int,active int,sort int,id int);
insert into venues values('Арена',1,1,0,1);
create table games(id integer primary key,project_id int,d text,time_start text,time_end text,kind text,title text,location text,courts_label text,level text,price int,capacity int,filled_extra int default 0,status text default 'open',reg_deadline text);
create table game_registrations(id integer primary key,project_id int,game_id int,client_id int,seats int,status text,paid int default 0,created_at int default 0);`
await php.run({code:"<?php (new PDO('sqlite:/db'))->exec(\""+sql+"\");"})
function signature(id){
 const obj={auth_date:Math.floor(Date.now()/1000),user:JSON.stringify({id,first_name:"Денис",last_name:"Т."})}
 const secret=crypto.createHmac('sha256','WebAppData').update('fixture').digest()
 obj.hash=crypto.createHmac('sha256',secret).update('auth_date='+obj.auth_date+'\nuser='+obj.user).digest('hex')
 return new URLSearchParams(obj).toString()
}
async function call(data,tg=10){
 const result=await php.run({scriptPath:'/www/api/mini.php',method:'POST',headers:{'content-type':'application/json'},body:Buffer.from(JSON.stringify({initData:signature(tg),pid:1,...data}))})
 try{return JSON.parse(result.text)}catch(e){console.log(result.text.slice(-450));throw e}
}
const game={action:'create',key:'first',name:'Игра',day:'2030-11-10',start:'12:00',end:'13:00',kind:0,place:'A',court:'B',level:'C',price:10,cap:1}
assert.equal((await call({initData:'bad'})).error.code,'auth')
assert.equal((await call({initData:'bad'},50)).error.code,'auth')
assert.equal((await call({pid:2},30)).pid,1)
assert.equal((await call({},30)).role,0)
assert.equal((await call({},40)).pid,2)
assert.equal((await php.run({code:`<?php $p=new PDO("sqlite:/db"); echo $p->query("SELECT COUNT(*) FROM clients WHERE tg_id=30")->fetchColumn(),$p->query("SELECT COUNT(*) FROM bot_users WHERE tg_id=50 OR started=1")->fetchColumn();`})).text,'10')
assert.equal((await call({action:'setLevel',skill:7})).error.code,'skill')
assert.equal((await call({action:'setLevel',skill:2,pid:2})).error.code,'denied')
assert.ok((await call({action:'setLevel',skill:2,player:1},20)).ok)
assert.equal((await call({})).self.skill,0)
assert.equal((await call({},20)).self.skill,2)
assert.equal((await call(game)).id,1)
assert.equal((await call({action:'closed',id:1},20)).error.code,'denied')
assert.ok((await call({action:'join',id:1,n:1,wait:false})).ok)
assert.ok((await call({action:'join',id:1,n:1,wait:true},20)).ok)
assert.equal((await call({})).games[0].rows.find(r=>r.wait).skill,2)
assert.equal((await call({action:'profile',player:2})).skill,2)
assert.equal((await call({})).games[0].rows[0].name,'Денис Т. (Вы)')
php.writeFile('/reminders.php',read('../reminders.php').replace("if (PHP_SAPI !== 'cli') exit;",'').replace('INSERT IGNORE','INSERT OR IGNORE').replace('DATE_ADD(NOW(),INTERVAL 3 MINUTE)',"datetime('now','+3 minutes')").replace('DATE_ADD(NOW(),INTERVAL ? SECOND)',"datetime('now',? || ' seconds')").replaceAll('NOW()','CURRENT_TIMESTAMP'))
const notices=await php.run({code:`<?php
require '/reminders.php';
$p=db();
$p->exec("CREATE TABLE game_reminders(game_id int,tg_id int,starts_at text,hours_before int,sent_at text,retry_at text,error_code int,PRIMARY KEY(game_id,tg_id,starts_at,hours_before))");
$send=function($method,$args){echo $args['chat_id'].',';return ['ok'=>true];};
foreach([25,24,24,2,2,1] as $h) runReminders($p,strtotime('2030-11-10 12:00')-$h*3600,$send,false);
`})
assert.equal(notices.text,'10,10,')
assert.ok((await call({action:'leave',id:1,reg:1})).ok)
assert.equal((await call({})).games[0].rows[0].wait,false)
assert.equal((await call({action:'switch',target:3})).error.code,'denied')
assert.equal((await call({action:'switch',target:2})).error.code,'denied')
assert.equal((await call({})).projects.length,0)
assert.equal((await call({action:'scores'})).error.code,'denied')
assert.equal((await call({action:'profile',player:3})).error.code,'denied')
const execSQL=async s=>php.run({code:'<?php require "/www/_lib.php"; db()->exec("'+s+'");'})
await execSQL("INSERT INTO mini_roles VALUES(1,10,2),(2,10,2)")
await call({action:'switch',target:2})
assert.equal((await call({})).games.length,0)
assert.equal((await call({})).projects.length,2)
assert.equal((await call({action:'closed',pid:2,id:1})).error.code,'missing')
await call({action:'switch',target:1})
await execSQL("INSERT INTO games(id,project_id,d,time_start,time_end,kind,title) VALUES(90,1,date('now','-1 day'),'10:00','12:00','game','Test'); INSERT INTO clients(id,name,project_id) VALUES(101,'L',1),(102,'M',1); INSERT INTO game_registrations(project_id,game_id,client_id,seats,status) VALUES(1,90,1,1,'active'),(1,90,2,1,'active'),(1,90,101,1,'active'),(1,90,102,1,'active')")
assert.equal((await call({action:'saveScore'})).error.code,'denied')
const profile=await call({action:'profile',player:1})
assert.equal(profile.counts.game,1)
assert.ok(!('matches' in profile))
assert.deepEqual((await call({})).trainers,['Тренер А'])
assert.equal((await call({...game,kind:1,court:'Тренер Б'})).error.code,'trainer')
const training=await call({...game,key:'beach-training',kind:1,day:'2030-11-15',court:'Тренер А'})
assert.ok((await call({action:'join',id:training.id,n:1,wait:false},30)).ok)
assert.equal((await call({},30)).games.find(g=>g.id===training.id).rows[0].me,true)
console.log('API PASS')
import {chromium} from 'playwright-core'
const browser=await chromium.launch({channel:'chrome'})
const p=await browser.newPage({viewport:{width:375,height:800}})
p.setDefaultTimeout(2200)
p.on('pageerror',console.error)
let joins=0,entry=read('mini/index.html')
await p.route('**/*',async route=>{
 const url=new URL(route.request().url())
 if(url.hostname==='telegram.org')return route.fulfill({contentType:'application/javascript',body:'window.Telegram={WebApp:{initData:'+JSON.stringify(signature(10))+',ready(){},expand(){}}}'})
 if(url.pathname==='/api/mini.php'){
  const data=route.request().postDataJSON()
  if(data.action==='join'){
   joins++
   if(joins===1)return route.abort('internetdisconnected')
   await call(data)
   return route.abort('connectionreset')
  }
  return route.fulfill({json:await call(data)})
 }
 if(url.pathname==='/mini/')return route.fulfill({contentType:'text/html',body:entry})
 if(url.pathname.startsWith('/mini/'))return route.fulfill({path:root+url.pathname.slice(1)+(url.pathname==='/mini/'?'index.html':'')})
 await route.abort()
})
await p.goto('https://crm.imtera.ru/mini/')
const click=t=>p.getByText(t,{exact:true}).first().click()
await p.locator('.week').waitFor()
assert.equal(await p.evaluate(()=>document.querySelector('.week button').classList.contains('on')),true)
assert.equal(await p.locator('header .skill-badge').count(),0)
await p.click('.my-avatar')
await click('Настройки')
await click('Выбрать уровень')
assert.equal(await p.locator('.skill-option').count(),6)
await p.check('#skills input[value="3"]')
await click('Сохранить уровень')
await p.locator('.skill-badge',{hasText:'3.0'}).waitFor()
await p.click('.my-avatar')
await click('Настройки')
await p.locator('dialog .primary').click()
await p.check('#skills input[value="4"]')
await click('Сохранить уровень')
await p.locator('.skill-badge',{hasText:'4.0'}).waitFor()
await p.reload()
await p.click('.my-avatar')
await p.locator('.skill-badge',{hasText:'4.0'}).waitFor()
await p.click('nav button:first-child')
await click('Создать игру')
await p.selectOption('#kind',{label:'Тренировка'})
assert.equal(await p.inputValue('#name'),'Тренировка')
await p.selectOption('#coach',{label:'Тренер А'})
assert.equal(await p.isVisible('#court'),false)
await p.selectOption('#kind',{label:'Игра'})
assert.equal(await p.isVisible('#coach'),false)
assert.equal(await p.inputValue('#name'),'Пляжный волейбол')
await p.fill('#name','Своя игра')
await p.selectOption('#kind',{label:'Тренировка'})
assert.equal(await p.inputValue('#name'),'Своя игра')
await p.selectOption('#kind',{label:'Игра'})
await p.click('.skill-picker summary')
for(const box of (await p.locator('.skill-picker input').all()).slice(1))await box.check()
assert.equal(await p.locator('.skill-picker input:checked').count(),6)
await p.click('.skill-picker summary')
for(const width of [320,375,430]){
 await p.setViewportSize({width,height:800})
 const start=await p.locator('#start').boundingBox(),end=await p.locator('#end').boundingBox()
 assert.ok(end.x-start.x-start.width>=12 && end.x+end.width<=width)
}
await p.fill('#name','Тестовая игра')
await p.fill('#day','2030-10-20')
await p.click('#eventform button')
await p.locator('article').getByText(/Начальный, Начальный \+, Средний/).waitFor()
assert.ok(await p.evaluate(()=>!card({...games[0],level:'любой'}).includes('любой')))
await execSQL("UPDATE venues SET name='Новый адрес' WHERE project_id=1; UPDATE games SET location='Новый адрес' WHERE project_id=1")
await p.evaluate(()=>refreshGames())
await p.locator('article').getByText(/Новый адрес/).waitFor()
await click('Записаться')
await click('Подтвердить запись')
await click('Повторить запись')
await click('Подтвердить запись')
await p.locator('article').getByText('Вы в составе').waitFor()
assert.equal(joins,2)
assert.equal((await call({})).games.find(g=>g.day==='2030-10-20').rows.length,1)
await p.locator('article h3').first().click()
assert.equal(await p.locator('.event-skills b').count(),6)
assert.equal(await p.locator('.event-skills b').evaluateAll(nodes=>new Set(nodes.map(n=>getComputedStyle(n).borderColor)).size),6)
assert.equal(await p.evaluate(()=>eventSkills('Любой')),'')
assert.equal(await p.evaluate(()=>eventSkills('Начальный, Начальный +').includes('2.0')),true)
assert.equal(await p.locator('.person .skill-badge').evaluate(el=>getComputedStyle(el).backgroundColor),'rgb(255, 255, 255)')
await click('Новый адрес')
assert.equal(await p.locator('.contacts a').count(),3)
assert.deepEqual(await p.locator('.contacts svg').evaluateAll(els=>els.map(el=>el.clientWidth)),[18,18,18])
await click('К событию')
await click('Оплатить')
await click('Подтвердить тестовую оплату')
assert.equal(await p.locator('.paid').innerText(),'✓')
assert.equal(await p.getByText('Оплатить',{exact:true}).count(),0)
assert.equal((await call({})).games.find(g=>g.day==='2030-10-20').rows[0].paid,false)
assert.equal(await p.locator('.person .skill-badge').innerText(),'4.0')
await p.click('.person .skill-badge')
await p.getByText('4.0 · Средний +',{exact:true}).waitFor()
assert.equal(await p.locator('#skills').count(),0)
await click('Назад')
await p.getByText('Денис Т. (Вы)').click()
await p.getByText('Профиль игрока').waitFor()
assert.equal(await p.locator('.player-hero .skill-badge').innerText(),'4.0')
await p.getByRole('button',{name:'Закрыть'}).click()
await p.getByRole('button',{name:'Следующий день'}).click()
assert.equal(await p.evaluate(()=>day),'2030-10-21')
await p.getByRole('button',{name:'Предыдущий день'}).click()
assert.equal(await p.evaluate(()=>day),'2030-10-20')
await click('Неделя')
assert.equal(await p.locator('.week .inweek').count(),7)
const first=await p.evaluate(()=>day)
assert.equal(first,'2030-10-14')
await p.getByRole('button',{name:'Следующая неделя'}).click()
assert.equal(await p.evaluate(()=>day),await p.evaluate(f=>date(7,at(f)),first))
await click('День')
await click('Профиль')
assert.equal(await p.getByText('Результаты матчей').count(),0)
await click('Проекты')
await click('Клуб Б')
await p.waitForFunction(()=>window.document.querySelector('.week')&&club==='Клуб Б')
await execSQL('DELETE FROM mini_roles')
await p.reload()
await p.waitForFunction(()=>window.document.querySelector('.week')&&club==='Клуб Б')
assert.equal(await p.getByText('Проекты').count(),0)
assert.equal(await p.getByText('Создать игру').count(),0)
const initial=await p.evaluate(()=>release)
assert.equal(initial,(await call({})).release)
const newer='abcdef0123456789'
entry=entry.replaceAll(initial,newer)
php.writeFile('/www/mini/index.html',entry)
await p.getByRole('button',{name:'Фильтры'}).click()
await p.evaluate(()=>refreshGames())
assert.equal(await p.locator('dialog[open]').count(),1)
await p.getByRole('button',{name:'Закрыть'}).click()
await Promise.all([p.waitForURL('**/?release='+newer),p.evaluate(()=>refreshGames()).catch(()=>{})])
await p.locator('.week').waitFor()
assert.equal(await p.evaluate(()=>release),newer)
await p.route('**/api/mini.php',r=>r.fulfill({status:401,json:{error:{code:'auth'}}}))
await p.evaluate(()=>refreshGames())
await p.getByText('Войдите заново').waitFor()
assert.equal(await p.evaluate(()=>expired),true)
await browser.close()
console.log('Browser PASS')
process.exit()
