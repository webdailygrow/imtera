
const $=s=>document.querySelector(s), modal=$('dialog')
const release=new URL(document.currentScript.src).searchParams.get('v')
function checkRelease(next){
 if(!next||next===release||busy||modal.open||document.hidden)return
 // Keep Telegram's launch parameters and prevent repeated reloads on a stale mirror.
 const url=new URL(location.href)
 if(url.searchParams.get('release')===next)return
 url.searchParams.set('release',next)
 location.replace(url.href)
 return true
}
const paths={phone:'M3 4h5l2 5-3 2q2 4 6 6l2-3 5 2v5Q4 21 3 4Z',chat:'M3 4h18v13H9l-6 4zM7 9h10M7 13h6',cal:'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16M8 15h3',list:'M9 6h12M9 12h12M9 18h12M3 5l1 1 2-2M3 11l1 1 2-2M3 17l1 1 2-2',user:'M4 21a8 7 0 0116 0M16 7a4 4 0 11-8 0 4 4 0 018 0',plus:'M5 12h14M12 5v14',right:'M9 6l6 6-6 6',left:'M15 6l-6 6 6 6',down:'M6 9l6 6 6-6',close:'M6 6l12 12M6 18L18 6',pin:'M12 22S4 14 4 10a8 8 0 1116 0c0 4-8 12-8 12M15 10a3 3 0 11-6 0 3 3 0 016 0',filter:'M3 7h5m4 0h9M3 17h10m4 0h4M8 5h4v4H8zM13 15h4v4h-4z',gear:'M4 7h16M4 17h16M9 4v6m6 4v6'}
const icon=k=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${paths[k]}"/></svg>`
const btn=(label,action,cls='',title='')=>`<button type="button" class="${cls}" onclick="${action}" ${title?'aria-label="'+title+'"':''}>${label}</button>`
const esc=v=>String(v).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('"','&quot;').replaceAll('>','&gt;')
const date=(n=0,base=new Date())=>{let d=new Date(base);d.setDate(d.getDate()+n);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-')}
const at=d=>new Date(d+'T12:00:00'), fmt=(d,opt={day:'numeric',month:'long'})=>at(d).toLocaleDateString('ru',opt)
let weekly=false,trainers=[]
let games=[],role=0,day=date(),page=0,kind=-1,place='',level='',timer
let slug='',myself,projects=[],pid,club='',playerGames=false,places=[],busy=false,today
const kinds=['Игра','Тренировка'],roles=['Игрок','Организатор','Админ клуба'],tabs=['Расписание','Мои записи','Управление','Профиль']
const tg=window.Telegram?.WebApp
tg?.ready()
tg?.expand()
let expired=false
function signIn(){
 expired=true
 sheet('Войдите заново','<p>Закройте приложение и нажмите «Старт» в чате бота. После входа проверьте «Мои записи».</p>'+btn('Закрыть приложение','tg?.close?.()','primary wide'))
}
async function request(data){
 const controller=new AbortController()
 const timeout=setTimeout(()=>controller.abort(),15000)
 try{
  const endpoint=data.action==='join'?'/api/mini.php?action=join':'/api/mini.php'
  const res=await fetch(endpoint,{method:'POST',signal:controller.signal,headers:{'Content-Type':'application/json'},body:JSON.stringify({...data,pid,initData:tg?.initData||''})})
  const body=await res.json().catch(()=>null)
  if(!res.ok||!body||body.error){
   const error=Error(body?.error?.message||'Нет ответа от сервера')
   error.code=res.status===401?'auth':body?.error?.code||'network'
   throw error
  }
  return body
 }catch(e){
  if(typeof e.code==='string'&&e.name==='Error')throw e
  throw Object.assign(Error('Не удалось связаться с сервером. Проверьте подключение.'),{code:'network'})
 }finally{clearTimeout(timeout)}
}
async function sync(data=null,message=''){
 if(busy)return
 revision++
 busy=true
 const joining=data?.action==='join',clubBefore=pid
 let saved=false,uncertain=false
 try{
   if(data){
    try{await request(data);saved=true}
    catch(e){
     if(!joining||e.code!=='network')throw e
     uncertain=true
     if($('#submitjoin'))$('#submitjoin').textContent='Проверяем запись…'
    }
   }
   if(!joining)modal.close()
   const result=await request({action:'list',launch:!data||data.action==='switch'})
   modal.close()
   if(pid!==result.pid||(weekly?weekStart(day)<weekStart(result.today):day<result.today)){weekly=false;day=result.today;page=0;kind=-1;level=place=''}
   ;({slug,self:myself,trainers,games,role,projects,pid,club,playerGames,places,today}=result)
   places=[...new Set(places.filter(Boolean))]
   if(!places.includes(place))place=''
   if(!role&&!playerGames&&page===2)page=0
   render()
   if(joining){
    const g=pid===clubBefore&&get(data.id),r=g&&mine(g)
    if(r&&r.n===data.n&&g.state!=='cancel')message=r.wait?'Запись подтверждена · резерв':'Запись подтверждена · основной состав'
    else {
     const retry=g&&g.state==='open'&&!r&&!data.reg?btn('Повторить запись','join('+g.id+',false,'+data.n+')','primary wide'):''
     sheet('Проверьте запись','<p>Не удалось подтвердить выбранное число мест. Сверьтесь с текущим составом.</p>'+retry+btn('Мои записи','modal.close();go(1)','soft wide'))
     return
    }
   }
   if(message)toast(message)
   if(!data)queueMicrotask(()=>checkRelease(result.release))
 }catch(e){
   modal.close()
   if(e.code==='auth')return signIn()
   const info=saved?'Изменения сохранены. Обновите расписание для проверки.':uncertain?'Связь прервалась. Проверьте «Мои записи» перед повторной заявкой.':e.message
   sheet('Расписание','<p>'+esc(info)+'</p>'+btn('Обновить','sync()','primary wide'))
 }finally{busy=false}
}
const can=g=>role===2||(role===1||playerGames)&&g.owner, get=id=>games.find(g=>g.id===id), mine=g=>g.rows.find(r=>r.me),sum=rows=>rows.reduce((n,r)=>n+r.n,0),free=g=>g.cap-g.extra-sum(g.rows.filter(r=>!r.wait))
function toast(msg){clearTimeout(timer);$('aside').textContent=msg;timer=setTimeout(()=>$('aside').textContent='',2500)}
let rosterView=null
function sheet(title,html){rosterView=null;modal.innerHTML='<div class="flex"><h2>'+esc(title)+'</h2>'+btn(icon('close'),'modal.close()','soft','Закрыть')+'</div>'+html;modal.showModal();modal.scrollTop=0}
function go(i){page=i;kind=-1;place=level='';render();scrollTo(0,0)}
function choose(){
 if(role!==2)return
 sheet('Мои проекты',projects.map(p=>btn(esc(p.name)+(+p.id===pid?' ✓':''),"sync({action:'switch',target:"+Number(p.id)+"})",+p.id===pid?'primary wide':'soft wide')).join('')+'<p>Здесь доступны клубы, в которых вы администратор.</p>')
}
function weekStart(d){return date(-((at(d).getDay()+6)%7),at(d))}
function shift(n){
 const min=weekly?weekStart(today):today
 day=date(n,at(day))
 if(day<min)day=min
 render()
}
function toggleWeek(){weekly=!weekly;if(weekly)day=weekStart(day);shift(0)}
function pickDay(delta){weekly=false;shift(delta)}
function calendar(){
let offset=weekly?0:Math.round((at(day)-at(today))/86400000)%7,week=Array.from({length:7},(_,i)=>date(i-offset,at(day)))
return `<div class="flex"><h2>${fmt(day,{month:'long',year:'numeric'}).replace(/^./,c=>c.toUpperCase())}</h2><div class="flex">${day===(weekly?weekStart(today):today)?'<button disabled aria-label="'+(weekly?'Предыдущая неделя':'Предыдущий день')+'">'+icon('left')+'</button>':btn(icon('left'),weekly?'shift(-7)':'shift(-1)','',weekly?'Предыдущая неделя':'Предыдущий день')}${btn(weekly?'День':'Неделя','toggleWeek()',weekly?'acid':'soft')}${btn(icon('right'),weekly?'shift(7)':'shift(1)','',weekly?'Следующая неделя':'Следующий день')}</div></div><div class="week">${week.map((d,i)=>d<today?'<button disabled class="inweek"><small>'+['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(d).getDay()]+'</small>'+at(d).getDate()+'</button>':btn('<small>'+['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(d).getDay()]+'</small>'+at(d).getDate()+'<i style="opacity:'+Number(games.some(g=>g.day===d&&matches(g)))+'"></i>','pickDay('+(i-offset)+')',weekly?'inweek':day===d?'on':'')).join('')}</div>
<div class="tabs">${['Все','Игры','Тренировки'].map((k,i)=>btn(k,'kind='+(i-1)+';render()',kind===i-1?'on':'')).join('')}${btn(icon('filter'),'filters()',place||level?'on':'','Фильтры')}</div>${place||level?btn(esc([place,level].filter(Boolean).join(' · '))+' ×','place=level=String();render()','soft'):''}`
}
function matches(g){return g.state!=='cancel'&&(kind<0||g.kind===kind)&&(!place||g.place===place)&&(!level||!parseLevels(g.level).length||parseLevels(g.level).includes(level))}
function card(g){
let me=mine(g),left=free(g),open=g.state==='open',status=!open?g.state==='cancel'?'Отменено':'Набор закрыт':me?me.wait?'Вы в резерве':'Вы в составе':left?'Свободно '+left+' из '+g.cap:'Только резерв'
return `<article class="game" onclick="if(!event.target.closest('button'))detail(${g.id})">${page||weekly?'<small>'+fmt(g.day)+'</small>':''}<div class="flex"><h2>${g.start} – ${g.end}</h2><span class="tag ${!open||me?.wait||!me&&!left?'warm':''}">${status}</span></div>
<h3>${esc(g.name)}</h3><small>${icon('pin')} ${esc(g.place)}${g.court?' · '+(g.kind?'Тренер: ':'')+esc(g.court):''}${parseLevels(g.level).length?' · '+esc(parseLevels(g.level).join(', ')):''}</small>
${btn(g.rows.filter(r=>!r.wait).slice(0,4).map((r,i)=>avatar(r,i)).join('')+'<b>Состав '+(g.cap-left)+'/'+g.cap+(sum(g.rows.filter(r=>r.wait))?' · Резерв '+(sum(g.rows.filter(r=>r.wait))):'')+'</b>'+icon('right'),'detail('+g.id+')','stack')}
<div class="flex footer"><div><b>${g.price.toLocaleString('ru')} ₽</b><small>за человека</small></div><div class="flex">${can(g)&&g.state!=='cancel'?btn(icon('gear'),'detail('+g.id+',true)','soft','Управление игрой'):''}${btn(me?'Моя запись':!open?'Подробнее':left?'Записаться':'В резерв',me||!open?'detail('+g.id+')':'join('+g.id+')','primary')}</div></div></article>`
}
function render(){
let list=games.filter(g=>page===0?(weekly?g.day>=day&&g.day<=date(6,at(day)):g.day===day)&&matches(g):page===1?mine(g):can(g)).sort((a,b)=>(a.day+a.start).localeCompare(b.day+b.start))
$('main').innerHTML=`<header>
<div class="flex">${slug==='sunvolley'?'<img class="logo" alt="SunVolley" src="logo.webp?v=${release}">':'<strong>Imtera</strong>'}<div class="flex">${btn(avatar(myself),'go(3)','my-avatar','Открыть профиль')}</div></div><div class="flex"><h1>${tabs[page]}</h1>${role===2?btn('Проекты '+icon('down'),'choose()','role'):''}</div></header>
<section>${page===0?calendar():''}${page===3?profile():`${(role||playerGames)&&page!==1?btn(icon('plus')+'Создать игру','edit()','acid wide'):''}${list.map(card).join('')||'<article class="empty"><h3>Здесь пока пусто</h3>'+btn('К расписанию','weekly=false;day=today;go(0)','soft wide')+'</article>'}`}</section>
<nav>${tabs.map((t,i)=>i===2&&!role&&!playerGames?'':btn(icon(['cal','list','gear','user'][i])+t,'go('+i+')',i===page?'on':'')).join('')}</nav>`
}
function profile(){
 return '<article>'+ratedPlayer(myself)+'<small>'+esc(club)+' · '+roles[role]+'</small>'+btn('Настройки','settings()','soft wide')+btn('История записей','player('+myself.player+')','primary wide')+btn('Обновить расписание','sync()','soft wide')+'</article>'
}
function settings(){
 sheet('Настройки','<h3>Пляжный волейбол</h3>'+btn((myself.skill?myself.skill+'.0 · '+skillLevels[myself.skill-1]:'Выбрать уровень')+icon('right'),'skillGuide()','primary wide')+'<p>Ваш уровень сохраняется для всех клубов в этом аккаунте.</p>'+(myself.skill?btn('Скрыть уровень','saveSkill(0)','soft wide'):''))
}
function saveSkill(skill){sync({action:'setLevel',skill},skill?'Уровень сохранён':'Уровень сброшен')}
const skillHints=[
 'Осваиваю перемещения по песку и подачу с места. После приёма пока редко удаётся направить мяч напарнику.',
 'Стабильно подаю через сетку и принимаю простую подачу в сторону напарника. Если мяч летит между нами, говорю напарнику «Я!», чтобы он понял, что я принимаю мяч. Иногда нам удаётся сыграть в три касания.',
 'Регулярно играю в три касания. После приёма выхожу на атаку, даю удобную передачу напарнику и направляю мяч в свободную зону.',
 'Подаю в выбранную зону, чередую удар и накат. Договариваюсь с напарником, кто закрывает линию и диагональ, страхую его после атаки.',
 'Сохраняю точность приёма против сложных подач. Замечаю положение блока, меняю направление удара и после защиты быстро перехожу в атаку.',
 'По ходу сета меняю тактику подачи и взаимодействие блока с защитой под конкретную пару. Даже после сложного приёма создаю варианты атаки и сохраняю точность в концовке.'
]
function eventSkills(value){
 const levels=parseLevels(value)
 if(!levels.length)return ''
 const labels=levels.map(label=>{
  const skill=skillLevels.indexOf(label)+1
  return skill?`<span><b class="skill-tone tone-${skill}">${skill}.0</b>${esc(label)}</span>`: '<span>'+esc(label)+'</span>'
 })
 return '<div class="event-skills"><small>Уровень группы</small>'+labels.join('')+'</div>'
}
function badge(skill,back){
 if(!skillLevels[skill-1])return ''
 return btn(skill+'.0','showSkill('+skill+','+back+')','skill-badge skill-tone tone-'+skill,'Уровень '+skill+'.0 · '+skillLevels[skill-1])
}
function ratedPlayer(r,game=0,manage=false){
 const open='player('+r.player+','+game+','+manage+')'
 const back=game?'()=>detail('+game+','+manage+')':'()=>modal.close()'
 return '<div class="rated">'+btn(avatar(r)+esc(r.name),open,'player-link')+badge(r.skill,back)+'</div>'
}
function showSkill(skill,back){
 sheet('Уровень игрока','<h3>'+skill+'.0 · '+esc(skillLevels[skill-1])+'</h3><p>'+skillHints[skill-1]+'</p><p>Это самооценка по клубной шкале. Изменить свой можно в профиле в разделе «Настройки».</p>'+btn('Назад','','primary wide'))
 modal.querySelector('.primary').onclick=back
}
function skillGuide(){
 sheet('Мой уровень','<h3>Пляжный волейбол · 2 × 2</h3><p>Вспомните последние несколько игр. Выберите то, что получается регулярно. Если сомневаетесь между ступенями, начните с меньшей.</p><form id="skills">'+skillLevels.map((label,i)=>`<label class="skill-option"><input type="radio" name="skill" value="${i+1}" ${myself.skill===i+1?'checked':''}><span><b>${i+1}.0 · ${label}</b><small>${skillHints[i]}</small></span></label>`).join('')+'<p>Это клубная самооценка. Она не присваивает спортивный разряд и не ограничивает запись на игры.</p><button class="primary wide" disabled>Сохранить уровень</button></form>')
 const form=$('#skills')
 form.onchange=()=>{form.querySelector('button').disabled=false}
 form.onsubmit=e=>{e.preventDefault();saveSkill(Number(new FormData(form).get('skill')))}
}
function select(label,id,items,value){return '<label>'+label+'<select id="'+id+'">'+items.map(x=>'<option value="'+esc(x)+'" '+(x===value?'selected':'')+'>'+esc(x||'Все')+'</option>').join('')+'</select></label>'}
function filters(){sheet('Фильтры',select('Площадка','loc',['',...new Set([...places,...games.map(g=>g.place).filter(Boolean)])],place)+select('Уровень','lvl',['',...new Set([...skillLevels,...games.flatMap(g=>parseLevels(g.level))])],level)+btn('Применить',"place=$('#loc').value;level=$('#lvl').value;modal.close();render()",'primary wide'))}
function join(id,admin=false,seats=1){
let g=get(id),me=admin?null:mine(g)
sheet(admin?'Добавить участника':me?'Моя запись':'Запись на занятие',`<h3>${esc(g.name)}</h3><small>${fmt(g.day)} · ${g.start} · ${esc(g.place)}</small>
<form id="joinform">${admin?'<label>Имя участника<input required maxlength="35" placeholder="Имя и фамилия" id="guest"></label>':''}
${select('Количество мест','count',[1,2,3,4,5],me?.n||seats)}<p id="cost"></p><button class="primary wide" type="button" aria-live="polite" id="submitjoin"></button></form>`)
let wait,n
function calc(){n=+$('#count').value;wait=n>free(g)+(me&&!me.wait?me.n:0);$('#cost').textContent=(wait?'Вся группа попадёт в резерв. ':'')+'Итого '+(n*g.price).toLocaleString('ru')+' ₽';$('#submitjoin').textContent=wait?'Подтвердить резерв':me?'Сохранить':admin?'Добавить':'Подтвердить запись'}
calc();$('#count').onchange=calc
const form=$('#joinform'),submit=$('#submitjoin')
form.onsubmit=e=>{e.preventDefault();submit.click()}
submit.onclick=()=>{
if(submit.disabled)return
if(busy){$('#cost').textContent='Дождитесь ответа на предыдущий запрос';return}
if(admin&&!form.reportValidity())return
calc()
let name=admin?$('#guest').value.trim():'Вы'
if(!name||admin&&g.rows.some(r=>r.name.toLowerCase()===name.toLowerCase())){$('#cost').textContent='Укажите другое имя';return}
submit.disabled=true
submit.textContent='Отправляем заявку…'
$('#count').disabled=true
sync({action:admin?'guest':'join',id,n,wait,name,reg:me?.id},wait?'Запись в резерве':'Запись сохранена')}
}
function venue(id,manage){
 const g=get(id),v=g.venue||{},chat=/^[a-zA-Z0-9_]{5,32}$/.test(v.telegram||'')?'https://t.me/'+v.telegram:''
 const link=(url,k,label)=>url?'<a href="'+esc(url)+'" target="_blank" rel="noopener noreferrer">'+icon(k)+label+'</a>':''
 const phone=/^\+?\d{7,15}$/.test(v.phone||'')?'tel:'+v.phone:''
 const booking=chat?chat+'?text='+encodeURIComponent('Здравствуйте! Хочу забронировать корт на '+fullDay(g.day)+' с '+g.start+' до '+g.end+'. Есть свободные места?'):''
 sheet(g.place,'<p>'+esc(v.address||'Адрес пока не указан')+'</p><p>'+esc(v.description||'')+'</p><div class="contacts">'+link(booking,'cal','Бронировать')+link(phone,'phone','Позвонить')+link(chat,'chat','Чат')+'</div>'+btn('К событию','detail('+id+','+manage+')','soft wide'))
}
// Demo only. Never send a simulated payment to the CRM.
const demoKey=(g,r)=>['demoPayment',pid,myself.player,g.id,r.id,r.n,g.price].join(':')
function demoPaid(g,r){
 if(!r.me||r.wait||r.paid||!g.price)return false
 try{return localStorage.getItem(demoKey(g,r))==='1'}catch{return false}
}
function checkout(id){
 const g=get(id),r=mine(g)
 sheet('Тестовая оплата','<h3>'+esc(g.name)+'</h3><p>'+r.n+' × '+g.price+' ₽ = '+(r.n*g.price).toLocaleString('ru')+' ₽</p><p>Деньги не спишутся. Отметка видна только вам на этом устройстве.</p>'+btn('Подтвердить тестовую оплату','confirmDemo('+id+')','primary wide')+btn('Назад','detail('+id+')','soft wide'))
}
function confirmDemo(id){
 const g=get(id),r=mine(g)
 try{localStorage.setItem(demoKey(g,r),'1')}catch{sheet('Оплата','<p>Не удалось сохранить тестовую отметку на устройстве.</p>');return}
 detail(id)
}
function detail(id,manage=false){
let g=get(id),me=mine(g),open=g.state==='open',admin=manage&&can(g)&&g.state!=='cancel'
let rows=[false,true].map(wait=>'<h3>'+(wait?'Резерв':'Основной состав')+' · '+sum(g.rows.filter(r=>r.wait===wait))+'</h3>'+(g.rows.map((r,i)=>r.wait!==wait?'':`<div class="flex person">${ratedPlayer(r,id,admin)}<span>${r.n>1?'× '+r.n:''} ${r.paid?'<b class="paid" aria-label="Оплачено" title="Оплачено">✓</b>':demoPaid(g,r)?'<b class="paid" aria-label="Тестовая оплата">✓</b>':''}</span>${admin?btn('Изменить','person('+id+','+i+')','soft'):''}</div>`).join('')||'<small>Пока никого</small>')).join('')
sheet(g.name,`<p>${kinds[g.kind]} · ${fmt(g.day)} · ${g.start} – ${g.end} · ${g.price} ₽</p>
${eventSkills(g.level)}
${btn(icon('pin')+esc(g.place)+icon('right'),'venue('+id+','+admin+')','soft wide')}${g.court?'<p>'+esc(g.court)+'</p>':''}
${admin?btn('Редактировать','edit('+id+')','soft wide')+ (open?btn('+ Добавить участника','join('+id+',true)','acid wide'):''):can(g)&&g.state!=='cancel'?btn('Управление игрой','detail('+id+',true)','soft wide'):''}
${rows}${admin?btn(open?'Закрыть запись':'Открыть запись','toggle('+id+')','soft wide')+btn('Отменить игру','cancelGame('+id+')','danger wide'):g.state==='cancel'?'<p>Событие отменено</p>':(me&&!me.wait&&!me.paid&&g.price>0&&!demoPaid(g,me)?btn('Оплатить','checkout('+id+')','primary wide'):'')+(open&&me?.paid?'':open?btn(me?'Изменить число мест':free(g)?'Записаться':'Встать в резерв','join('+id+')','primary wide'):'<p>Запись закрыта</p>')+(me?btn('Отменить запись','removeRow('+id+','+g.rows.indexOf(me)+')','danger wide'):'')}`)
rosterView={id,manage}
}
function person(id,i){
let g=get(id),r=g.rows[i]
sheet(r.name,'<p>Мест в заявке — '+r.n+'</p>'+(r.wait&&r.n>free(g)?'<p>Недостаточно мест для перевода в основу</p>':btn(r.wait?'В основной состав':'В резерв','move('+id+','+i+')','primary wide'))+(role===2?btn(r.paid?'Снять оплату':'Отметить оплату','paid('+id+','+i+')','soft wide'):'')+btn('Снять участника','removeRow('+id+','+i+')','danger wide'))
}
function paid(id,i){const r=get(id).rows[i];sync({action:'paid',id,reg:r.id,paid:!r.paid},'Сохранено')}
function move(id,i){const r=get(id).rows[i];sync({action:r.wait?'active':'reserve',id,reg:r.id},'Состав обновлён')}
function removeRow(id,i){sheet('Отменить запись?', '<p>'+esc(get(id).rows[i].name)+' · '+esc(get(id).name)+'</p>'+btn('Да, отменить','dropRow('+id+','+i+')','danger wide')+btn('Оставить','modal.close()','soft wide'))}
function dropRow(id,i){sync({action:'leave',id,reg:get(id).rows[i].id},'Запись отменена')}
function toggle(id){sync({action:get(id).state==='open'?'closed':'open',id},'Статус изменён')}
function cancelGame(id){sheet('Отменить игру?',btn('Да, отменить',"sync({action:'cancelled',id:"+id+"},'Игра отменена')",'danger wide')+btn('Оставить','modal.close()','soft wide'))}
function edit(id){
const key=crypto.getRandomValues(new Uint32Array(4)).join('-')
let g=get(id)||{day:day<today?today:day,start:'19:00',end:'21:00',name:'Пляжный волейбол',kind:0,place:places[0]||'',court:'Корт 1',level:'Любой',price:1500,cap:8,rows:[],owner:true,state:'open'}
let field=(label,k,type='text',attrs='')=>`<label>${label}<input required id="${k}" type="${type}" value="${esc(g[k])}" ${attrs}></label>`
sheet(id?'Редактирование':'Создать игру',`<form id="eventform">${select('Тип','kind',role?kinds:['Игра'],kinds[g.kind])}<small>Создание игры не бронирует площадку.</small>${field('Название','name','text','maxlength="70"')}${field('Дата','day','date','min="'+today+'"')}<div class="time-pair">${field('Начало','start','time')}${field('Конец','end','time')}</div>
${places.length?select('Площадка','place',g.place&&!places.includes(g.place)?[g.place,...places]:places,g.place):field('Площадка','place')}
<div id="courtWrap">${field('Корт','court','text','maxlength="60"')}</div>
<div id="trainerWrap"><label>Тренер<select id="coach"><option value="">Без тренера</option>${[...new Set([...trainers,...(g.kind===1&&g.court?[g.court]:[])])].map(t=>'<option '+(g.kind===1&&g.court===t?'selected':'')+'>'+esc(t)+'</option>').join('')}</select></label>${trainers.length?'':'<small>Добавьте специалистов в настройках клуба в ЛК.</small>'}</div>
<div class="skill-picker" id="skillPicker"></div>
<div class="flex">${field('Цена, ₽','price','number','min="0" max="999999"')}${field('Мест','cap','number','max="200" min="'+Math.max(1,g.cap-free(g))+'"')}</div>
<p id="error" style="color:#b33928"></p><button class="primary wide">${id?'Сохранить':'Создать игру'}</button></form>`)
mountLevels($('#skillPicker'),g.level)
if(g.kind===1)$('#court').value='Корт 1'
function updateKind(){
 const training=$('#kind').value===kinds[1]
 $('#trainerWrap').hidden=!training
 $('#courtWrap').hidden=training
 $('#court').disabled=training
 $('#coach').disabled=!training
}
$('#kind').onchange=()=>{
 const title=$('#name')
 if(!title.value.trim()||['Пляжный волейбол','Тренировка'].includes(title.value.trim()))
  title.value=$('#kind').value===kinds[1]?'Тренировка':'Пляжный волейбол'
 updateKind()
}
updateKind()
$('#eventform').onsubmit=e=>{
e.preventDefault()
let data=Object.fromEntries([...modal.querySelectorAll('#eventform input[id]:enabled,#eventform select:enabled')].map(el=>[el.id,el.value.trim()]))
data.level=$('#skillPicker').dataset.value
if(data.kind===kinds[1])data.court=data.coach
if(data.end<=data.start||!data.name||(data.kind===kinds[0]&&!data.court)){$('#error').textContent='Проверьте название, корт и время окончания';return}
data.kind=kinds.indexOf(data.kind)
weekly=false;day=data.day
page=0;kind=-1;level=place=''
sync({...data,id,key,action:id?'update':'create'},id?'Изменения сохранены':'Игра создана')
}}
// Ignore an in-flight read if a write or another dialog superseded it.
let revision=0,refreshing=false
async function refreshGames(){
 if(expired||document.hidden||busy||refreshing||!pid||(modal.open&&!rosterView))return
 const version=revision,view=modal.open?rosterView:null
 refreshing=true
 try{
  const next=await request({action:'list'})
  if(busy||version!==revision||(modal.open?rosterView:null)!==view||(modal.open&&!view))return
  if(checkRelease(next.release))return
  if(next.pid!==pid||next.role!==role||next.playerGames!==playerGames||next.today!==today){await sync();return}
  trainers=next.trainers
  if(next.self.skill===myself.skill&&JSON.stringify(next.games)===JSON.stringify(games)&&JSON.stringify(next.places)===JSON.stringify(places))return
  myself=next.self
  games=next.games
  places=[...new Set(next.places.filter(Boolean))]
  if(!places.includes(place))place=''
  render()
  if(view){if(get(view.id))detail(view.id,view.manage);else modal.close()}
 }catch(e){if(e.code==='auth'&&!busy&&version===revision&&!modal.open)signIn();else toast(e.message)}finally{refreshing=false}
}
setInterval(refreshGames,15000)
document.addEventListener('visibilitychange',refreshGames)
window.addEventListener('pageshow',e=>{if(e.persisted)refreshGames()})
sync()

function avatar(r,i=0){
 const colors=['#f7e38b','#ffddba','#ddd9ff','#fae5a8']
 return `<span class="avatar" style="background:${colors[i%4]}">${esc(Array.from(r.name||'?')[0])}${r.photo?'<img loading="lazy" alt="" referrerpolicy="no-referrer" src="'+esc(r.photo)+'" onerror="this.remove()">':''}</span>`
}
const fullDay=d=>fmt(d,{day:'numeric',month:'short',year:'numeric'})
const line=(title,sub)=>'<div class="profile-row"><b>'+esc(title)+'</b><small>'+esc(sub)+'</small></div>'
async function player(id,game=0,manage=false){
 try{
  const d=await request({action:'profile',player:id})
  const me=id===myself.player
  const events=d.events.map(e=>line(e.title||(e.kind==='game'?'Игра':'Тренировка'),fullDay(e.d)+' · '+e.time_start)).join('')
  sheet('Профиль игрока',`<div class="player-hero"><div class="rated">${avatar(me?myself:d)}${badge(d.skill,'()=>player('+id+','+game+','+manage+')')}</div><div><h2>${esc(me?myself.name:d.name)}</h2><small>${esc(club)}</small>${d.skill?'<small>'+esc(skillLevels[d.skill-1])+'</small>':''}</div></div>
    <h3>История записей</h3><p>Игры · ${d.counts.game} &nbsp; Тренировки · ${d.counts.training}</p>
    ${events?'<small>Последние записи в основном составе</small>'+events:'<p>Пока нет прошедших занятий.</p>'}
    ${d.tournaments.length?'<h3>Турниры</h3>'+d.tournaments.map(t=>line(t.name,fullDay(t.day))).join(''):''}
    ${d.partners.length?'<h3>Напарники</h3>'+d.partners.map(p=>btn(avatar(p)+esc(p.name),'player('+p.player+','+game+','+manage+')','player-link')).join(''):''}
    ${game?btn('К составу','detail('+game+','+manage+')','primary wide'):''}`)
 }catch(e){toast(e.message)}
}
