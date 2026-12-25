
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
const paths={wallet:'M20 11V9a2 2 0 0 0-2-2H5a2 2 0 0 1 0-4h12v4M3 5v13a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2v-2M22 11h-5a2.5 2.5 0 0 0 0 5h5z',whistle:'M8 9a6 6 0 1 0 6 6l8-2V9h-9v2h-3V9zM8 13a2 2 0 1 0 0 4 2 2 0 1 0 0-4M7 5 6 3m5 2V2m4 3 1-2',note:'M5 3h14v18H5zM9 8h6M9 12h6M9 16h3',phone:'M3 4h5l2 5-3 2q2 4 6 6l2-3 5 2v5Q4 21 3 4Z',chat:'M3 4h18v13H9l-6 4zM7 9h10M7 13h6',cal:'M4 5h16v16H4z M8 3v4m8-4v4M4 10h16M8 15h3',list:'M9 6h12M9 12h12M9 18h12M3 5l1 1 2-2M3 11l1 1 2-2M3 17l1 1 2-2',user:'M4 21a8 7 0 0116 0M16 7a4 4 0 11-8 0 4 4 0 018 0',plus:'M5 12h14M12 5v14',right:'M9 6l6 6-6 6',left:'M15 6l-6 6 6 6',down:'M6 9l6 6 6-6',close:'M6 6l12 12M6 18L18 6',pin:'M12 22S4 14 4 10a8 8 0 1116 0c0 4-8 12-8 12M15 10a3 3 0 11-6 0 3 3 0 016 0',filter:'M3 7h5m4 0h9M3 17h10m4 0h4M8 5h4v4H8zM13 15h4v4h-4z',gear:'M4 7h16M4 17h16M9 4v6m6 4v6'}
const icon=k=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="${paths[k]}"/></svg>`
const btn=(label,action,cls='',title='')=>`<button type="button" class="${cls}" onclick="${action}" ${title?'aria-label="'+title+'"':''}>${label}</button>`
const esc=v=>String(v).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('"','&quot;').replaceAll('>','&gt;')
const date=(n=0,base=new Date())=>{let d=new Date(base);d.setDate(d.getDate()+n);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-')}
const at=d=>new Date(d+'T12:00:00'), fmt=(d,opt={day:'numeric',month:'long'})=>at(d).toLocaleDateString('ru',opt)
let kidsTrainer=null,trainers=[],meetings=[],eventCourts=null
let games=[],role=0,day=date(),page=0,kind=-1,place='',level='',timer
let slug='',myself,projects=[],pid,club='',playerGames=false,places=[],busy=false,today
const kinds=['Игра','Тренировка','Тренировка (детская)'],roles=['Игрок','Организатор','Админ клуба'],tabs=['Расписание','Мои записи','Управление','Профиль','Главная']
let tg=window.Telegram?.WebApp
const launchData=new URLSearchParams(location.hash.slice(1)).get('tgWebAppData')||''
function connectTelegram(){
 tg=window.Telegram?.WebApp
 try{tg?.ready();tg?.expand()}catch{}
}
window.addEventListener('telegram-sdk-loaded',connectTelegram,{once:true})
function initialCourt(){
 const params=new URLSearchParams(location.search)
 const start=tg?.initDataUnsafe?.start_param||new URLSearchParams(launchData||tg?.initData||'').get('start_param')||params.get('tgWebAppStartParam')
 const token=params.get('court')||start?.match(/^court_([a-f0-9]{24})$/)?.[1]||''
 return /^[a-f0-9]{24}$/.test(token)?token:''
}
connectTelegram()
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
  const res=await fetch(endpoint,{method:'POST',signal:controller.signal,headers:{'Content-Type':'application/json'},body:JSON.stringify({...data,pid,initData:launchData||tg?.initData||''})})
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
   const initial=!data&&!myself
   const eventLink=initial&&/^(?:pay_|event_|game_[1-9][0-9]{0,18}_)[a-f0-9]{24}$/.test(new URLSearchParams(launchData||tg?.initData||'').get('start_param')||'')
   const query={action:'list',launch:!data||data.action==='switch',eventLink,courtLink:initial&&!eventLink?initialCourt():undefined}
   let result
   try{result=await request(query)}
   catch(e){
    if(!initial||e.code!=='network')throw e
    await new Promise(resolve=>setTimeout(resolve,600))
    result=await request(query)
   }
   modal.close()
   if(pid!==result.pid||day<result.today){day=result.today;page=4;kind=-1;level=place=''}
   meetings=result.groups||[]
   ;({slug,self:myself,kidsTrainer,trainers,eventCourts,games,role,projects,pid,club,playerGames,places,today}=result)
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
   if(joining&&data.reg&&get(data.id))detail(data.id)
   if(data?.action==='paid'&&get(data.id))detail(data.id,true)
   if(message)toast(message)
   if(eventLink){
    if(result.eventLink&&get(result.eventLink)){
     detail(result.eventLink)
     if(result.paymentLink)paymentEntry(result.eventLink)
    }
    else sheet('Событие недоступно','<p>Игра завершена, отменена или ссылка устарела.</p>'+btn('К расписанию','modal.close();day=today;go(0)','soft wide'))
   }else if(!data) courts.launch(result.courtLink)
   if(!data)queueMicrotask(()=>checkRelease(result.release))
 }catch(e){
   if(!saved&&data?.courtIds&&e.code==='court'&&modal.open&&$('#eventform')){
    $('#error').textContent=e.message
    $('#place').onchange()
    return
   }
   modal.close()
   if(e.code==='auth')return signIn()
   const info=saved?'Изменения сохранены. Обновите расписание для проверки.':uncertain?'Связь прервалась. Проверьте «Мои записи» перед повторной заявкой.':e.message
   sheet('Расписание','<p>'+esc(info)+'</p>'+btn('Обновить','sync()','primary wide'))
 }finally{busy=false}
}
const can=g=>role===2||(role===1||playerGames)&&g.owner, get=id=>games.find(g=>g.id===id), mine=g=>g.rows.find(r=>r.me),sum=rows=>rows.reduce((n,r)=>n+r.n,0),free=g=>g.cap-g.extra-sum(g.rows.filter(r=>!r.wait))
function toast(msg){clearTimeout(timer);$('aside').textContent=msg;timer=setTimeout(()=>$('aside').textContent='',2500)}
let rosterView=null
function sheet(title,html,tools='',levels=''){
 rosterView=null
 const badges=eventSkills(levels)
 const heading=(badges?'<h2 tabindex="-1" autofocus style="outline:none">':'<h2>')+esc(title)+'</h2>'
 const header=badges?'<div class="event-heading">'+heading+badges+'</div>':heading
 const hint=badges?'<div id="levelHint" role="status" hidden></div>':''
 modal.innerHTML='<div class="flex">'+header+'<div class="sheet-actions">'+tools+btn(icon('close'),'modal.close()','soft','Закрыть')+'</div></div>'+hint+html
 modal.showModal()
 if(badges)modal.querySelector('.event-heading h2').focus({preventScroll:true})
 modal.scrollTop=0
}
function go(i){feed=null;page=i;kind=-1;place=level='';render();scrollTo(0,0)}
function choose(){
 if(role!==2)return
 sheet('Мои проекты',projects.map(p=>btn(esc(p.name)+(+p.id===pid?' ✓':''),"sync({action:'switch',target:"+Number(p.id)+"})",+p.id===pid?'primary wide':'soft wide')).join('')+'<p>Здесь доступны клубы, в которых вы администратор.</p>')
}
function selectScheduleDate(value){feed=null;day=value;kind=-1;place=level=''}
function shift(n){
 day=date(n,at(day))
 if(day<today)day=today
 resetSchedule()
}
function calendar(){
let offset=Math.round((at(day)-at(today))/86400000)%7,week=Array.from({length:7},(_,i)=>date(i-offset,at(day)))
return `<div class="flex"><h2>${fmt(day,{month:'long',year:'numeric'}).replace(/^./,c=>c.toUpperCase())}</h2><div class="flex">${day===today?'<button disabled aria-label="Предыдущий день">'+icon('left')+'</button>':btn(icon('left'),'shift(-1)','','Предыдущий день')}${btn(icon('right'),'shift(1)','','Следующий день')}</div></div><div class="week">${week.map((d,i)=>d<today?'<button disabled class="inweek"><small>'+['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(d).getDay()]+'</small>'+at(d).getDate()+'</button>':btn('<small>'+['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(d).getDay()]+'</small>'+at(d).getDate()+'<i style="opacity:'+Number(games.some(g=>g.day===d&&matches(g))||meetings.some(g=>g.d===d&&courtMatch(g)))+'"></i>','shift('+(i-offset)+')',day===d?'on':'')).join('')}</div>
<div class="tabs">${['Все','Игры','Тренировки'].map((k,i)=>btn(k,'kind='+(i-1)+';resetSchedule()',kind===i-1?'on':'')).join('')}${btn(icon('filter'),'filters()',place||level?'on':'','Фильтры')}</div>${place||level?btn(esc([place,level].filter(Boolean).join(' · '))+' ×','place=level=String();resetSchedule()','soft'):''}`
}
// The API already returns future events. Mount only the next few dates as needed.
let feed=null,feedFrame=0
function resetSchedule(){
 feed=null
 render()
 scrollTo(0,Math.min(scrollY,$('main>section').offsetTop))
}
function buildFeed(){
 const keep=feed&&feed.day===day&&feed.pid===pid&&feed.start>=today
 const start=keep?feed.start:day
 const days=new Map()
 function add(d,item){
  if(d<start)return
  if(!days.has(d))days.set(d,[])
  days.get(d).push(item)
 }
 for(const g of games)if(matches(g))add(g.day,g)
 for(const g of meetings)if(courtMatch(g))add(g.d,{meeting:g,start:String(g.start_hour).padStart(2,'0')+':00'})
 if(!days.has(start))days.set(start,[])
 const dates=[...days.keys()].sort()
 const count=keep?Math.max(feed.count,dates.indexOf(day)+1):3
 feed={pid,start,day,days,dates,count:0}
 appendDays(count)
 queueFeed()
}
function appendDays(count){
 const {dates,days}=feed
 const batch=dates.slice(feed.count,feed.count+count)
 if(!batch.length)return
 const html=batch.map(d=>{
  const list=days.get(d).sort((a,b)=>a.start.localeCompare(b.start))
  const heading=fmt(d,{weekday:'long',day:'numeric',month:'long'}).replace(/^./,c=>c.toUpperCase())
  return `<div class="feed-day" data-date="${d}"><h3>${heading}</h3>${list.map(g=>g.meeting?courts.card(g.meeting):card(g)).join('')||'<p class="no-events" style="text-align:center;padding:18px 0;opacity:.72">На выбранную дату нет событий</p>'}</div>`
 }).join('')
 $('#feed').insertAdjacentHTML('beforeend',html)
 feed.count+=batch.length
}
function queueFeed(){
 if(page!==0||feedFrame)return
 feedFrame=requestAnimationFrame(()=>{
  feedFrame=0
  const root=$('#feed'),bar=$('#calendar')
  if(!feed||!root||!feed.count||modal.open)return
  if(root.getBoundingClientRect().bottom<innerHeight+Math.max(800,innerHeight)&&feed.count<feed.dates.length){
   appendDays(3)
   queueFeed()
  }
  let active=feed.start
  const line=bar.getBoundingClientRect().bottom+48
  for(const group of root.children){
   if(group.getBoundingClientRect().top>line)break
   active=group.dataset.date
  }
  if(scrollY>2&&scrollY+innerHeight>=document.documentElement.scrollHeight-2)active=feed.dates[feed.count-1]
  if(day!==active){
   day=feed.day=active
   bar.innerHTML=calendar()
  }
 })
}
window.addEventListener('scroll',queueFeed,{passive:true})
window.addEventListener('resize',queueFeed)
modal.addEventListener('close',queueFeed)
function rosterPreview(rows,used,cap,reserve,action){
 const photos=rows.slice(0,4).map((r,i)=>avatar(r,i)).join('')
 return btn(photos+'<b>Состав '+used+'/'+cap+(reserve?' · Резерв '+reserve:'')+'</b>'+icon('right'),action,'stack')
}
function matches(g){return g.state!=='cancel'&&(kind<0||g.kind===kind)&&(!place||g.place===place)&&(!level||!parseLevels(g.level).length||parseLevels(g.level).includes(level))}
function card(g){
let me=mine(g),left=free(g),open=g.state==='open',status=!open?g.state==='cancel'?'Отменено':'Набор закрыт':me?me.wait?'Вы в резерве':'Вы в составе':left?'Свободно '+left+' из '+g.cap:'Только резерв'
return `<article class="game" onclick="if(!event.target.closest('button'))detail(${g.id})">${page?'<small>'+fmt(g.day)+'</small>':''}<div class="flex"><h2>${g.start} – ${g.end}</h2><span class="tag ${!open||me?.wait||!me&&!left?'warm':''}">${status}</span></div>
<h3>${esc(g.name)}</h3><small>${icon('pin')} ${esc(g.place)}${g.court?' · '+(g.kind?'Тренер: ':'')+esc(g.court):''}${parseLevels(g.level).length?' · '+esc(parseLevels(g.level).join(', ')):''}</small>
${rosterPreview(g.rows.filter(r=>!r.wait),g.cap-left,g.cap,sum(g.rows.filter(r=>r.wait)),'detail('+g.id+')')}
<div class="flex footer"><div><b>${g.price.toLocaleString('ru')} ₽</b><small>за человека</small></div><div class="flex">${can(g)&&g.state!=='cancel'?btn(icon('gear'),'detail('+g.id+',true)','soft','Управление игрой'):''}${btn(me?'Моя запись':!open?'Подробнее':left?'Записаться':'В резерв',me||!open?'detail('+g.id+')':'join('+g.id+')','primary')}</div></div></article>`
}
function courtMatch(g){return g.visibility!=='rent' && matches({kind:0,place:g.place,level:g.levels})}
Object.assign(paths,{
 pencil:'M15 5l4 4M4 16L17 3a2.8 2.8 0 014 4L8 20l-5 1z',
 home:'M3 10L12 3l9 7v11h-6v-7H9v7H3z',
 mail:'M3 5h18v14H3z M3 6l9 7 9-7',
 team:'M15 21v-2a6 6 0 00-12 0v2 M9 3a4 4 0 100 8 4 4 0 000-8 M17 4a4 4 0 010 7 M18 14q4 2 3 7',
 court:'M2 5h20v14H2z M12 3v18 M7 5v14 M17 5v14',
 trophy:'M7 3h10v6a5 5 0 01-10 0z M7 5H3q0 7 5 7 M17 5h4q0 7-5 7 M12 14v6 M8 21h8',
 train:'M2 10v4 M5 7v10 M8 5v14 M8 12h8 M16 5v14 M19 7v10 M22 10v4'
})
const homeTitles=['Мои игры','Тренировки','Бронирования','Турниры','Приглашения','Заявки на участие','Мои заявки']
function personalEvents(){
 const rows=[]
 for(const g of games){
  const r=mine(g)
  if(!r||g.state==='cancel')continue
  rows.push({date:g.day,time:g.start.slice(0,5)+'–'+g.end.slice(0,5),name:g.name,place:g.place,
   status:r.wait?'Резерв':'В составе',type:/турнир/i.test(g.name)?3:g.kind,open:'detail('+g.id+')'})
 }
 for(const g of meetings){
  const joined=g.roster.some(r=>r.player===myself.player),rent=g.visibility==='rent'
  const h=x=>String(x).padStart(2,'0')+':00'
  const item={date:g.d,time:h(g.start_hour)+'–'+h(+g.start_hour + +g.duration),
   name:rent?'Аренда корта':g.visibility==='private'?'Закрытая игра':'Открытая игра',
   place:g.place+(+g.flexible?'':' · '+g.court),open:'courts.show('+g.id+')'}
  if(joined)rows.push({...item,type:rent?2:0,status:g.state==='booked'?'Корт забронирован':'Без брони',booked:g.state==='booked'})
  if(g.invited)rows.push({...item,type:4,status:'Приглашение'})
  if(g.requests?.length)rows.push({...item,type:5,status:'Заявки · '+g.requests.length,count:g.requests.length})
  if(g.requested)rows.push({...item,type:6,status:'На рассмотрении'})
 }
 return rows.sort((a,b)=>(a.date+a.time).localeCompare(b.date+b.time))
}
const personalFilter=(r,i)=>r.type===i||i===2&&r.booked
function eventLink(r){
 const when=r.date===today?'Сегодня':r.date===date(1,at(today))?'Завтра':fmt(r.date)
 return btn('<span><small>'+esc(when)+' · '+esc(r.time)+'</small><strong>'+esc(r.name)+'</strong><small>'+esc(r.place)+'</small><span class="tag">'+r.status+'</span></span>'+icon('right'),r.open,'event-link')
}
function homeList(i){
 const items=personalEvents().filter(r=>personalFilter(r,i))
 let html=items.map(eventLink).join('')
 if(i===4)html+=(items.length?'':'<p>Здесь появятся приглашения, которые вы открыли в Telegram.</p>')+btn('Ввести код приглашения','courts.enter()','primary wide')
 else if(i===2)html+=btn('Выбрать корт','modal.close();day=today;courts.switchTab(0)','primary wide')
 else if(i===3)html+=btn('История турниров','tournamentHistory()','primary wide')
 else if(i<2)html+=btn(i?'Найти тренировку':'Найти игру','modal.close();day=today;go(0);kind='+i+';render()','primary wide')
 sheet(homeTitles[i],(items.length||i===4?'':'<p>Предстоящих записей пока нет.</p>')+html)
}
async function tournamentHistory(){
 try{
  const data=await request({action:'profile',player:myself.player})
  sheet('История турниров',data.tournaments.map(t=>line(t.name,fullDay(t.day))).join('')||'<p>Здесь появятся прошедшие турниры.</p>')
 }catch(e){toast(e.message)}
}
function openCamp(event,link){
 if(!tg?.openLink)return
 try{tg.openLink(link.href);event.preventDefault()}catch{}
}
function home(){
 const camp=slug==='sunvolley'
 const rows=personalEvents(),next=rows.find(r=>r.type<4&&r.status!=='Резерв')
 const count=i=>rows.filter(r=>personalFilter(r,i)).reduce((n,r)=>n+(r.count||1),0)
 const badge=i=>count(i)?'<b>'+count(i)+'</b>':''
 const shortcut=(i,k,cls)=>btn(icon(k)+'<span>'+homeTitles[i]+'</span>'+badge(i)+(cls==='inbox'?icon('right'):''),'homeList('+i+')',cls)
 const inbox=`${shortcut(4,'mail','inbox')}${count(5)?shortcut(5,'team','inbox'):''}${count(6)?shortcut(6,'list','inbox'):''}`
 return `<div class="home">
 <div class="flex"><h2>${next?'Ближайшее событие':'Выберите день'}</h2>${btn('Расписание '+icon('right'),'day=today;go(0)','home-more')}</div>
 ${next?eventLink(next):'<div class="week">'+Array.from({length:7},(_,i)=>{const d=date(i,at(today));return btn('<small>'+['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(d).getDay()]+'</small>'+at(d).getDate(),'day=date('+i+',at(today));go(0)',i?'':'on')}).join('')+'</div>'}
 ${camp?'':inbox}
 ${camp?'<a class="home-banner" href="https://sunvolley.ru/camp-vietnam/" target="_blank" rel="noopener noreferrer" onclick="openCamp(event,this)"><span><strong>Кэмп во Вьетнаме</strong><span>Нячанг · 19–28 февраля</span><b>Подробнее ↗</b></span>':'<button class="home-banner" onclick="day=today;courts.switchTab(0)"><span><strong>Свободные корты</strong><span>Выбрать время →</span></span>'}
 <svg viewBox="0 0 148 90" aria-hidden="true"><circle cx="94" cy="48" r="41" fill="#ffbd63"/><path fill="#e4ac53" d="M0 90L148 47V90Z"/><path d="M10 90l91-33 47 7M64 90l65-29" stroke="#fff7da" stroke-width="2" fill="none"/><g stroke="#34312b"><path d="M40 87V33m88 24V18" stroke-width="3"/><path d="M40 37l88-15v14L40 57zM40 44l88-17M40 51l88-19M50 35v20m10-21v18m10-20v18m10-20v18m10-20v18m10-19v15m10-17v15m10-16v14" fill="none"/></g></svg>${camp?'</a>':'</button>'}
 ${camp?inbox:''}
 <div class="home-grid">${['team','train','court','trophy'].map((k,i)=>shortcut(i,k,'tile')).join('')}</div>
 ${camp&&role?btn(icon('court')+'Свободные корты','day=today;courts.switchTab(0)','soft wide'):''}
 ${btn(icon('plus')+'Создать игру',role?'day=today;edit()':'day=today;courts.plan(0,true)','acid wide')}
 ${role||playerGames?btn(icon('gear')+'Управление','go(2)','soft wide'):''}</div>`
}

function myBookings(){
 const items=personalEvents()
 if(items.some(r=>r.booked))return btn(icon('cal')+'Мои бронирования','courts.switchTab(2)','soft wide')
 return btn(icon('plus')+'Создать игру','day=today;courts.plan(0,true)','soft wide')+
  items.filter(r=>r.booked===false||r.type===6).map(eventLink).join('')
}
function render(){
if(page!==0)feed=null
const list=page===1||page===2?games.filter(g=>page===1?mine(g):can(g)).sort((a,b)=>(a.day+a.start).localeCompare(b.day+b.start)):[]
const switcher=role===2?btn('Проекты '+icon('down'),'choose()','role'):''
$('main').innerHTML=`<header class="${page===4?'home-head':''}">
<div class="flex">${slug==='sunvolley'?'<img class="logo" alt="SunVolley" src="logo.webp?v=${release}">':'<strong>Imtera</strong>'}<div class="flex">${page===4?switcher:''}${btn(avatar(myself),'go(3)','my-avatar','Открыть профиль')}</div></div>${page===4?'':'<div class="flex"><h1>'+tabs[page]+'</h1>'+switcher+'</div>'}</header>
<section>${page===0?'<div id="calendar">'+calendar()+'</div>':''}${page===1?myBookings():''}${page===4?home():page===3?profile():`${role&&(page===0||page===2)?btn(icon('plus')+'Создать игру','edit()','acid wide'):''}${page===0?'<div id="feed"></div>':list.map(card).join('')||(page===1&&personalEvents().some(r=>r.booked!==undefined||r.type===6)?'':'<article class="empty"><h3>Здесь пока пусто</h3>'+btn('К расписанию','day=today;go(0)','soft wide')+'</article>')}`}</section>
<nav>${[4,0,1,3].map(i=>btn(icon(['cal','list','gear','user','home'][i])+tabs[i],'go('+i+')',i===page?'on':'')).join('')}</nav>`
if(page===0)buildFeed()
if(page===4){
 const create=$('.home .acid')
 if(create.getBoundingClientRect().bottom>$('nav').getBoundingClientRect().top-6)
  $('.home').children[1].after(create)
}
}
function profile(){
 return '<article>'+ratedPlayer(myself)+'<small>'+esc(club)+' · '+roles[role]+'</small>'+btn('Настройки','settings()','soft wide')+btn('Уведомления'+icon('right'),'ownerNotices(true)','soft wide')+btn('История записей','player('+myself.player+')','soft wide')+btn('База знаний'+icon('right'),'knowledge()','soft wide')+btn('Обновить расписание','sync()','soft wide')+'</article>'
}
let reportVersion=0
async function loadReport(){
 const box=$('#reportBody'),days=Number($('#reportDays').value),version=++reportVersion
 box.textContent='Загружаем статистику…'
 try{
  const result=await request({action:'projectStats',days})
  if(!result.html)throw Error()
  if(version===reportVersion)box.innerHTML=result.html
 }catch(e){if(version===reportVersion)box.textContent='Не удалось загрузить статистику. Выберите период ещё раз.'}
}
function showReport(){
 if(role!==2)return
 sheet('Статистика проекта','<p>'+esc(club)+'</p><label>Период <select id="reportDays" onchange="loadReport()"><option value="7">7 дней</option><option value="30" selected>30 дней</option><option value="90">90 дней</option></select></label><div id="reportBody" aria-live="polite"></div>'+btn('К настройкам','settings()','soft wide'))
 loadReport()
}
function settings(){
 sheet('Настройки','<h3>Пляжный волейбол</h3>'+btn((myself.skill?skillNumber(myself.skill)+' · '+skillName(myself.skill):'Выбрать уровень')+icon('right'),'skillGuide()','primary wide')+'<p>Ваш уровень сохраняется для всех клубов в этом аккаунте.</p>'+(myself.skill?btn('Скрыть уровень','saveSkill(0)','soft wide'):'')+(role===2?btn('Статистика проекта'+icon('right'),'showReport()','soft wide')+btn('Уведомления'+icon('right'),'ownerNotices()','soft wide'):''))
}
async function shareEvent(id){
 if(role!==2)return
 const project=pid,selected=new Set(),reports=new Map()
 sheet('Поделиться','<div id="shareEvent"><div id="targets">Загрузка групп…</div><button class="primary wide" disabled id="publishCards">Опубликовать</button><button class="soft wide" id="newChat">Опубликовать по ссылке</button><small>Добавьте @daily_appbot в группу со своего аккаунта. Группа появится автоматически, темы — по мере активности.</small><p role="status" style="overflow-wrap:anywhere"></p><details><summary style="padding:8px 0;cursor:pointer;font-size:14px">Добавить вручную</summary><p>Добавьте @daily_appbot в группу. В Telegram скопируйте ссылку на сообщение внутри нужной темы и вставьте сюда.</p><input type="url" aria-label="Ссылка на сообщение" placeholder="https://t.me/c/…" style="width:100%"><input aria-label="Название темы" maxlength="80" placeholder="Название темы, если есть" style="width:100%;margin-top:8px"><button class="soft wide">Сохранить</button><small>Если нет ссылки, отправьте один раз от своего имени в нужном чате или теме команду <b>/connect@daily_appbot</b> и обновите список. Без права удаления команда останется в чате.</small><button class="soft wide">Обновить список</button></details></div>')
 const root=$('#shareEvent'),list=$('#targets'),note=root.querySelector('p'),details=root.querySelector('details')
 const [publish,first,save,refresh]=root.querySelectorAll('button'),[link,topic]=root.querySelectorAll('input')
 const key=d=>d.chat_id+':'+d.thread_id
 let rows=[],busy=false
 const api=(op,data={})=>{
  if(pid!==project)throw Error('Клуб изменился. Откройте событие заново.')
  return request({action:'groupChats',op,id,...data})
 }
 function update(){
  publish.style.display=rows.length?'':'none'
  publish.disabled=busy||!selected.size
  publish.textContent='Опубликовать'+(selected.size?' · '+selected.size:'')
 }
 function renderTargets(){
  list.replaceChildren()
  list.style.cssText='max-height:40vh;overflow-y:auto;margin:6px 0'
  for(const d of rows){
   const k=key(d),line=document.createElement('div')
   const topicLabel=+d.thread_id?(d.topic?d.topic+' · ':'')+'№'+d.thread_id:d.topic
   line.innerHTML='<div class="flex" style="padding:0;gap:4px;min-height:40px;border-bottom:1px solid #8882"><label style="display:flex;align-items:center;gap:8px;flex:1;min-width:0;cursor:pointer;font-size:14px;line-height:1.3;margin:0;padding:4px 0;min-height:38px;box-sizing:border-box"><input type="checkbox" style="appearance:auto;width:17px;height:17px;min-height:0;margin:0;padding:0;flex:none;accent-color:#007477"><span style="overflow-wrap:anywhere">'+esc(d.title)+(topicLabel?'<small> · '+esc(topicLabel)+'</small>':'')+'</span></label><button style="width:36px;height:36px;min-height:0;margin:0;padding:0;background:transparent;color:inherit;opacity:.55;font-size:19px" aria-label="Убрать из списка">×</button></div><small role="status"></small>'
   const box=line.querySelector('input'),remove=line.querySelector('button')
   box.checked=selected.has(k)
   box.onchange=()=>{box.checked?selected.add(k):selected.delete(k);update()}
   remove.onclick=()=>run(async()=>{
    if(!confirm('Убрать из вашего списка «'+d.title+(topicLabel?' · '+topicLabel:'')+'»? Карточки останутся в чате.'))return
    await api('forgetDestination',{chat:d.chat_id,thread:d.thread_id})
    rows=rows.filter(x=>key(x)!==k);selected.delete(k);reports.delete(k);renderTargets()
   })
   line.lastElementChild.textContent=reports.get(k)||''
   line.lastElementChild.hidden=!reports.has(k)
   list.append(line)
  }
  update()
 }
 async function run(fn){
  if(busy)return
  busy=true;note.textContent='';root.inert=true
  try{await fn()}catch(e){note.textContent=e.message}
  finally{busy=false;root.inert=false;update()}
 }
 function load(data){
  rows=data.destinations
  for(const k of selected)if(!rows.some(d=>key(d)===k))selected.delete(k)
  details.open=false;renderTargets()
 }
 let watch=0
 first.onclick=()=>run(async()=>{
  const seq=++watch
  const ticket=await api('share')
  if(!root.isConnected||pid!==project||!modal.open)return
  const link='https://t.me/daily_appbot?startapp=post_'+ticket.key
  const url='https://t.me/share/url?url='+encodeURIComponent(link)
  if(tg?.openTelegramLink)tg.openTelegramLink(url)
  else if(!window.open(url,'_blank'))note.textContent=link
  const until=Date.now()+ticket.seconds*1000
  let previous=JSON.stringify(ticket.results)
  async function check(){
   const active=()=>root.isConnected&&modal.open&&pid===project&&seq===watch
   if(!active()||Date.now()>until)return
   if(!busy&&!document.hidden)try{
    const state=await api('status')
    if(!active()||!state.pending||state.key!==ticket.key)return
    const next=JSON.stringify(state.results)
    if(next!==previous){
     const data=await api('destinations')
     if(!active())return
     if(!busy){
      load(data)
      note.textContent=state.results.map(x=>x.title+' · '+x.message).join(' • ')
      previous=next
     }
    }
   }catch{}
   setTimeout(check,4000)
  }
  setTimeout(check,2000)
 })
 refresh.onclick=()=>run(async()=>load(await api('destinations')))
 save.onclick=()=>run(async()=>{
  load(await api('addDestination',{link:link.value.trim(),topic:topic.value.trim()}))
  link.value=topic.value='';note.textContent='Сохранено. Отметьте нужные чаты.'
 })
 publish.onclick=()=>run(async()=>{
  const batch=rows.filter(d=>selected.has(key(d)))
  let done=0
  for(const d of batch){
   const k=key(d)
   publish.textContent='Публикуем '+(++done)+' из '+batch.length
   try{
    const res=await api('sendCard',{chat:d.chat_id,thread:d.thread_id})
    reports.set(k,(res.success?'✅ ':'⚠️ ')+res.message)
    if(res.success)selected.delete(k)
   }catch(e){reports.set(k,'⚠️ '+e.message)}
  }
  renderTargets()
 })
 refresh.click()
 const sync=async()=>{
  if(!root.isConnected||!modal.open||pid!==project)return
  if(!busy&&!document.hidden&&!details.open)try{
   const data=await api('destinations')
   if(!busy&&!details.open&&root.isConnected&&JSON.stringify(rows)!==JSON.stringify(data.destinations))load(data)
  }catch{}
  setTimeout(sync,7000)
 }
 setTimeout(sync,5000)
}
async function ownerNotices(playerMode=false){
 if(!playerMode&&role!==2)return
 const project=pid
 const action=playerMode?'playerNotices':'ownerNotices'
 const back=()=>playerMode?modal.close():settings()
 sheet('Уведомления','<div id="ownerNotices"><p role="status">Загружаем настройки…</p></div>')
 const root=$('#ownerNotices')
 const current=()=>root.isConnected&&modal.open&&pid===project&&(playerMode||role===2)
 try{
  const prefs=await request({action})
  if(!current())return
  const toggle=(key,title)=>'<label>'+title+'<input type="checkbox" role="switch" name="'+key+'" '+(prefs[key]?'checked':'')+'></label>'
  root.innerHTML='<h3>'+esc(club)+'</h3>'+(playerMode?
   '<p>Выберите, когда бот будет писать вам в Telegram.</p><form>'+
   toggle('promoted','Из резерва в основной состав')+toggle('day','За сутки до игры')+toggle('hours','За 2 часа до игры'):
   '<p>Бот напишет вам в Telegram, когда изменится основной состав созданной вами игры или тренировки.</p><form>'+
   toggle('join','Новый участник')+toggle('leave','Участник вышел из игры')+
   '<p><small>В сообщении будут имя игрока, название события, дата и время по Москве.</small></p>')+
   '<p role="alert"></p><button type="submit" class="primary wide">Сохранить</button></form>'+ (playerMode?btn('В профиль','modal.close()','soft wide'):btn('К настройкам','settings()','soft wide'))
  const form=root.querySelector('form')
  form.onsubmit=async event=>{
   event.preventDefault()
   if(!current())return
   const save=form.querySelector('button')
   if(save.disabled)return
   const data={action}
   for(const input of form.querySelectorAll('input'))data[input.name]=input.checked
   for(const el of form.elements)el.disabled=true
   try{
    await request(data)
    if(current()){back();toast('Уведомления сохранены')}
   }catch(e){
    if(!current())return
    if(e.code==='auth')return signIn()
    form.querySelector('[role=alert]').textContent=e.message
    for(const el of form.elements)el.disabled=false
   }
  }
 }catch(e){
  if(!current())return
  if(e.code==='auth')return signIn()
  root.innerHTML='<p>'+esc(e.message)+'</p>'+btn('Повторить','ownerNotices('+playerMode+')','soft wide')
 }
}
async function knowledge(){
 const project=pid,admin=role===2
 sheet('База знаний','<div id="knowledge"><p role="status">Загружаем инструкции…</p></div>')
 const root=$('#knowledge')
 try{
  const {sections}=await request({action:admin?'knowledge':'playerKnowledge'})
  if(!root.isConnected||!modal.open||pid!==project||admin!==(role===2))return
  const groups=Object.entries(sections)
  root.innerHTML='<div class="kb-controls"><input type="search" aria-label="Поиск по базе знаний" placeholder="Поиск по вопросам и ответам" autocomplete="off">'+
    btn(icon('left')+'<span>В профиль</span>','','kb-back')+'</div><div class="kb-results"></div>'
  const input=root.querySelector('input'),back=root.querySelector('.kb-back'),results=root.querySelector('.kb-results')
  const normalize=s=>s.toLowerCase().replaceAll('ё','е').replace(/[^a-zа-я0-9]+/g,' ').trim()
  let topic=-1
  function draw(){
   const words=normalize(input.value).split(' ').filter(Boolean)
   const index=!words.length&&topic===-1
   back.querySelector('span').textContent=index?'В профиль':'Все разделы'
   modal.scrollTop=0
   if(index){
    results.innerHTML=groups.map(([title,items],i)=>'<button type="button" data-topic="'+i+'"><span>'+esc(title)+'</span><small>'+Object.keys(items).length+'</small>'+icon('right')+'</button>').join('')
    return
   }
   results.innerHTML=groups.map(([title,items],i)=>{
    if(!words.length&&topic!==i)return ''
    const questions=Object.entries(items).filter(([q,steps])=>{
     const text=normalize([title,q,...steps].join(' '))
     return words.every(word=>text.includes(word))
    })
    if(!questions.length)return ''
    return '<h3>'+esc(title)+'</h3>'+questions.map(([q,steps])=>
     '<details><summary>'+esc(q)+'</summary><ol>'+steps.map(step=>'<li>'+esc(step)+'</li>').join('')+'</ol></details>'
    ).join('')
   }).join('')||'<p role="status">Ничего не найдено. Попробуйте «корт», «резерв» или «оплата».</p>'
  }
  input.oninput=()=>{topic=-1;draw()}
  back.onclick=()=>{
   if(topic===-1&&!input.value)return modal.close()
   input.value='';topic=-1;draw()
  }
  results.onclick=e=>{
   const button=e.target.closest('[data-topic]')
   if(button){topic=Number(button.dataset.topic);draw()}
  }
  draw()
 }catch(e){
  if(!root.isConnected||!modal.open)return
  if(e.code==='auth')return signIn()
  root.innerHTML='<p>'+esc(e.message)+'</p>'+btn('Повторить','knowledge()','soft wide')+btn('В профиль','modal.close()','soft wide')
 }
}
function saveSkill(skill){sync({action:'setLevel',skill},skill?'Уровень сохранён':'Уровень сброшен')}
// Profile IDs 1–6 predate the intermediate 2.5 level and must remain stable.
const skillIds=[1,2,7,3,4,5,6]
const skillName=id=>skillLevels[skillIds.indexOf(id)]
const skillNumber=id=>id===7?'2.5':id+'.0'
const skillHints=[
 'Осваиваю перемещения по песку и подачу с места. После приёма пока редко удаётся направить мяч напарнику.',
 'Подаю через сетку и поддерживаю розыгрыш. Иногда довожу приём до напарника, но разыграть мяч в три касания получается не всегда.',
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
  const skill=skillIds[skillLevels.indexOf(label)]
  if(!skill)return '<span>'+esc(label)+'</span>'
  return `<button type="button" aria-label="${esc(label)} · ${skillNumber(skill)}" aria-controls="levelHint" aria-expanded="false" onclick="toggleLevelHint(this,${skill})"><b class="skill-tone tone-${skill}">${skillNumber(skill)}</b></button>`
 })
 return '<div class="event-skills" role="group" aria-label="Уровень группы">'+labels.join('')+'</div>'
}
function toggleLevelHint(button,skill){
 const hint=$('#levelHint'),show=button.getAttribute('aria-expanded')!=='true'
 for(const b of modal.querySelectorAll('.event-skills button'))b.setAttribute('aria-expanded',String(show&&button===b))
 hint.hidden=!show
 hint.innerHTML=show?'<strong>'+skillNumber(skill)+' · '+esc(skillName(skill))+'</strong><p>'+esc(skillHints[skillIds.indexOf(skill)])+'</p>':''
}
function badge(skill,back){
 if(!skillName(skill))return ''
 return btn(skillNumber(skill),'showSkill('+skill+','+back+')','skill-badge skill-tone tone-'+skill,'Уровень '+skillNumber(skill)+' · '+skillName(skill))
}
function ratedPlayer(r,game=0,manage=false,mark=''){
 const open=r.group?'courts.profile('+r.player+','+r.group+')':'player('+r.player+','+game+','+manage+')'
 const back=game?'()=>detail('+game+','+manage+')':'()=>modal.close()'
 const guests=r.n>1?`<b class="guest-count" aria-label="Гостей: ${r.n-1}">+${r.n-1}</b>`:''
 const self=r.name.endsWith(' (Вы)')
 const label='<span class="roster-label"><span class="roster-name">'+esc(self?r.name.slice(0,-5):r.name)+'</span>'+(self?' <span>(Вы)</span>':'')+guests+mark+'</span>'
 const editSeats=game&&r.me&&!r.paid&&!manage&&get(game)?.state==='open'
 const pencil=editSeats?btn(icon('pencil'),'join('+game+')','seat-edit','Изменить число мест'):''
 return '<div class="rated'+(editSeats?' editable-seats':'')+'">'+btn(avatar(r)+label,open,'player-link')+pencil+badge(r.skill,back)+'</div>'
}
function showSkill(skill,back){
 sheet('Уровень игрока','<h3>'+skillNumber(skill)+' · '+esc(skillName(skill))+'</h3><p>'+skillHints[skillIds.indexOf(skill)]+'</p>'+btn('Назад','','primary wide'))
 modal.querySelector('.primary').onclick=back
}
function skillGuide(){
 sheet('Мой уровень','<h3>Пляжный волейбол · 2 × 2</h3><p>Вспомните последние несколько игр. Выберите то, что получается регулярно. Если сомневаетесь между ступенями, начните с меньшей.</p><form id="skills">'+skillLevels.map((label,i)=>`<label class="skill-option"><input type="radio" name="skill" value="${skillIds[i]}" ${myself.skill===skillIds[i]?'checked':''}><span><b>${skillNumber(skillIds[i])} · ${label}</b><small>${skillHints[i]}</small></span></label>`).join('')+'<button class="primary wide" disabled>Сохранить уровень</button></form>')
 const form=$('#skills')
 form.onchange=()=>{form.querySelector('button').disabled=false}
 form.onsubmit=e=>{e.preventDefault();saveSkill(Number(new FormData(form).get('skill')))}
}
function select(label,id,items,value){return '<label>'+label+'<select id="'+id+'">'+items.map(x=>'<option value="'+esc(x)+'" '+(x===value?'selected':'')+'>'+esc(x||'Все')+'</option>').join('')+'</select></label>'}
function filters(){sheet('Фильтры',select('Площадка','loc',['',...new Set([...places,...games.map(g=>g.place).filter(Boolean)])],place)+select('Уровень','lvl',['',...new Set([...skillLevels,...games.flatMap(g=>parseLevels(g.level))])],level)+btn('Применить',"place=$('#loc').value;level=$('#lvl').value;modal.close();resetSchedule()",'primary wide'))}
function join(id,admin=false,seats=1){
let g=get(id),me=admin?null:mine(g)
if(me&&(me.paid||g.state!=='open'))return detail(id)
const max=Math.min(5,g.cap)
const counter=me?`<div class="seat-counter">${btn('−','','soft','Уменьшить число мест')}<output id="count" aria-label="Количество мест">${me.n}</output>${btn('+','','soft','Увеличить число мест')}</div><div id="seat-summary" aria-live="polite"></div>`:select('Количество мест','count',[1,2,3,4,5],seats)
sheet(admin?'Добавить участника':me?'Количество мест':'Запись на занятие',`<h3>${esc(g.name)}</h3><small>${fmt(g.day)} · ${g.start} · ${esc(g.place)}</small>
<form id="joinform">${admin?'<label>Имя участника<input required maxlength="35" placeholder="Имя и фамилия" id="guest"></label>':''}
${counter}<p id="cost"></p><button class="primary wide" type="button" aria-live="polite" id="submitjoin"></button></form>`)
let wait,n
const form=$('#joinform'),submit=$('#submitjoin'),count=$('#count')
const [minus,plus]=form.querySelectorAll('.seat-counter button')
function calc(){
 n=+count.value
 wait=n>free(g)+(me&&!me.wait?me.n:0)
 if(me){
  minus.disabled=n<=1
  plus.disabled=n>=max
  $('#seat-summary').textContent=n===1?'Только вы':n===2?'Вы и 1 гость':'Вы и '+(n-1)+' гостя'
  submit.disabled=n>max||n===me.n
 }
 $('#cost').textContent=(wait?'Вся группа попадёт в резерв. ':'')+'Итого '+(n*g.price).toLocaleString('ru')+' ₽'
 submit.textContent=wait?'Подтвердить резерв':me?'Сохранить':admin?'Добавить':'Подтвердить запись'
}
if(me){
 minus.onclick=()=>{count.value=n-1;calc()}
 plus.onclick=()=>{count.value=n+1;calc()}
}else count.onchange=calc
calc()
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
if(me)minus.disabled=plus.disabled=true
else count.disabled=true
sync({action:admin?'guest':'join',id,n,wait,name,reg:me?.id},wait?'Запись в резерве':'Запись сохранена')}
}
function venue(id,manage){
 const g=get(id),v=g.venue||{},chat=/^[a-zA-Z0-9_]{5,32}$/.test(v.telegram||'')?'https://t.me/'+v.telegram:''
 const link=(url,k,label)=>url?'<a href="'+esc(url)+'" target="_blank" rel="noopener noreferrer">'+icon(k)+label+'</a>':''
 const phone=/^\+?\d{7,15}$/.test(v.phone||'')?'tel:'+v.phone:''
 const booking=chat?chat+'?text='+encodeURIComponent('Здравствуйте! Хочу забронировать корт на '+fullDay(g.day)+' с '+g.start+' до '+g.end+'. Есть свободные места?'):''
 sheet(g.place,'<p>'+esc(v.address||'Адрес пока не указан')+'</p><p>'+esc(v.description||'')+'</p><div class="contacts">'+link(booking,'cal','Бронировать')+link(phone,'phone','Позвонить')+link(chat,'chat','Чат')+'</div>'+btn('К событию','detail('+id+','+manage+')','soft wide'))
}
function paymentEntry(id){
 const g=get(id),r=mine(g)
 if(!r)return toast('Сначала запишитесь на событие')
 if(r.wait)return toast('Вы в резерве. Оплата пока не нужна')
 if(r.paid)return toast('Оплата уже подтверждена')
 if(!g.price)return toast('Бесплатное событие')
 checkout(id)
}
function checkout(id){
 const g=get(id),r=mine(g)
 if(!r||r.wait||r.paid||g.state==='cancel')return
 const username=g.organizer?.chat
 if(!/^[a-zA-Z0-9_]{4,32}$/.test(username||'')){
  sheet('Оплата','<p>У организатора нет доступного имени в Telegram. Уточните оплату у администратора клуба.</p>'+btn('К событию','detail('+id+')','soft wide'))
  return
 }
 const url='https://t.me/'+username
 if(tg?.openTelegramLink)tg.openTelegramLink(url)
 else window.open(url,'_blank','noopener,noreferrer')
}
function trainingTitle(g){
 const weekday=['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(g.day).getDay()]
 return (g.kids?'Тренировка детская':'Тренировка')+' — '+fmt(g.day)+' ('+weekday+'), '+g.start.slice(0,5)+'–'+g.end.slice(0,5)
}
function coachProfile(id,manage){
 const g=get(id)
 const upcoming=games.filter(x=>x.kind&&x.court===g.court&&x.state!=='cancel')
 sheet('Профиль тренера','<div class="player-hero">'+avatar({name:g.court,photo:g.coachPhoto})+'<div><h2>'+esc(g.court)+'</h2><small>Тренер · '+esc(club)+'</small></div></div>'+
  '<h3>Ближайшие тренировки</h3>'+upcoming.map(x=>btn('<span><strong>'+esc(trainingTitle(x))+'</strong><small>'+esc(x.place)+'</small></span>'+icon('right'),'detail('+x.id+')','event-link')).join('')+
  btn('К событию','detail('+id+','+manage+')','soft wide'))
}
function eventInfo(g,admin,title){
 const back=g.id+','+admin
 const row=(label,value,action,symbol)=>{
  const key=symbol?'<dt aria-label="'+label+'">'+icon(symbol)+'</dt>':'<dt>'+label+':</dt>'
  return '<div>'+key+'<dd>'+(action?btn(esc(value),action,'training-link'):esc(value))+'</dd></div>'
 }
 const weekday=['Вс','Пн','Вт','Ср','Чт','Пт','Сб'][at(g.day).getDay()]
 const when=weekday+' '+fmt(g.day)+' | '+g.start.slice(0,5)+' – '+g.end.slice(0,5)
 const description=(g.kind&&![title,'Тренировка','Тренировка (детская)'].includes(g.name)?g.name:'')
 return '<dl class="training-info">'+
  row('Организатор',g.organizer?.name||'Не указан',g.organizer&&'player('+g.organizer.player+','+back+')')+
  row('Дата',when,null,'cal')+
  row('Место',g.place||'Не указано',g.place&&'venue('+back+')','pin')+
  row('Цена',Number(g.price).toLocaleString('ru-RU')+' ₽',null,'wallet')+
  (description?row('Название',description,null,'note'):'')+
  (g.kind?row('Тренер',g.court||'Не указан',g.court&&'coachProfile('+back+')','whistle'):g.court?row('Корты',g.court):'')+'</dl>'
}
function invitePlayers(token,message,back){
 if(!/^(?:game_[1-9][0-9]{0,18}_|court_)[a-f0-9]{24}$/.test(token))return toast('Обновите карточку игры')
 const url='https://t.me/daily_appbot?startapp='+token
 const share='https://t.me/share/url?url='+encodeURIComponent(url)+'&text='+encodeURIComponent(message)
 const code=token.startsWith('court_')?'<details><summary>Код игры</summary><b>'+token.slice(6)+'</b></details>':''
 sheet('Пригласить игроков','<p>'+esc(message)+'</p><div id="invite-link"><p role="status">Копируем ссылку…</p><input readonly aria-label="Ссылка на игру" value="'+esc(url)+'">'+btn('Выбрать чат в Telegram','','acid wide')+btn('Скопировать ссылку','','soft wide')+code+btn('К событию','','soft wide')+'</div>')
 const root=$('#invite-link'),field=root.querySelector('input'),status=root.querySelector('[role=status]')
 const [send,copy,close]=root.querySelectorAll('button')
 field.onclick=()=>field.select()
 send.onclick=()=>tg?.openTelegramLink?tg.openTelegramLink(share):window.open(share,'_blank','noopener,noreferrer')
 close.onclick=back
 copy.onclick=async()=>{
  let copied=false
  try{await navigator.clipboard.writeText(url);copied=true}
  catch{
   if(!root.isConnected)return
   field.focus()
   field.select()
   field.setSelectionRange(0,url.length)
   try{copied=document.execCommand('copy')}catch{}
  }
  if(!root.isConnected)return
  status.textContent=copied?'Ссылка скопирована. Отправьте её друзьям.':'Скопируйте ссылку вручную или выберите чат в Telegram.'
  if(copied)field.blur()
 }
 copy.onclick()
}
function inviteClubGame(id,manage){
 const g=get(id)
 invitePlayers(g.invite,club+' · '+g.name+' · '+fmt(g.day)+' '+g.start.slice(0,5)+'–'+g.end.slice(0,5)+' МСК',()=>detail(id,manage))
}
function detail(id,manage=false){
let g=get(id),me=mine(g),open=g.state==='open',admin=manage&&can(g)&&g.state!=='cancel'
let rows=[false,true].map(wait=>'<h3>'+(wait?'Резерв':'Участники')+' · '+sum(g.rows.filter(r=>r.wait===wait))+'</h3>'+(g.rows.map((r,i)=>r.wait!==wait?'':`<div class="flex person">${ratedPlayer(r,id,admin,r.paid?'<b class="paid" aria-label="Оплачено" title="Оплачено">✓</b>':'')}${admin?btn(icon('pencil'),'person('+id+','+i+')','soft','Изменить участника'):''}</div>`).join('')||'<small>Пока никого</small>')).join('')
const title=g.kids?'Тренировка детская':g.kind?'Тренировка':g.name
const description=g.description?'<section style="margin:14px 0;padding-inline:0;overflow-wrap:anywhere"><b>Описание</b><p style="white-space:pre-wrap;margin:6px 0">'+esc(g.description)+'</p></section>':''
sheet(title,eventInfo(g,admin,title)+description+rows+`
${open&&g.invite?btn(icon('team')+'Пригласить игроков','inviteClubGame('+id+','+admin+')','soft wide'):''}
${role===2&&g.state!=='cancel'?btn(icon('chat')+'Поделиться','shareEvent('+id+','+admin+')','soft wide'):''}
${admin?btn('Редактировать','edit('+id+')','soft wide')+ (open?btn('+ Добавить участника','join('+id+',true)','soft wide'):''):can(g)&&g.state!=='cancel'?btn('Управление игрой','detail('+id+',true)','soft wide'):''}
${admin?btn(open?'Закрыть запись':'Открыть запись','toggle('+id+')','soft wide')+btn('Отменить игру','cancelGame('+id+')','danger wide'):g.state==='cancel'?'<p>Событие отменено</p>':(me&&!me.wait&&!me.paid&&g.price>0?btn('Оплатить','checkout('+id+')','primary wide'):'')+(!open?'<p>Запись закрыта</p>':me?'':btn(free(g)?'Записаться':'Встать в резерв','join('+id+')','primary wide'))+(me?btn('Отменить запись','removeRow('+id+','+g.rows.indexOf(me)+')','danger wide'):'')}`,'',g.level)
rosterView={id,manage}
}
function person(id,i){
let g=get(id),r=g.rows[i]
sheet(r.name,'<p>Мест в заявке — '+r.n+'</p>'+(r.wait&&r.n>free(g)?'<p>Недостаточно мест для перевода в основу</p>':btn(r.wait?'В основной состав':'В резерв','move('+id+','+i+')','primary wide'))+(role===2&&!r.wait?
 btn(r.paid?'Снять отметку оплаты':'Подтвердить оплату',"markPayment("+id+","+i+")",'soft wide'):'')+btn('Снять участника','removeRow('+id+','+i+')','danger wide'))
}
function markPayment(id,i){
 const r=get(id).rows[i]
 sync({action:"paid",id,reg:r.id,paid:!r.paid},'Сохранено')
}
function move(id,i){const r=get(id).rows[i];sync({action:r.wait?'active':'reserve',id,reg:r.id},'Состав обновлён')}
function removeRow(id,i){sheet('Отменить запись?', '<p>'+esc(get(id).rows[i].name)+' · '+esc(get(id).name)+'</p>'+btn('Да, отменить','dropRow('+id+','+i+')','danger wide')+btn('Оставить','modal.close()','soft wide'))}
function dropRow(id,i){sync({action:'leave',id,reg:get(id).rows[i].id},'Запись отменена')}
function toggle(id){sync({action:get(id).state==='open'?'closed':'open',id},'Статус изменён')}
function cancelGame(id){sheet('Отменить игру?',btn('Да, отменить',"sync({action:'cancelled',id:"+id+"},'Игра отменена')",'danger wide')+btn('Оставить','modal.close()','soft wide'))}
function directoryEditor(venue){
 if(role!==2)return ''
 const id=venue?'Venue':'Coach',key=venue?'venue':'coach'
 return `<div id="${key}Editor" hidden><label>${venue?'Название площадки':'Имя тренера'}<input maxlength="${venue?160:120}" autocomplete="off" placeholder="${venue?'Например, Арена':'Имя и фамилия'}"></label>
 <small>Запись сразу появится в справочнике клуба, даже если вы не сохраните событие.</small>
 <button type="button" class="primary wide" id="add${id}">Добавить и выбрать</button>
 <button type="button" class="soft wide" id="cancel${id}">Отмена</button></div><small role="status" id="${key}Status"></small>`
}
function edit(id){
const key=crypto.getRandomValues(new Uint32Array(4)).join('-')
let g=get(id)||{day:day<today?today:day,start:'19:00',end:'21:00',name:'Пляжный волейбол',kind:0,place:places[0]||'',court:'Корт 1',level:'Любой',price:1500,cap:6,rows:[],owner:true,state:'open'}
let field=(label,k,type='text',attrs='')=>`<label>${label}<input required id="${k}" type="${type}" value="${esc(g[k])}" ${attrs}></label>`
sheet(id?'Редактирование':'Создать игру',`<form id="eventform">${select('Тип','kind',role?kinds:['Игра'],kinds[g.kids?2:g.kind])}${field('Название','name','text','maxlength="70"')}<label>Описание<textarea id="eventDescription" rows="3" maxlength="700" style="box-sizing:border-box;width:100%;margin-top:6px;font:inherit;line-height:1.4;padding:12px;border:1px solid #dbdcd8;border-radius:12px;resize:vertical" placeholder="Например, изменения в расписании или что взять с собой">${esc(g.description||'')}</textarea></label>${field('Дата','day','date','min="'+today+'"')}<div class="time-pair">${field('Начало','start','time')}${field('Конец','end','time')}</div>
${places.length||role===2?select('Площадка','place',g.place&&!places.includes(g.place)?[g.place,...places]:places,g.place):field('Площадка','place')}${directoryEditor(true)}
<div class="flex">${field('Цена, ₽','price','number','min="0" max="999999"')}${field('Мест','cap','number','max="200" min="'+Math.max(1,g.cap-free(g))+'"')}</div>
<div id="courtWrap" class="skill-picker"></div>
${role===2?'<div id="courtCreator"><button type="button" class="soft wide" id="newCourt">＋ Добавить корт</button><div hidden id="courtEditor"><label>Название корта<input maxlength="100" placeholder="Например, Корт 2" autocomplete="off"></label><small id="courtTarget"></small><button type="button" class="primary wide" id="addCourt">Добавить и выбрать</button><button type="button" class="soft wide" id="cancelCourt">Отмена</button></div><small role="status" id="courtStatus"></small></div>':''}
<div id="trainerWrap"><label>Тренер<select id="coach"><option value="">Без тренера</option>${[...new Set([...trainers,...(g.kind===1&&g.court?[g.court]:[])])].map(t=>'<option '+(g.kind===1&&g.court===t?'selected':'')+'>'+esc(t)+'</option>').join('')}</select></label>${directoryEditor(false)}</div>
<div class="skill-picker" id="skillPicker"></div>

<p id="error" style="color:#b33928"></p><button type="submit" class="primary wide">${id?'Сохранить':'Создать игру'}</button></form>`)
mountLevels($('#skillPicker'),g.level)
let picker=role&&Array.isArray(eventCourts)
const wrap=$('#courtWrap'),form=$('#eventform')
const save=form.querySelector('button[type=submit]')
for(const venue of [true,false]){
 const key=venue?'venue':'coach',suffix=venue?'Venue':'Coach'
 const editor=$('#'+key+'Editor')
 if(!editor)continue
 const field=editor.querySelector('input'),add=$('#add'+suffix),cancel=$('#cancel'+suffix)
 const status=$('#'+key+'Status'),control=$(venue?'#place':'#coach'),type=$('#kind'),project=pid
 if(!control.options.length)control.add(new Option('Выберите площадку',''))
 const open=new Option(venue?'＋ Добавить площадку':'＋ Добавить тренера','')
 open.id='new'+suffix
 control.add(open)
 let previous=control.selectedIndex
 control.addEventListener('change',e=>{
  if(control.selectedOptions[0]===open){
   e.stopImmediatePropagation()
   control.selectedIndex=previous
   toggle(true)
  }else{
   previous=control.selectedIndex
   toggle(false)
  }
 })
 if(!venue)form.addEventListener('coachDefault',()=>{previous=control.selectedIndex})
 function toggle(show){
  editor.hidden=!show
  status.textContent=''
  if(show)field.focus()
  else field.value=''
 }
 cancel.onclick=()=>toggle(false)
 field.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();add.click()}}
 add.onclick=async()=>{
  if(!field.value.trim()){status.textContent=venue?'Введите название площадки':'Введите имя тренера';field.focus();return}
  for(const b of form.querySelectorAll('#newVenue,#newCoach,#addVenue,#addCoach'))b.disabled=true
  field.disabled=cancel.disabled=control.disabled=type.disabled=true
  status.textContent='Сохраняем…'
  try{
   const result=await request({action:venue?'addVenue':'addTrainer',name:field.value})
   if(!form.isConnected||pid!==project)return
   const items=venue?places:trainers
   if(!items.includes(result.name))items.push(result.name)
   if(!Array.from(control.options).some(o=>o.value===result.name))control.add(new Option(result.name,result.name),open)
   control.value=result.name
   previous=control.selectedIndex
   toggle(false)
   if(venue){
    if(creator)$('#courtStatus').textContent=''
    if(picker)selected.clear()
    updateCourts()
    status.textContent=result.created?'Площадка добавлена и выбрана':'Площадка уже есть в справочнике и выбрана'
   }else status.textContent=result.created?'Тренер добавлен и выбран':'Тренер уже есть в справочнике и выбран'
  }catch(e){status.textContent=e.message}
  finally{
   for(const b of form.querySelectorAll('#newVenue,#newCoach,#addVenue,#addCoach'))b.disabled=false
   field.disabled=cancel.disabled=type.disabled=false
   control.disabled=!venue&&type.value===kinds[0]
  }
 }
}
const creator=$('#courtCreator'),courtEditor=$('#courtEditor')
if(creator){
 const place=$('#place'),field=courtEditor.querySelector('input'),open=$('#newCourt'),add=$('#addCourt'),cancel=$('#cancelCourt'),status=$('#courtStatus')
 const project=pid
 function closeCourt(){
  field.value=''
  courtEditor.hidden=true
  open.hidden=false
  place.disabled=false
  $('#newVenue').disabled=false
  $('#kind').disabled=false
 }
 open.onclick=()=>{
  if(!place.value||!$('#venueEditor').hidden){status.textContent='Сначала выберите или сохраните площадку';return}
  status.textContent=''
  $('#courtTarget').textContent='Площадка: '+place.value+'. Корт сохранится в ЛК сразу. Для самостоятельного бронирования настройте часы и цены в ЛК.'
  courtEditor.hidden=false
  open.hidden=true
  place.disabled=true
  $('#newVenue').disabled=true
  $('#kind').disabled=true
  field.focus()
 }
 cancel.onclick=closeCourt
 field.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();add.click()}}
 add.onclick=async()=>{
  if(!field.value.trim()){status.textContent='Введите название корта';field.focus();return}
  add.disabled=cancel.disabled=field.disabled=true
  status.textContent='Сохраняем…'
  try{
   const target=place.value
   const result=await request({action:'addCourt',place:target,name:field.value})
   if(!form.isConnected||pid!==project)return
   eventCourts=result.eventCourts
   picker=true
   initial=false
   selected.add(result.id)
   closeCourt()
   await updateCourts()
   if(!form.isConnected||place.value!==target)return
   status.textContent=(result.created?'Корт добавлен':'Корт уже есть на площадке')+(loaded&&selected.has(result.id)?' и выбран.':'. Проверьте доступность на выбранное время.')
  }catch(e){status.textContent=e.message}
  finally{add.disabled=cancel.disabled=field.disabled=false}
 }
 place.addEventListener('change',()=>{status.textContent=''})
}
const training=()=>$('#kind').value!==kinds[0]
let options=[],selected=new Set(g.courtIds||[]),seq=0,loaded=false,initial=true
const minimum=()=>Math.max(1,Math.ceil(Number($('#cap').value)/6))
function checkCourts(){
 if(!picker||training()){save.disabled=false;return}
 const min=minimum()
 save.disabled=!loaded||selected.size<min
 if(!loaded)return
 $('#courtNote').textContent=options.length<min
  ?'Свободно: '+options.length+' из необходимых '+min+'. Измените время или площадку.'
  :'Выбрано: '+selected.size+' · минимум: '+min+' · до 6 человек на корт'
 $('#courtNote').classList.toggle('short',save.disabled)
 $('#court summary').textContent=options.filter(c=>selected.has(c.id)).map(c=>c.name).join(', ')||'Выберите корты'
}
async function updateCourts(){
 const token=++seq
 if(!picker){
  if(!$('#court'))wrap.innerHTML=field('Корт','court','text','maxlength="60"')
  $('#court').disabled=training()
  return
 }
 if(training()){save.disabled=false;return}
 const place=$('#place').value,day=$('#day').value,start=$('#start').value,end=$('#end').value
 loaded=false;save.disabled=true
 if(!place&&role===2){wrap.textContent='Добавьте площадку для игры';return}
 if(!day||!place||!start||!end||end<=start){wrap.textContent='Укажите площадку, дату и время игры';return}
 wrap.textContent='Проверяем свободные корты…'
 try{
  const response=await request({action:'availableCourts',id,place,day,start,end})
  if(token!==seq||!form.isConnected)return
  options=response.courts
  if(!options.length&&role===2&&eventCourts.length&&eventCourts.every(c=>c.place!==null&&c.place!==place)){
   wrap.textContent='Для этой площадки нет доступных кортов. Добавьте корт или выберите другую площадку.'
   return
  }
  if(initial&&!g.courtIds?.length&&id&&g.kind===0){
   const old=options.find(c=>c.name===g.court)
   if(old)selected.add(old.id)
  }
  selected=new Set(options.filter(c=>selected.has(c.id)).map(c=>c.id))
  if(initial&&!id&&options.length)selected.add(options[0].id)
  initial=false
  wrap.innerHTML='<div>Свободные корты</div><details id="court"><summary></summary></details><small id="courtNote" aria-live="polite"></small>'
  const list=$('#court')
  for(const c of options){
   const label=document.createElement('label'),box=document.createElement('input')
   box.type='checkbox';box.value=c.id;box.checked=selected.has(c.id)
   box.onchange=()=>{if(box.checked)selected.add(c.id);else selected.delete(c.id);checkCourts()}
   label.append(box,c.name)
   list.append(label)
  }
  list.hidden=!options.length
  loaded=true
  checkCourts()
 }catch(e){
  if(token!==seq||!form.isConnected)return
  if(e.code==='auth')return signIn()
  wrap.innerHTML=esc(e.message)+btn('Проверить ещё раз','','soft wide')
  wrap.querySelector('button').onclick=updateCourts
 }
}
for(const name of ['place','day','start','end'])$('#'+name).onchange=updateCourts
$('#cap').oninput=checkCourts
function updateKind(){
 if(creator)creator.hidden=training()
 $('#trainerWrap').hidden=!training()
 wrap.hidden=training()
 $('#coach').disabled=!training()
 updateCourts()
}
const defaults=trainingDefaults($('#name'),$('#cap'),$('#skillPicker'),$('#coach'),$('#start'),$('#end'),!!g.kids,kidsTrainer)
$('#kind').onchange=()=>{
 defaults($('#kind').value===kinds[2],training())
 if(role===2)form.dispatchEvent(new Event('coachDefault'))
 updateKind()
}
updateKind()
$('#eventform').onsubmit=e=>{
e.preventDefault()
if(courtEditor&&!courtEditor.hidden){
 $('#courtStatus').textContent='Завершите добавление корта или нажмите «Отмена»'
 courtEditor.scrollIntoView({block:'center'})
 return
}
const venueEditor=$('#venueEditor'),editor=$('#coachEditor')
if(venueEditor&&!venueEditor.hidden){
 $('#venueStatus').textContent='Завершите добавление площадки или нажмите «Отмена»'
 venueEditor.scrollIntoView({block:'center'})
 return
}
if(training()&&editor&&!editor.hidden){
 $('#coachStatus').textContent='Завершите добавление тренера или нажмите «Отмена»'
 editor.scrollIntoView({block:'center'})
 return
}
let data=Object.fromEntries([...modal.querySelectorAll('#eventform input[id]:enabled,#eventform select:enabled')].map(el=>[el.id,el.value.trim()]))
if(!data.place){$('#error').textContent='Укажите площадку';return}
data.description=$('#eventDescription').value.trim()
data.level=$('#skillPicker').dataset.value
data.kids=data.kind===kinds[2]
if(training())data.court=data.coach
else if(picker){
 if(!loaded||selected.size<minimum())return
 data.courtIds=[...selected]
}
if(data.end<=data.start||!data.name||(data.kind===kinds[0]&&!picker&&!data.court)){$('#error').textContent='Проверьте название, корт и время окончания';return}
data.kind=training()?1:0
feed=null;day=data.day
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
  kidsTrainer=next.kidsTrainer
  trainers=next.trainers
  eventCourts=next.eventCourts
  if(JSON.stringify(next.groups||[])===JSON.stringify(meetings)&&next.self.skill===myself.skill&&JSON.stringify(next.games)===JSON.stringify(games)&&JSON.stringify(next.places)===JSON.stringify(places))return
  myself=next.self
  meetings=next.groups||[]
  games=next.games
  places=[...new Set(next.places.filter(Boolean))]
  if(!places.includes(place))place=''
  render()
  if(view?.court) courts.refresh(view.id)
  else if(view){if(get(view.id))detail(view.id,view.manage);else modal.close()}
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
async function player(id,game=0,manage=false,group=0,code=''){
 try{
  const d=await request({action:'profile',player:id,group,code})
  const me=id===myself.player
  const events=d.events.map(e=>line(e.title||(e.kind==='game'?'Игра':'Тренировка'),fullDay(e.d)+' · '+e.time_start)).join('')
  sheet('Профиль игрока',`<div class="player-hero"><div class="rated">${avatar(me?myself:d)}${badge(d.skill,'()=>player('+id+','+game+','+manage+')')}</div><div><h2>${esc(me?myself.name:d.name)}</h2><small>${esc(club)}</small>${d.skill?'<small>'+esc(skillName(d.skill))+'</small>':''}</div></div>
    <h3>История записей</h3><p>Игры · ${d.counts.game} &nbsp; Тренировки · ${d.counts.training}</p>
    ${events?'<small>Последние записи в основном составе</small>'+events:'<p>Пока нет прошедших занятий.</p>'}
    ${d.tournaments.length?'<h3>Турниры</h3>'+d.tournaments.map(t=>line(t.name,fullDay(t.day))).join(''):''}
    ${d.partners.length?'<h3>Напарники</h3>'+d.partners.map(p=>btn(avatar(p)+'<span class="roster-name">'+esc(p.name)+'</span>','player('+p.player+','+game+','+manage+')','player-link')).join(''):''}
    ${group?btn('К составу','courts.detail('+group+')','primary wide'):game?btn('К составу','detail('+game+','+manage+')','primary wide'):''}`)
 }catch(e){toast(e.message)}
}

// Court bookings share the authenticated project, not the legacy event editor.
const courts=(()=>{
 let grid=[],groups=[],tab=0,d='',len=2,code='',moving=0,loading=false,launched=false,selected,project
 const cash=k=>(k/100).toLocaleString('ru-RU',{maximumFractionDigits:2})+' ₽'
 const hour=h=>String(h).padStart(2,'0')+':00'
 const range=g=>hour(g.start_hour)+'–'+hour(+g.start_hour + +g.duration)
 const me=g=>g.roster.find(r=>r.player===myself.player)
 const own=g=>g.host_id==myself.player
 const name=g=>({rent:'Аренда корта',private:'Закрытая игра',open:'Открытая игра'})[g.visibility]
 const tag=g=>g.requested?'Заявка на рассмотрении':g.requests?.length?'Заявки · '+g.requests.length:g.state==='booked'?'✓ Корт забронирован':g.roster.length<g.capacity?'Сбор игроков · без брони':'Ждём оплату · без брони'
 const summary=(g,showLevels=true)=>`<div class="tag">${tag(g)}</div><h3>${fmt(g.d)} · ${range(g)}</h3><p>${esc(g.place)} · ${+g.flexible?'Любой свободный корт':esc(g.court)}</p><small>${name(g)} · ${g.roster.length}/${g.capacity}${showLevels&&parseLevels(g.levels).length?' · '+esc(g.levels):''}</small>`
 const action=(text,fn,cls='soft wide',label='')=>btn(text,'courts.'+fn,cls,label)
 const byId=id=>groups.find(g=>g.id==id)
 async function open(i=tab,day=d||today,data=null,focus=0,nearest=false){
  if(loading)return
  revision++
  if(project!==pid){code='';moving=0;project=pid}
  tab=i;d=day<today?today:day;loading=true
  const current=pid
  try{
   const result=data?await request({action:'courts',code,...data}):null
   const list=await request({action:'courts',op:'list',d,code,nearest})
   if(current!==pid)return
   grid=list.grid;groups=list.groups
   if(nearest){
    d=list.d||d
    if(d===today&&!slots().size&&grid.some(c=>Object.values(c.hours).some(Boolean)))len=1
   }
   if(data?.op==='create'&&page===0){selectScheduleDate(d)}
   meetings=groups.filter(g=>g.visibility==='open'||me(g)||g.requested||g.invited)
   render()
   const id=focus||result?.id||(!data&&i===1&&code?groups.find(g=>g.invite===code)?.id:null)
   if(data)moving=0
   if(data?.op==='join')toast('Заявка отправлена организатору')
   if(data?.op==='withdraw'){code='';toast('Заявка отозвана')}
   if(data&&['cancel','leave','withdraw'].includes(data.op))modal.close()
   else if(id&&byId(id))detail(id)
   else draw()
  }catch(e){
   if(e.code==='auth')return signIn()
   sheet('Корты','<p>'+esc(e.message)+'</p>'+action('Обновить','open()'))
  }finally{loading=false}
 }
 function slots(){
  const options=new Map()
  for(const c of grid)for(const key of Object.keys(c.hours)){
   const h=+key,fees=Array.from({length:len},(_,i)=>c.hours[h+i])
   if(fees.some(x=>!x))continue
   const total=fees.reduce((a,b)=>a+b,0)
   options.set(c.id+'-'+key,{c,h,total})
   const any='v'+c.venue+'-'+key
   if(!options.has(any)||options.get(any).total>total)options.set(any,{c,h,total})
  }
  return options
 }
 function draw(){
  let html=''
  if(tab===0){
   const opts=slots()
   html+=(moving?'<p>Выберите новое время. Тестовые доли сбросятся.</p>':'')+
    `<label>Дата · МСК<input type="date" min="${today}" max="${date(90,at(today))}" value="${d}" onchange="if(this.value)courts.open(0,this.value)"></label>
    <div class="tabs court-tabs">${[1,2,3].map(i=>action(i+' ч','lengthOf('+i+')',len===i?'on':'')).join('')}</div>`
   const venues=[...new Map(grid.map(c=>[c.venue,c])).values()]
   for(const [idx,c] of [...venues,...grid].entries()){
    const any=idx<venues.length
    const prefix=(any?'v'+c.venue:c.id)+'-'
    const choices=[...opts].filter(([k])=>k.startsWith(prefix)).sort((a,b)=>a[1].h-b[1].h)
    if(!choices.length)continue
    html+=`<article ${any?'data-any="'+c.venue+'"':''}><small>${esc(c.place)}</small><h3>${any?'Любой свободный корт':esc(c.name)}</h3><div class="court-slots">${choices.map(([k,s])=>action(hour(s.h)+'<small>'+cash(s.total*100)+'</small>',"pick('"+k+"')",'soft')).join('')}</div></article>`
   }
   if(!opts.size)html+='<p>'+(grid.length?(grid.some(c=>Object.values(c.hours).some(Boolean))?'Нет свободных кортов на выбранную длительность. Измените длительность или дату.':'На эту дату свободных кортов нет. Выберите другой день.'):'Клуб пока не открыл бронирование кортов.')+'</p>'
  }else{
   if(tab===1)return enter()
   const list=groups.filter(g=>me(g)||g.requested)
   html+=list.map(g=>'<article>'+summary(g)+action('Подробнее','detail('+g.id+')')+'</article>').join('')||'<p>Пока нет игр</p>'
  }
  sheet(tab===2?'Мои бронирования':moving?'Изменить время и корт':planOnly?'Создать игру':'Корты',html)
 }
 let planOnly=false
 function switchTab(i){moving=0;planOnly=false;code='';open(i,modal.open?d:day)}
 function plan(id=0,nearest=false){moving=id;planOnly=true;if(!id)code='';len=id?+byId(id).duration:2;open(0,id?byId(id).d:day,null,0,!id&&(nearest||day===today))}
 function pick(key){
  const s=slots().get(key)
  if(!s)return
  selected={d,start_hour:s.h,duration:len,venue_id:s.c.venue,court_id:key.startsWith('v')?0:s.c.id,total:s.total}
  let html=`<p>${esc(s.c.place)} · ${selected.court_id?esc(s.c.name):'Любой свободный корт'}</p><h3>${fmt(d)} · ${range(selected)} МСК</h3><b>${cash(s.total*100)}</b>`
  if(moving)return sheet('Перенести игру',html+'<p>Все предварительные доли будут сброшены.</p>'+action('Сохранить без брони','move()','primary wide'))
  selected.key=crypto.randomUUID()
  html+=select('Тип','ctType',['Открытая игра','Закрытая игра','Аренда корта'],'Открытая игра')+
   '<div id="ctGame">'+select('Участники','ctCap',[4,5,6,7,8],4)+'<div class="skill-picker" id="ctLevels"></div>'+
   select('Оплата','ctPay',['Поровну','Я за всех'],'Поровну')+select('Бронирование','ctWhen',['Сразу','После сбора'],planOnly||!role?'После сбора':'Сразу')+'</div><p id="ctInfo"></p>'+action('Продолжить','save()','primary wide')
  sheet('Новая запись',html)
  mountLevels($('#ctLevels'),'')
  function update(){
   const rent=$('#ctType').selectedIndex===2,split=!rent&&!$('#ctPay').selectedIndex,now=rent||!$('#ctWhen').selectedIndex
   $('#ctGame').hidden=rent
   $('#ctWhen').disabled=planOnly||!role
   $('#ctWhen').closest('label').style.display=planOnly||!role?'none':''
   $('#ctInfo').textContent=(split?'Ваша доля от '+cash(Math.floor(s.total*100/$('#ctCap').value))+'. ':'')+(now?'Корт будет занят сразу.':'До полной оплаты корт свободен для других.')
   $('#ctInfo').nextElementSibling.textContent=now?'Оплатить и забронировать · тест':'Создать без брони'
  }
  modal.querySelectorAll('select').forEach(x=>x.onchange=update);update()
 }
 function save(){
  const visibility=['open','private','rent'][$('#ctType').selectedIndex]
  planOnly=!role
  open(2,d,{...selected,op:'create',visibility,capacity:+$('#ctCap').value,levels:$('#ctLevels').dataset.value,split:!$('#ctPay').selectedIndex,now:!!role&&!$('#ctWhen').selectedIndex})
 }
 function detail(id){
  const g=byId(id),mine=me(g),hasRoom=g.roster.length<g.capacity,pending=g.state==='pending'
  const paid=g.roster.reduce((a,r)=>a+r.paid,0),left=g.total*100-paid
  let html=summary(g,false)+`<p>${+g.split_fee?'Поровну':'Платит организатор'} · ${cash(g.total*100)}</p>`
  if(pending)html+='<p>До полной оплаты время может занять другая группа.</p>'
  if(mine)html+='<p>Внесено '+cash(paid)+' · осталось '+cash(left)+'</p>'
  html+='<h3>Основной состав · '+g.roster.length+'</h3>'
  html+=g.roster.map(r=>{
   const host=r.player==g.host_id
   const check=!left||r.paid?'<span class="court-paid paid" aria-label="Оплачено">✓</span>':''
   const player=ratedPlayer({...r,group:id,name:r.name+(r===mine?' (Вы)':'')},0,false,check)
   const remove=own(g)&&!host?btn('×','courts.remove('+id+','+r.player+')','court-remove','Удалить игрока'):''
   return '<div class="flex person court-row">'+player+(host?'<small>Организатор</small>':'')+remove+'</div>'
  }).join('')
  if(own(g)&&g.requests?.length){
   html+='<h3>Заявки · '+g.requests.length+'</h3>'+g.requests.map(r=>
    '<div class="court-row">'+avatar(r)+'<b>'+esc(r.name)+'</b>'+
    (hasRoom?action('Принять',"review("+id+",'approve',"+r.player+")",'acid','Принять'):'')+
    action('Отклонить',"review("+id+",'decline',"+r.player+")",'soft','Отклонить')+'</div>').join('')
  }
  if(g.requested)html+='<p>Организатор рассматривает заявку. Место пока не занято.</p>'+action('Отозвать заявку','act('+id+",'withdraw')")
  else if(!mine&&hasRoom)html+=action('Подать заявку','act('+id+",'join')",'acid wide')
  else if(!mine)html+='<p>Все места заняты</p>'
  if(mine){
   if(hasRoom&&g.invite&&g.visibility!=='rent')html+=action('Пригласить игроков','invite('+id+')','acid wide')
   if(left){
    if(+g.split_fee&&!mine.paid&&(!pending||!hasRoom)){
     const amount=Math.floor(left/(g.capacity-g.roster.filter(r=>r.paid).length))
     html+=action('Внести долю (тест) · '+cash(amount),'act('+id+",'pay',"+amount+')','primary wide')
    }
    if(own(g))html+=action('Оплатить остаток (тест) · '+cash(left),'act('+id+",'pay',"+left+',true)')
   }
   if(!own(g))html+=action('Выйти из игры','confirmExit('+id+')','danger wide')
  }
  const edit=own(g)?btn(icon('pencil'),'courts.manage('+id+')','soft','Редактировать встречу'):''
  sheet(name(g),html,edit,g.levels)
  rosterView={id,court:true}
 }
 function manage(id){
  const g=byId(id)
  if(!g||!own(g))return
  sheet('Редактировать встречу',
   (g.state==='pending'?action('Изменить время и корт','plan('+id+')'):'')+
   action('Отменить встречу','confirmExit('+id+')','danger wide')+
   action('Назад','detail('+id+')'))
 }
 function refresh(id){
  if(loading)return
  const previous=byId(id)
  groups=meetings
  const g=byId(id)
  if(!g){modal.close();toast('Игра больше недоступна');return}
  if(JSON.stringify(previous)===JSON.stringify(g))return
  const scroll=modal.scrollTop
  d=g.d
  code=g.invite||''
  detail(id)
  modal.scrollTop=scroll
 }
 function confirmExit(id){
  const op=own(byId(id))?'cancel':'leave'
  sheet(op==='cancel'?'Отменить для всех?':'Выйти из игры?',action('Подтвердить','act('+id+",'"+op+"')",'danger wide')+action('Назад','detail('+id+')'))
 }
 function act(id,op,amount,all=false){open(2,d,{id,op,amount,all,revision:byId(id).revision})}
 function move(){open(2,d,{...selected,id:moving,op:'move',revision:byId(moving).revision})}
 function review(id,op,target){
  open(2,d,{id,op,target,revision:byId(id).revision})
 }
 function remove(id,target){
  const r=byId(id).roster.find(x=>x.player===target)
  sheet('Удалить игрока?', '<p>'+esc(r.name)+' покинет состав.'+(r.paid?' Тестовая доля будет сброшена.':'')+'</p>'+
    action('Удалить',"review("+id+",'remove',"+target+")",'danger wide')+action('Назад','detail('+id+')'))
 }
 function invite(id){
  const g=byId(id)
  invitePlayers('court_'+g.invite,club+' · '+g.place+' · '+fmt(g.d)+' '+range(g)+' МСК',()=>detail(id))
 }
 function enter(){sheet('Приглашение','<label>Код игры<input id="ctCode" autocomplete="off"></label>'+action('Открыть игру','lookup()','primary wide'))}
 async function lookup(){
  project=pid;d=today;code=$('#ctCode').value.trim().toLowerCase()
  if(!/^[a-f0-9]{24}$/.test(code))return toast('Проверьте код')
  await open(1)
  const found=groups.find(g=>g.invite===code)
  if(!found)toast('Игра не найдена в этом клубе')
 }
 function launch(token){
  if(launched)return
  launched=true
  planOnly=!role
  if(!token)return
  project=pid;code=token;groups=meetings;tab=1
  const g=groups.find(g=>g.invite===code)
  if(!g)return sheet('Приглашение','<p>Игра завершена, отменена или ссылка недействительна.</p>')
  d=g.d;selectScheduleDate(d);page=0;render();detail(g.id)
 }
 return {review,remove,manage,refresh,card(g){return '<article class="game" onclick="if(!event.target.closest(\'button.stack\'))courts.show('+g.id+')">'+summary(g)+rosterPreview(g.roster,g.roster.length,g.capacity,0,'courts.show('+g.id+')')+'<button class="primary wide" type="button">'+(me(g)?'Моя игра':'Подробнее')+'</button></article>'},
  show(id){groups=meetings;project=pid;code=byId(id)?.invite||'';moving=0;tab=1;d=byId(id).d;detail(id)},profile(id,group){player(id,0,false,group,code)},open,launch,switchTab,plan,pick,save,detail,act,move,invite,enter,lookup,confirmExit,
  lengthOf(n){len=n;draw()}}
})()
