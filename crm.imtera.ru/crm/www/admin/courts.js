const desk=(()=>{
 const root=document.querySelector('#v-courts')
 let data
 const days=['Пн','Вт','Ср','Чт','Пт','Сб','Вс']
 const time=h=>String(h).padStart(2,'0')+':00'
 async function load(d=''){
  try{
   data=await api('courtDesk'+(d?'&day='+encodeURIComponent(d):''))
   draw()
  }catch(e){root.textContent=e.message}
 }
 async function send(body){
  try{
   await api('courtDesk',{method:'POST',headers:{'Content-Type':'application/json','X-Court':'1'},body:JSON.stringify({...body,pid:data.pid})})
   COURTS_CACHE=[]
   await load(data.day)
  }catch(e){alert(e.message)}
 }
 function draw(){
  const {day,courts,groups,grid,taken}=data
  root.innerHTML=`<div class="page-head"><h1 class="h1">Корты</h1><div class="sub">Расписание по Москве. Оплата в Telegram тестовая, деньги не списываются. Сбор игроков не занимает время.</div></div>
   <div class="cal-top"><input type="date" value="${day}" onchange="desk.load(this.value)"><button class="btn ghost" onclick="desk.refresh()">Обновить</button><button class="btn" onclick="desk.edit(0)">＋ Добавить корт</button></div>
   <div class="card"><div class="card-t">Расписание и тарифы</div>
    ${courts.map(c=>{
     const g=grid.find(x=>x.id==c.id)
     const venue=data.venues.find(v=>v.id==c.venue_id)
     const busy=taken.filter(b=>b.court_id==c.id)
     return `<div class="svcrow"><div><b>${esc(c.name)}</b><div class="muted">${g?esc(g.place):(venue?esc(venue.name)+' · ':'')+'Бронирование выключено'}</div></div><button class="btn ghost sm" onclick="desk.edit(${c.id})">Настроить</button></div>
      <div class="ct-hours">${g?Object.entries(g.hours).map(([h,price])=>'<button class="btn ghost sm" title="Закрыть час" onclick="desk.block('+c.id+','+h+',true)">'+time(h)+' · '+price+' ₽</button>').join('')||'Нет свободного времени':''}</div>
      ${data.closed.filter(x=>x.court_id==c.id).map(x=>'<button class="btn ghost sm" onclick="desk.block('+c.id+','+x.hour+',false)">'+time(x.hour)+' · Открыть</button>').join('')}
      ${busy.map(b=>'<p>'+time(b.hour)+' · Занято · '+esc(b.name)+' · '+esc(b.comment)+'</p>').join('')}`
    }).join('')||'<p>Добавьте первый корт и укажите тарифы.</p>'}</div>
    <div class="card"><div class="card-t">Игры и аренда из Telegram</div>${groups.map(g=>`
     <div class="svcrow"><div><b>${time(g.start_hour)}–${time(+g.start_hour + +g.duration)} · ${esc(g.place)} · ${+g.flexible?'Любой корт':esc(g.court)}</b>
     <p>${g.state==='booked'?'Корт забронирован':'Сбор без брони'} · ${g.roster.length}/${g.capacity} · Внесено ${g.roster.reduce((n,r)=>n+r.paid,0)/100} из ${g.total} ₽</p>
     <small>${g.roster.map(r=>esc(r.name)+(r.player==g.host_id?' (организатор)':'')+(r.paid?' ✓':'')).join(', ')}</small></div>
     <button class="btn ghost sm" onclick="desk.cancel(${g.id})">Отменить</button></div>`).join('')||'<p>На этот день записей нет</p>'}</div>`
 }
 function edit(id){
  if(!data.venues.length)return alert('Сначала добавьте локацию в настройках')
  const c=data.courts.find(c=>c.id==id)||{name:'',active:1}
  const week=c.week?JSON.parse(c.week).map(row=>{while(row.length<9)row.push(24,row.at(-1));return row}):days.map(()=>[8,23,18,'','',24,'',24,''])
  root.innerHTML=`<div class="page-head"><h1 class="h1">${id?'Настройки корта':'Новый корт'}</h1></div>
   <form class="card" id="court-edit"><label>Название <input name="title" required maxlength="100" value="${esc(c.name)}"></label>
   <label>Локация <select name="venue">${data.venues.map(v=>`<option value="${v.id}" ${v.id==c.venue_id?'selected':''}>${esc(v.name)}</option>`).join('')}</select></label>
   <p><label><input type="checkbox" name="active" ${+c.active?'checked':''}> Корт работает</label></p>
   <p><label><input type="checkbox" name="enabled" ${+c.enabled?'checked':''}> Открыть бронирование в Telegram</label></p>
   <div class="card-t">Часы и тарифы</div><p>Часы по Москве, стоимость в ₽ за час. Для ненужных тарифов укажите начало в 24 и повторите предыдущую цену. Для выходного укажите одинаковое начало и конец. В старом виджете аренды останутся только свободные часы с совпадающей ценой.</p>
   <div style="overflow:auto"><table><thead><tr><th>День</th><th>С</th><th>До</th><th>№2 с</th><th>№1 ₽</th><th>№2 ₽</th><th>№3 с</th><th>№3 ₽</th><th>№4 с</th><th>№4 ₽</th></tr></thead>
   <tbody>${week.map((line,i)=>'<tr><td>'+days[i]+'</td>'+line.map((v,j)=>`<td><input aria-label="${days[i]} ${['Начало','Конец','Тариф 2 с','Цена 1','Цена 2','Тариф 3 с','Цена 3','Тариф 4 с','Цена 4'][j]}" type="number" min="${(j<3||j===5||j===7)?0:1}" max="${(j<3||j===5||j===7)?24:999999}" value="${v}" required></td>`).join('')+'</tr>').join('')}</tbody></table></div>
   <p><button type="button" class="btn ghost sm" id="copy-hours">Как в понедельник на всю неделю</button></p>
   <button class="btn">Сохранить</button> <button type="button" class="btn ghost" onclick="desk.draw()">Назад</button></form>`
  const form=$('#court-edit'),fields=form.elements,nums=Array.from(form.querySelectorAll('[type=number]'))
  $('#copy-hours').onclick=()=>nums.forEach((n,i)=>n.value=nums[i%9].value)
  form.onsubmit=e=>{
   e.preventDefault()
   send({id,name:fields.namedItem('title').value,venue:+fields.venue.value,enabled:fields.enabled.checked,active:fields.active.checked,week:days.map((_,i)=>nums.slice(9*i,9*i+9).map(x=>+x.value))})
  }
 }
 return {load,edit,draw,block(id,hour,closed){if(confirm((closed?'Закрыть':'Открыть')+' время '+time(hour)+' на '+data.day+'?'))send({op:'block',id,hour:+hour,day:data.day,closed})},refresh(){load(data.day)},cancel(id){if(confirm('Отменить встречу для всех участников и освободить часы?'))send({op:'cancel',id})}}
})()
