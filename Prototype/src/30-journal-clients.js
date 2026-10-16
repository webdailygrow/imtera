/* ===== v5: журнал День/Неделя/Месяц, фильтры, клиенты, сотрудники ===== */
(function(){
  var css=''
  +'.rc-bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px}'
  +'.rc-seg{display:inline-flex;background:var(--card-2,#f3f5f9);border:1px solid var(--line);border-radius:9px;padding:3px}'
  +'.rc-seg button{border:0;background:transparent;font:inherit;font-size:12.5px;font-weight:600;color:var(--ink-2);padding:6px 14px;border-radius:7px;cursor:pointer}'
  +'.rc-seg button.on{background:var(--brand);color:#fff}'
  +'.rc-nav{display:inline-flex;align-items:center;gap:4px;border:1px solid var(--line);border-radius:9px;padding:3px 6px;background:#fff}'
  +'.rc-nav button{border:0;background:transparent;cursor:pointer;color:var(--ink-2);font:inherit;font-size:14px;padding:4px 8px;border-radius:6px}'
  +'.rc-nav b{font-size:13px;padding:0 6px;white-space:nowrap}'
  +'.rc-sel{position:relative}'
  +'.rc-selbtn{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:9px;padding:8px 12px;background:#fff;font:inherit;font-size:13px;font-weight:600;color:var(--ink-2);cursor:pointer}'
  +'.rc-pop{position:absolute;top:calc(100% + 6px);left:0;background:#fff;border:1px solid var(--line);border-radius:10px;box-shadow:0 10px 30px rgba(16,24,40,.12);padding:8px;min-width:200px;z-index:20;display:none}'
  +'.rc-pop.open{display:block}'
  +'.rc-pop label{display:flex;align-items:center;gap:8px;padding:7px 8px;border-radius:7px;font-size:13px;cursor:pointer;color:var(--ink-2)}'
  +'.rc-pop label:hover{background:#f5f6fa}'
  +'.rc-right{margin-left:auto;display:inline-flex;gap:8px}'
  /* day grid */
  +'.jg{border:1px solid var(--line);border-radius:12px;overflow:auto;background:#fff}'
  +'.jg table{border-collapse:collapse;width:100%;min-width:640px}'
  +'.jg th,.jg td{border-bottom:1px solid var(--line);border-right:1px solid var(--line);vertical-align:top}'
  +'.jg th:last-child,.jg td:last-child{border-right:0}'
  +'.jg thead th{position:sticky;top:0;background:#fff;z-index:3;padding:12px 8px;text-align:center}'
  +'.jg .thhead{display:flex;flex-direction:column;align-items:center;gap:4px}'
  +'.jg .thav{width:30px;height:30px;border-radius:50%;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px}'
  +'.jg .thn{font-size:13px;font-weight:700;color:var(--ink)}.jg .thr{font-size:11px;color:var(--ink-3)}'
  +'.jg td.tcol,.jg th.tcol{width:60px;background:#fafbfc;position:sticky;left:0;z-index:2;text-align:right;padding:8px 10px;font-size:12px;color:var(--ink-3);font-weight:600}'
  +'.jg thead th.tcol{z-index:4}'
  +'.jg td.cell{height:56px;padding:4px;position:relative;cursor:pointer}'
  +'.jg td.cell:hover{background:#f7faff}'
  +'.jg td.cell:hover::after{content:"＋";position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#9bbcf5;font-size:18px}'
  +'.ap{border-radius:8px;padding:6px 8px;font-size:12px;border-left:3px solid;cursor:pointer;height:100%;overflow:hidden}'
  +'.ap .apn{font-weight:700;color:var(--ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
  +'.ap .aps{color:var(--ink-2);font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
  +'.ap .apx{font-size:11px;font-weight:600;margin-top:2px}'
  +'.ap.open{background:#eaf7ee;border-color:#16a34a}.ap.open .apx{color:#16a34a}'
  +'.ap.link{background:#eef3fe;border-color:#1d5bd4}.ap.link .apx{color:#1d5bd4}'
  +'.ap.cancel{background:#f6ebea;border-color:#e0524c}.ap.cancel .apx{color:#c23b36}.ap.cancel .apn{text-decoration:line-through;opacity:.75}'
  +'.ap.slot{background:#f3f4f6;border-color:#9ca3af}.ap.slot .apx{color:#6b7280}'
  +'.ap.camp{background:#fdf3e2;border-color:#d97706}.ap.camp .apx{color:#b45309}'
  /* week */
  +'.wk{display:grid;grid-template-columns:repeat(7,1fr);gap:8px}'
  +'.wk .wd{border:1px solid var(--line);border-radius:10px;padding:8px;min-height:160px;background:#fff}'
  +'.wk .wdh{font-size:12px;font-weight:700;margin-bottom:8px;text-align:center}.wk .wdh span{color:var(--ink-3);font-weight:600}'
  +'.wk .wc{font-size:11px;border-radius:6px;padding:4px 6px;margin-bottom:5px;border-left:3px solid;cursor:pointer}'
  /* month */
  +'.mo{display:grid;grid-template-columns:repeat(7,1fr);gap:6px}'
  +'.mo .mh{font-size:11px;color:var(--ink-3);text-align:center;font-weight:700;padding:4px}'
  +'.mo .mc{border:1px solid var(--line);border-radius:9px;min-height:78px;padding:6px;background:#fff;cursor:pointer}'
  +'.mo .mc.off{background:repeating-linear-gradient(45deg,#f4f6f9,#f4f6f9 6px,#eef1f6 6px,#eef1f6 12px);color:var(--ink-3);border-style:dashed}'
  +'.mo .md{font-size:12px;font-weight:700;display:flex;align-items:center;gap:6px}'
  +'.mo .mc.off .md{color:var(--ink-3);font-weight:600}'
  +'.mo .mo-tag{font-size:9px;font-weight:700;color:#fff;background:#aab4c4;border-radius:4px;padding:1px 5px;letter-spacing:.02em;text-transform:uppercase}'
  +'.mo .mcnt{margin-top:6px;font-size:11px;color:var(--brand);font-weight:700}'
  +'.mo .mc.off .mcnt{color:var(--ink-3)}'
  +'.mo .mc.today .md{background:var(--brand);color:#fff;border-radius:50%;width:22px;height:22px;display:flex;align-items:center;justify-content:center}'
  /* generic tables for clients/staff */
  +'.seglink{font-size:13px;font-weight:600;color:var(--brand);cursor:pointer;margin-right:16px}'
  +'.dgtable{width:100%;border-collapse:collapse;font-size:13px}.dgtable th,.dgtable td{text-align:left;padding:11px 10px;border-bottom:1px solid var(--line)}'
  +'.dgtable th{font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--ink-4)}'
  +'.dgtable tr,.dgtable tbody tr{cursor:pointer}.dgtable tbody tr:hover{background:#f7faff}'
  +'.miniav{width:28px;height:28px;border-radius:50%;color:#fff;font-weight:700;font-size:11px;display:inline-flex;align-items:center;justify-content:center;margin-right:8px;vertical-align:middle}'
  +'.tag{font-size:11px;font-weight:600;padding:2px 8px;border-radius:6px}'
  +'.dw{z-index:1000!important}'
  +'#rc-layout button.on{background:#eef1f6;color:var(--ink-2,#475467);box-shadow:none}'
  +'#rc-layout button{color:var(--ink-3)}'
  +'.wk-add{width:100%;margin-top:6px;border:1px dashed var(--line-strong,#cbd5e1);background:#fff;color:var(--ink-3);border-radius:8px;padding:7px;font:inherit;font-size:12px;font-weight:600;cursor:pointer}'
  +'.wk-add:hover{border-color:var(--brand);color:var(--brand);background:#f7faff}'
  +'.em{position:fixed;inset:0;background:rgba(16,24,40,.4);display:none;align-items:center;justify-content:center;z-index:1100}'
  +'.em.open{display:flex}'
  +'.em-card{background:#fff;border-radius:16px;width:440px;max-width:94vw;max-height:90vh;overflow:auto;box-shadow:0 20px 60px rgba(16,24,40,.25)}'
  +'.em-h{display:flex;align-items:center;padding:18px 20px;border-bottom:1px solid var(--line);font-weight:700}'
  +'.em-b{padding:18px 20px;display:grid;gap:12px}'
  +'.em-b label{font-size:12px;font-weight:600;color:var(--ink-2);display:block;margin-bottom:5px}'
  +'.em-b input,.em-b select{width:100%;padding:10px 12px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px;color:var(--ink);background:#fff}'
  +'.em-b .row2{display:grid;grid-template-columns:1fr 1fr;gap:12px}'
  +'.em-f{padding:14px 20px;border-top:1px solid var(--line);display:flex;gap:8px}'
  +'.ev-card{background:#fff;border-radius:16px;width:940px;max-width:96vw;height:86vh;max-height:760px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(16,24,40,.25)}'
  +'.ev-top{display:flex;flex:1;min-height:0;position:relative}'
  +'.ev-side{width:240px;flex-shrink:0;border-right:1px solid var(--line);background:#fafbfc;padding:16px;overflow:auto}'
  +'.ev-sum{background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px;margin-bottom:14px}'
  +'.ev-tabbtn{display:block;width:100%;text-align:left;border:1px solid var(--line);border-radius:9px;padding:10px 12px;margin-bottom:8px;background:#fff;cursor:pointer;font:inherit;font-size:13px;font-weight:600;color:var(--ink-2)}'
  +'.ev-tabbtn.on{border-color:var(--brand);background:#eff4ff;color:var(--brand)}'
  +'.ev-main{flex:1;padding:22px;overflow:auto}'
  +'.ev-foot{border-top:1px solid var(--line);padding:12px 20px;display:flex;gap:8px;align-items:center}'
  +'.ev-foot .bn-pri,.ev-foot .bn-sec{margin-left:0}.ev-foot .bn-gh{margin-right:auto}'
  +'.cli-row{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--line)}'
  +'.cli-add{display:grid;grid-template-columns:1fr 1fr auto;gap:8px;margin-top:16px}'
  +'.cli-add input{padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px}'
  +'.fl2{display:block;font-size:12px;font-weight:600;color:var(--ink-2);margin:0 0 6px}'
  +'.row2b{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px}.row2b select{width:100%;padding:9px 11px;border:1px solid var(--line-strong,#d1d5db);border-radius:9px;font:inherit;font-size:13px}'
  +'.note2{background:#fef3c7;color:#92400e;border-radius:9px;padding:10px 12px;font-size:12.5px;margin-bottom:14px}'
  +'.ckl{display:inline-flex;align-items:center;gap:7px;font-size:13px;color:var(--ink-2);margin-right:18px}';
  var s=document.createElement('style');s.textContent=css;document.head.appendChild(s);

  /* ---------- data ---------- */
  var STAFF=[
    {id:'mar',n:'Мартынов Илья',r:'тренер',c:'#1d5bd4',k:'staff'},
    {id:'orl',n:'Орлова Мария',r:'тренер',c:'#0ea5e9',k:'staff'},
    {id:'pet',n:'Петров Сергей',r:'тренер',c:'#1d5bd4',k:'staff'},
    {id:'court',n:'Корт Мякинино',r:'корт',c:'#7c3aed',k:'res'},
    {id:'hall',n:'Зал большой',r:'зал',c:'#0891b2',k:'res'},
    {id:'beach',n:'Пляжка',r:'площадка',c:'#d97706',k:'res'},
    {id:'camp',n:'Кэмпы и выезды',r:'выезд',c:'#b45309',k:'res'}
  ];
  var SERVICES=['Классическая тренировка','Пляжный волейбол','Аренда корта','Детская группа','Группа · набор','Кэмп'];
  var ALLTIMES=['10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'];
  var STX={open:'Открытая',link:'Закрытая',cancel:'Отмена',slot:'Свободный слот',camp:'Кэмп'};
  /* ---- даты ---- */
  var MON=['января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
  var MONN=['Январь','Февраль','Март','Апрель','Май','Июнь','Июль','Август','Сентябрь','Октябрь','Ноябрь','Декабрь'];
  var DOW=['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
  var TODAY=new Date(2026,9,3);
  function iso(d){return d.getFullYear()+'-'+('0'+(d.getMonth()+1)).slice(-2)+'-'+('0'+d.getDate()).slice(-2);}
  function addD(d,n){var x=new Date(d);x.setDate(x.getDate()+n);return x;}
  function weekStart(d){var x=new Date(d);var w=(x.getDay()+6)%7;return addD(x,-w);}
  function cid(){return 'e'+Math.random().toString(36).slice(2,8);}
  var anchor=new Date(TODAY);

  function sampleClients(n,paid){var names=['Нелли','Инга','Галина','Харитонова Ирина','Копанева А.','Силантьева М.','Пахомова О.','Комарова В.'];var out=[];for(var i=0;i<n;i++)out.push({name:names[i%names.length],phone:'+7 9'+(60+i)+'5 '+(100+i)+'-'+(10+i),pay:(paid||i%3!==0)?'paid':'wait',came:false,sub:(i%2===0?{left:(8-i>0?8-i:3)}:null)});return out;}
  function priceOf(sr){return ({'Классическая тренировка':1200,'Пляжный волейбол':1000,'Аренда корта':1800,'Детская группа':900,'Группа · набор':1200})[sr]||1200;}
  var EVENTS=[
    {id:cid(),s:'orl',date:iso(TODAY),t:'10:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(8,true)},
    {id:cid(),s:'court',date:iso(TODAY),t:'11:00',title:'Аренда корта',sr:'Аренда корта',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'mar',date:iso(TODAY),t:'12:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:[{name:'Сидоров А.',phone:'+7 926 551-68-59',pay:'paid',came:false}]},
    {id:cid(),s:'pet',date:iso(TODAY),t:'18:00',title:'Группа · набор',sr:'Группа · набор',st:'open',cap:12,clients:sampleClients(3,true)},
    {id:cid(),s:'mar',date:iso(TODAY),t:'19:00',title:'Классическая · VIP',sr:'Классическая тренировка',st:'open',cap:1,clients:[{name:'Анна Петрова',phone:'+7 926 699-24-89',pay:'paid',came:false}]},
    {id:cid(),s:'court',date:iso(TODAY),t:'19:00',title:'Аренда корта',sr:'Аренда корта',st:'open',cap:1,clients:[{name:'Игорь Соколов',phone:'+7 925 059-20-09',pay:'paid',came:false}]},
    {id:cid(),s:'orl',date:iso(TODAY),t:'20:00',title:'Пляжный волейбол',sr:'Пляжный волейбол',st:'link',cap:6,clients:sampleClients(2,false)},
    {id:cid(),s:'mar',date:iso(addD(TODAY,-2)),t:'11:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'pet',date:iso(addD(TODAY,1)),t:'10:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(5,true)},
    {id:cid(),s:'orl',date:iso(addD(TODAY,1)),t:'18:00',title:'Силовая с мячом',sr:'Группа · набор',st:'open',cap:8,clients:sampleClients(4,true)},
    /* соседние месяцы — для вида «Месяц» и «серых» дней */
    {id:cid(),s:'mar',date:'2026-09-28',t:'11:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'orl',date:'2026-09-29',t:'18:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(6,true)},
    {id:cid(),s:'pet',date:'2026-09-30',t:'19:00',title:'Группа · набор',sr:'Группа · набор',st:'open',cap:12,clients:sampleClients(4,true)},
    {id:cid(),s:'court',date:'2026-11-01',t:'10:00',title:'Аренда корта',sr:'Аренда корта',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'mar',date:'2026-11-02',t:'12:00',title:'Классическая · VIP',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    {id:cid(),s:'orl',date:'2026-11-05',t:'20:00',title:'Пляжный волейбол',sr:'Пляжный волейбол',st:'cancel',cap:6,clients:sampleClients(3,false)},
    {id:cid(),s:'pet',date:'2026-11-06',t:'18:00',title:'Детская группа',sr:'Детская группа',st:'open',cap:8,clients:sampleClients(7,true)},
    {id:cid(),s:'mar',date:'2026-11-10',t:'19:00',title:'Классическая тренировка',sr:'Классическая тренировка',st:'open',cap:1,clients:sampleClients(1,true)},
    /* кэмпы и выезды — многодневные события, ресурс «Кэмпы и выезды» */
    {id:cid(),s:'camp',date:'2026-10-10',t:'10:00',title:'Турция. Яхтинг',sr:'Кэмп',st:'camp',cap:14,place:'Турция',range:'10–17 окт',clients:sampleClients(9,true)},
    {id:cid(),s:'camp',date:'2026-10-24',t:'10:00',title:'Кемп в Турции',sr:'Кэмп',st:'camp',cap:20,place:'Турция, Сиде',range:'24 окт – 1 ноя',clients:sampleClients(12,true)},
    {id:cid(),s:'camp',date:'2026-11-06',t:'10:00',title:'Кемп, база Кимры',sr:'Кэмп',st:'camp',cap:16,place:'Кимры, Тверская обл.',range:'6–8 ноя',clients:sampleClients(8,true)},
    {id:cid(),s:'camp',date:'2026-11-20',t:'10:00',title:'Отель Gopark',sr:'Кэмп',st:'camp',cap:16,place:'Химки, МО',range:'20–22 ноя',clients:sampleClients(6,true)},
    {id:cid(),s:'camp',date:'2026-12-04',t:'10:00',title:'Рязань, Сумбулово',sr:'Кэмп',st:'camp',cap:18,place:'Рязань, Сумбулово',range:'4–6 дек',clients:sampleClients(7,true)},
    {id:cid(),s:'camp',date:'2026-12-19',t:'10:00',title:'Кемп в Египте',sr:'Кэмп',st:'camp',cap:20,place:'Дахаб',range:'19–27 дек',clients:sampleClients(10,true)}
  ];
  var DOWS=['Вс','Пн','Вт','Ср','Чт','Пт','Сб'];
  var view='week', layout='table', staffSel=STAFF.map(function(x){return x.id;}), servSel='all', filterTab='staff';
  try{var _sl=localStorage.getItem('dg-sched-layout');if(_sl==='tile'||_sl==='table')layout=_sl;}catch(e){}
  function initials(n){var p=n.split(' ');return (p[0][0]||'')+(p[1]?p[1][0]:'');}

  var rec=document.getElementById('p-rec');
  if(!rec)return;
  var jour=document.getElementById('rec-jour'), list=document.getElementById('rec-list');
  var oldToolbar=jour?jour.previousElementSibling:null;
  if(oldToolbar)oldToolbar.style.display='none';
  if(jour)jour.style.display='none';
  if(list)list.style.display='none';

  var host=document.createElement('div');rec.appendChild(host);

  function dateLabel(){
    if(view==='day'){var dn=DOW[anchor.getDay()];var lbl=(iso(anchor)===iso(TODAY)?'Сегодня':dn.charAt(0).toUpperCase()+dn.slice(1))+', '+anchor.getDate()+' '+MON[anchor.getMonth()];return lbl;}
    if(view==='week'){var a=weekStart(anchor),b=addD(a,6);return a.getDate()+' '+MON[a.getMonth()].slice(0,3)+' – '+b.getDate()+' '+MON[b.getMonth()].slice(0,3);}
    return MONN[anchor.getMonth()]+' '+anchor.getFullYear();
  }
  function toolbar(){
    return '<div class="rc-bar">'
      +'<div class="rc-nav"><button data-nav="-1">‹</button><b id="rc-date">'+dateLabel()+'</b><button data-nav="1">›</button></div>'
      +'<button class="rc-selbtn" data-today="1" style="font-weight:600">Сегодня</button>'
      +'<div class="rc-seg" id="rc-view">'
        +'<button data-v="day" class="'+(view==='day'?'on':'')+'">День</button>'
        +'<button data-v="week" class="'+(view==='week'?'on':'')+'">Неделя</button>'
        +'<button data-v="month" class="'+(view==='month'?'on':'')+'">Месяц</button>'
      +'</div>'
      +'<div class="rc-seg" id="rc-layout"><button data-l="tile" class="'+(layout==='tile'?'on':'')+'" title="Плитка" style="font-size:15px;line-height:1">▦</button><button data-l="table" class="'+(layout==='table'?'on':'')+'" title="Таблица" style="font-size:15px;line-height:1">☰</button></div>'
      +'<div class="rc-sel"><button class="rc-selbtn" data-pop="staff">Сотрудники и ресурсы: '+(staffSel.length===STAFF.length?'все':staffSel.length)+' ▾</button>'
        +'<div class="rc-pop" id="pop-staff" style="min-width:240px">'
          +'<div class="rc-seg" style="margin-bottom:8px"><button data-tab="staff" class="'+(filterTab==='staff'?'on':'')+'">Сотрудники</button><button data-tab="res" class="'+(filterTab==='res'?'on':'')+'">Ресурсы</button></div>'
          +STAFF.filter(function(x){return x.k===filterTab;}).map(function(x){return '<label><input type="checkbox" data-sf="'+x.id+'"'+(staffSel.indexOf(x.id)>=0?' checked':'')+'> '+x.n+' <span style="margin-left:auto;font-size:11px;color:var(--ink-3)">'+x.r+'</span></label>';}).join('')
        +'</div></div>'
      +'<div class="rc-sel"><button class="rc-selbtn" data-pop="serv">Услуги: '+(servSel==='all'?'все':'1')+' ▾</button>'
        +'<div class="rc-pop" id="pop-serv"><label><input type="radio" name="sv" data-sv="all"'+(servSel==='all'?' checked':'')+'> Все услуги</label>'+SERVICES.map(function(x){return '<label><input type="radio" name="sv" data-sv="'+x+'"'+(servSel===x?' checked':'')+'> '+x+'</label>';}).join('')+'</div></div>'
      +'<button class="bn bn-pri" data-addrec="1" style="margin-left:auto"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" style="vertical-align:-2px"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Добавить запись</button>'
      +'</div>';
  }
  function visStaff(){return STAFF.filter(function(x){return staffSel.indexOf(x.id)>=0;});}
  function okServ(a){return servSel==='all'||a.sr===servSel;}
  function evAt(dateIso,sid,t){return EVENTS.filter(function(e){return e.date===dateIso&&e.s===sid&&e.t===t&&okServ(e);})[0];}
  function sColor(e){return e.st==='camp'?'#b45309':e.st==='open'?'#16a34a':e.st==='cancel'?'#e0524c':'#1d5bd4';}
  function sBg(e){return e.st==='camp'?'#fdf3e2':e.st==='open'?'#eaf7ee':e.st==='cancel'?'#f6ebea':'#eef3fe';}
  function cap(e){return e.st==='camp'?(e.place||e.range||'выезд'):(e.clients.length+'/'+e.cap+' мест');}

  function dayGrid(){
    var sts=visStaff(), di=iso(anchor);
    var h='<div class="jg"><table><thead><tr><th class="tcol">Время</th>'+sts.map(function(x){return '<th><div class="thhead"><span class="thav" style="background:'+x.c+'">'+initials(x.n)+'</span><span class="thn">'+x.n+'</span><span class="thr">'+x.r+'</span></div></th>';}).join('')+'<th class="addcol-th"><button class="addcol-btn" data-addcol="1" title="Добавить сотрудника или ресурс">＋</button></th></tr></thead><tbody>';
    ALLTIMES.forEach(function(t){
      h+='<tr><td class="tcol">'+t+'</td>';
      sts.forEach(function(x){
        var e=evAt(di,x.id,t);
        if(e)h+='<td class="cell" data-filled="1"><div class="ap '+e.st+'" data-id="'+e.id+'"><div class="apn">'+e.title+'</div><div class="aps">'+cap(e)+'</div><div class="apx">'+STX[e.st]+'</div></div></td>';
        else h+='<td class="cell" data-s="'+x.id+'" data-t="'+t+'"></td>';
      });
      h+='<td class="addcol-cell"></td></tr>';
    });
    return h+'</tbody></table></div>';
  }
  function weekGrid(){
    var ws=weekStart(anchor);
    return '<div class="wk">'+[0,1,2,3,4,5,6].map(function(i){
      var d=addD(ws,i), di=iso(d), today=di===iso(TODAY);
      var evs=EVENTS.filter(function(e){return e.date===di&&okServ(e)&&staffSel.indexOf(e.s)>=0;}).sort(function(a,b){return a.t<b.t?-1:1;});
      return '<div class="wd"><div class="wdh"'+(today?' style="color:var(--brand)"':'')+'>'+d.getDate()+' '+MON[d.getMonth()]+' <span>('+DOWS[d.getDay()]+')</span></div>'
        +evs.map(function(e){return '<div class="wc" data-id="'+e.id+'" style="background:'+sBg(e)+';border-color:'+sColor(e)+'"><b>'+e.t+'</b> '+e.title+'</div>';}).join('')
        +'<button class="wk-add" data-wadd="'+di+'">＋ событие</button>'
        +'</div>';
    }).join('')+'</div>';
  }
  function monthGrid(){
    var names=['пн','вт','ср','чт','пт','сб','вс'];
    var first=new Date(anchor.getFullYear(),anchor.getMonth(),1);
    var off=(first.getDay()+6)%7;
    var start=addD(first,-off);
    var h='<div class="mo">'+names.map(function(n){return '<div class="mh">'+n+'</div>';}).join('');
    for(var i=0;i<42;i++){
      var d=addD(start,i), di=iso(d), inMonth=d.getMonth()===anchor.getMonth();
      var c=EVENTS.filter(function(e){return e.date===di&&okServ(e)&&staffSel.indexOf(e.s)>=0;}).length;
      h+='<div class="mc'+(inMonth?'':' off')+(di===iso(TODAY)?' today':'')+'" data-day="'+di+'"><div class="md">'+d.getDate()+(inMonth?'':'<span class="mo-tag">'+MON[d.getMonth()].slice(0,3)+'</span>')+'</div>'+(c?'<div class="mcnt">'+c+' событ.</div>':'')+'</div>';
      if(i>=34&&d.getMonth()!==anchor.getMonth()&&d.getDay()===0)break;
    }
    return h+'</div>';
  }
  function inRange(di){
    if(view==='day')return di===iso(anchor);
    if(view==='week'){var a=iso(weekStart(anchor)),b=iso(addD(weekStart(anchor),6));return di>=a&&di<=b;}
    var d=new Date(di+'T00:00:00');return d.getMonth()===anchor.getMonth()&&d.getFullYear()===anchor.getFullYear();
  }
  function tableGrid(){
    var rows=EVENTS.filter(function(e){return inRange(e.date)&&okServ(e)&&staffSel.indexOf(e.s)>=0;}).sort(function(a,b){return (a.date+a.t)<(b.date+b.t)?-1:1;});
    if(!rows.length)return '<div class="jg" style="padding:28px;text-align:center;color:var(--ink-3)">Нет событий в выбранном периоде</div>';
    var sn=function(id){return (STAFF.filter(function(x){return x.id===id;})[0]||{}).n||'—';};
    return '<div class="rc-table" style="background:var(--card);border:1px solid var(--line);border-radius:12px;overflow:hidden;margin-top:4px"><table class="dgtable" style="background:var(--card)"><thead><tr><th>Дата</th><th>Время</th><th>Событие</th><th>Сотрудник / ресурс</th><th>Услуга</th><th>Места</th><th>Статус</th></tr></thead><tbody>'
      +rows.map(function(e){var d=new Date(e.date+'T00:00:00');return '<tr data-id="'+e.id+'" style="cursor:pointer"><td style="white-space:nowrap;color:var(--ink-3)">'+d.getDate()+' '+MON[d.getMonth()].slice(0,3)+' <span style="font-size:11px">('+DOWS[d.getDay()]+')</span></td><td style="white-space:nowrap"><b>'+e.t+'</b></td><td>'+e.title+'</td><td>'+sn(e.s)+'</td><td style="color:var(--ink-3)">'+e.sr+'</td><td style="white-space:nowrap">'+cap(e)+'</td><td><span class="dg-st" style="background:'+sBg(e)+';color:'+sColor(e)+'">'+STX[e.st]+'</span></td></tr>';}).join('')
      +'</tbody></table></div>';
  }
  function grid(){return layout==='table'?tableGrid():view==='day'?dayGrid():view==='week'?weekGrid():monthGrid();}
  function render(){host.innerHTML=toolbar()+'<div id="rc-grid">'+grid()+'</div>';if(window.__DG_cliRefresh)window.__DG_cliRefresh();}
  function regrid(){document.getElementById('rc-grid').innerHTML=grid();if(window.__DG_cliRefresh)window.__DG_cliRefresh();}
  /* ---- связь с настройками «Ресурсы» (модуль 90): список ресурсов, их брони, переход в расписание ---- */
  /* кэмпы/выезды — это услуга, а не бронируемый ресурс, поэтому в список ресурсов не попадают */
  window.__DG_RES=STAFF.filter(function(x){return x.k==='res'&&x.id!=='camp';}).map(function(x){return {id:x.id,n:x.n,r:x.r};});
  window.__DG_rangeLabel=function(){return dateLabel();};
  window.__DG_resEvents=function(id){return EVENTS.filter(function(e){return e.s===id;}).sort(function(a,b){return (a.date+a.t)<(b.date+b.t)?-1:1;}).map(function(e){var d=new Date(e.date+'T00:00:00');return {when:d.getDate()+' '+MON[d.getMonth()].slice(0,3)+', '+e.t,title:e.title,cap:cap(e)};});};
  window.__DG_showRes=function(id){filterTab='res';staffSel=[id];view=view==='month'?'week':view;var sb=document.querySelector('[data-rst="sched"]');if(sb)sb.click();render();var nav=document.querySelector('.snav[data-p="rec"]');if(window.go)window.go('rec',nav);window.scrollTo({top:0});};
  window.__DG_bookedClients=function(){
    var map={},order=[];
    EVENTS.filter(function(e){return inRange(e.date)&&okServ(e)&&staffSel.indexOf(e.s)>=0;})
      .sort(function(a,b){return (a.date+a.t)<(b.date+b.t)?-1:1;})
      .forEach(function(e){var d=new Date(e.date+'T00:00:00');var when=d.getDate()+' '+MON[d.getMonth()].slice(0,3)+', '+e.t;
        (e.clients||[]).forEach(function(c){var k=(c.name||'')+'|'+(c.phone||'');if(!map[k]){map[k]={name:c.name,phone:c.phone,pay:c.pay,when:when,service:e.sr,n:0};order.push(k);}map[k].n++;});});
    return order.map(function(k){return map[k];});
  };
  render();
  if(window.__DG_cliRefresh)window.__DG_cliRefresh();

  host.addEventListener('click',function(e){
    if(e.target.closest('[data-addcol]')){openAddCol();return;}
    var tab=e.target.closest('[data-tab]');
    if(tab){filterTab=tab.getAttribute('data-tab');render();var ps=document.getElementById('pop-staff');if(ps)ps.classList.add('open');return;}
    var vb=e.target.closest('[data-v]');
    if(vb){view=vb.getAttribute('data-v');render();return;}
    var lb=e.target.closest('[data-l]');
    if(lb){layout=lb.getAttribute('data-l');try{localStorage.setItem('dg-sched-layout',layout);}catch(e2){}render();return;}
    var trr=e.target.closest('.rc-table tr[data-id]');
    if(trr){openEventEdit(trr.getAttribute('data-id'));return;}
    if(e.target.closest('[data-today]')){anchor=new Date(TODAY);render();return;}
    var nb=e.target.closest('[data-nav]');
    if(nb){var dir=+nb.getAttribute('data-nav');anchor=addD(anchor,view==='day'?dir:view==='week'?dir*7:0);if(view==='month')anchor=new Date(anchor.getFullYear(),anchor.getMonth()+dir,1);render();return;}
    var pop=e.target.closest('[data-pop]');
    if(pop){var p=document.getElementById('pop-'+pop.getAttribute('data-pop'));document.querySelectorAll('.rc-pop').forEach(function(x){if(x!==p)x.classList.remove('open');});p.classList.toggle('open');return;}
    var sf=e.target.closest('[data-sf]');
    if(sf){var id=sf.getAttribute('data-sf');if(sf.checked){if(staffSel.indexOf(id)<0)staffSel.push(id);}else{staffSel=staffSel.filter(function(x){return x!==id;});}regrid();syncSelLabels();return;}
    var sv=e.target.closest('[data-sv]');
    if(sv){servSel=sv.getAttribute('data-sv');regrid();syncSelLabels();return;}
    var mday=e.target.closest('.mc[data-day]');
    if(mday&&view==='month'){anchor=new Date(mday.getAttribute('data-day')+'T00:00:00');view='day';render();return;}
    var wadd=e.target.closest('[data-wadd]');
    if(wadd){openEventEdit(null,{date:wadd.getAttribute('data-wadd')});return;}
    // существующее событие: клик по карточке .ap/.wc ИЛИ по ячейке, в которой она лежит (день)
    var ap=e.target.closest('.ap, .wc');
    if(!ap){var cc=e.target.closest('td.cell');if(cc)ap=cc.querySelector('.ap[data-id]');}
    if(ap&&ap.getAttribute('data-id')){openEventEdit(ap.getAttribute('data-id'));return;}
    var cell=e.target.closest('td.cell[data-s]');
    if(cell){openEventEdit(null,{s:cell.getAttribute('data-s'),t:cell.getAttribute('data-t'),date:iso(anchor)});return;}
    if(e.target.closest('[data-addrec]')){openEventEdit(null,{date:iso(anchor)});return;}
  });
  var oldAdd=document.querySelector('#p-rec .page-head button');if(oldAdd)oldAdd.style.display='none';
  function syncSelLabels(){var b1=host.querySelector('[data-pop="staff"]');if(b1)b1.textContent='Сотрудники и ресурсы: '+(staffSel.length===STAFF.length?'все':staffSel.length)+' ▾';var b2=host.querySelector('[data-pop="serv"]');if(b2)b2.textContent='Услуги: '+(servSel==='all'?'все':'1')+' ▾';}

  /* ---- добавление столбца (сотрудник / ресурс) в журнал ---- */
  (function(){var s=document.createElement('style');s.textContent='.addcol-th{width:44px}.addcol-btn{width:28px;height:28px;border-radius:8px;border:1px dashed #bcd3f7;background:var(--card);color:var(--brand);font-size:16px;cursor:pointer;line-height:1}.addcol-btn:hover{background:var(--brand-050)}.addcol-cell{border-left:1px solid var(--line)}';document.head.appendChild(s);})();
  var acm=document.createElement('div');acm.className='em';acm.id='m-addcol';document.body.appendChild(acm);
  var acKind='staff';
  acm.addEventListener('click',function(e){
    if(e.target===acm||e.target.closest('[data-acx]')){acm.classList.remove('open');return;}
    var k=e.target.closest('[data-ack]');if(k){acKind=k.getAttribute('data-ack');acRender();return;}
    if(e.target.closest('[data-acadd]')){
      var nm=(document.getElementById('ac-name').value||'').trim();if(!nm){document.getElementById('ac-name').focus();return;}
      var role=acKind==='staff'?'тренер':((document.getElementById('ac-rtype')||{}).value||'ресурс');
      var color=acKind==='staff'?'#1d5bd4':'#6b40e6';
      var it={id:cid(),n:nm,r:role,k:acKind,c:color};
      STAFF.push(it);staffSel.push(it.id);acm.classList.remove('open');render();
    }
  });
  function acRender(){
    acm.innerHTML='<div class="em-card"><div class="em-h">Добавить столбец<button class="dw-x" data-acx="1" style="margin-left:auto">×</button></div>'
      +'<div class="em-b">'
      +'<div><label>Что добавить</label><div class="vtoggle" style="margin:4px 0 0;display:inline-flex"><button class="'+(acKind==="staff"?"on":"")+'" data-ack="staff">Сотрудник</button><button class="'+(acKind==="res"?"on":"")+'" data-ack="res">Ресурс</button></div></div>'
      +'<div style="margin-top:12px"><label>Название</label><input id="ac-name" placeholder="'+(acKind==="staff"?"Имя сотрудника, напр. Смирнов Пётр":"Название, напр. Корт №3")+'" style="width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)"></div>'
      +(acKind==='res'?'<div style="margin-top:12px"><label>Тип ресурса</label><select id="ac-rtype" style="width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)"><option>корт</option><option>зал</option><option>площадка</option></select></div>':'')
      +'</div>'
      +'<div class="em-f"><button class="bn bn-pri" data-acadd="1">Добавить столбец</button><button class="bn bn-sec" data-acx="1" style="margin-left:auto">Отмена</button></div></div>';
    acm.classList.add('open');
  }
  function openAddCol(){acKind='staff';acRender();}

  /* ---- модалка создания/редактирования СОБЫТИЯ ---- */
  var em=document.createElement('div');em.className='em';em.id='m-edit';document.body.appendChild(em);
  var editId=null;
  em.addEventListener('click',function(e){
    if(e.target===em||e.target.closest('[data-ex]'))em.classList.remove('open');
    if(e.target.closest('[data-save]'))saveEvent();
    if(e.target.closest('[data-opencard]')){var id=editId;em.classList.remove('open');if(id)openEventCard(id);}
    if(e.target.closest('[data-del]')){if(editId)EVENTS=EVENTS.filter(function(x){return x.id!==editId;});em.classList.remove('open');regrid();}
  });
  // единое окно события = карточка с вкладками (первая вкладка «Событие» = параметры)
  function shortCode(seed){var s=String(seed),h=2166136261;for(var i=0;i<s.length;i++){h^=s.charCodeAt(i);h=Math.imul(h,16777619);}return ('0000000'+(h>>>0).toString(16)).slice(-8);}
  function openEventEdit(id,pre){
    pre=pre||{};
    if(id)evCur=EVENTS.filter(function(x){return x.id===id;})[0];
    if(!id||!evCur){evCur={id:cid(),s:pre.s||STAFF[0].id,date:pre.date||iso(anchor),t:pre.t||ALLTIMES[0],sr:SERVICES[0],title:SERVICES[0],st:'open',cap:8,clients:[],_new:true};}
    if(!evCur.channels)evCur.channels={max:true};
    if(!evCur.link)evCur.link='https://app.daily-grow.com/r/'+shortCode(evCur.id);
    evTab=id?'clients':'event';
    evRender();ev.classList.add('open');
  }
  function saveEvent(){
    var sr=document.getElementById('e-sv').value,s=document.getElementById('e-staff').value,date=document.getElementById('e-date').value,t=document.getElementById('e-time').value,capn=+document.getElementById('e-cap').value||1,st=document.getElementById('e-st').value;
    if(editId){var a=EVENTS.filter(function(x){return x.id===editId;})[0];if(a){a.sr=sr;a.title=sr;a.s=s;a.date=date;a.t=t;a.cap=capn;a.st=st;}}
    else EVENTS.push({id:cid(),s:s,date:date,t:t,title:sr,sr:sr,st:st,cap:capn,clients:[]});
    em.classList.remove('open');regrid();
  }

  /* ---- карточка СОБЫТИЯ с вкладками ---- */
  var ev=document.createElement('div');ev.className='em';ev.id='m-event';document.body.appendChild(ev);
  var evCur=null, evTab='clients';
  ev.addEventListener('click',function(e){
    if(e.target===ev||e.target.closest('[data-evx]'))return ev.classList.remove('open');
    var tb=e.target.closest('[data-et]');if(tb){evTab=tb.getAttribute('data-et');evRender();return;}
    var cm=e.target.closest('[data-came]');if(cm){var i=+cm.getAttribute('data-came');var c=evCur.clients[i];c.came=!c.came;if(c.sub){if(c.came)c.sub.left=Math.max(0,c.sub.left-1);else c.sub.left=c.sub.left+1;}evRender();return;}
    var pb=e.target.closest('[data-pay]');if(pb){evCur.clients[+pb.getAttribute('data-pay')].pay='paid';evRender();return;}
    if(e.target.closest('[data-addcli]')){var nm=document.getElementById('ev-cn').value;if(nm){evCur.clients.push({name:nm,phone:document.getElementById('ev-cp').value||'',pay:'wait',came:false});evRender();}return;}
    if(e.target.closest('[data-notify]')){var b=e.target.closest('[data-notify]');b.textContent='Отправлено ✓';setTimeout(function(){if(b)b.textContent='Отправить сообщение';},1500);return;}
    if(e.target.closest('[data-copylink]')){var cb=e.target.closest('[data-copylink]');try{navigator.clipboard.writeText(evCur.link);}catch(_){}cb.textContent='Скопировано ✓';setTimeout(function(){if(cb)cb.textContent='Копировать';},1500);return;}
    if(e.target.closest('[data-openlink]')){try{window.open(evCur.link,'_blank');}catch(_){}return;}
    if(e.target.closest('[data-genlink]')){evCur.link='https://app.daily-grow.com/r/'+shortCode(evCur.id+'-'+Math.random());evRender();return;}
    if(e.target.closest('[data-evcopy]')){
      var src=evCur;var copy={id:cid(),s:src.s,res:src.res,date:src.date,t:src.t,sr:src.sr,title:src.title,st:src.st,cap:src.cap,durH:src.durH,durM:src.durM,cat:src.cat,color:src.color,comment:src.comment,
        channels:Object.assign({},src.channels||{max:true}),reminders:Object.assign({h24:true,h2:true},src.reminders||{}),sched:JSON.parse(JSON.stringify(src.sched||{})),
        clients:(src.clients||[]).map(function(c){return {name:c.name,phone:c.phone,pay:c.pay,came:false,sub:c.sub?{left:c.sub.left}:null};}),_new:true};
      copy.link='https://app.daily-grow.com/r/'+shortCode(copy.id);
      evCur=copy;evTab='event';evRender();return;
    }
    if(e.target.closest('[data-evdel]')){EVENTS=EVENTS.filter(function(x){return x.id!==evCur.id;});ev.classList.remove('open');regrid();return;}
    if(e.target.closest('[data-evsave]')){if(evCur&&evCur._new){delete evCur._new;EVENTS.push(evCur);}ev.classList.remove('open');regrid();return;}
  });
  function evPersist(t){
    if(!evCur)return;
    var f=t.getAttribute&&t.getAttribute('data-ef');
    if(f){var v=t.value;if(f==='cap')v=+v||1;evCur[f]=v;if(f==='sr'){evCur.title=v;evRender();}return;}
    var stf=t.getAttribute&&t.getAttribute('data-estaff');if(stf!==null&&stf!==undefined&&stf!==''){evCur.sched=evCur.sched||{};(evCur.sched[stf]=evCur.sched[stf]||{}).staff=t.value;return;}
    var ers=t.getAttribute&&t.getAttribute('data-eres');if(ers!==null&&ers!==undefined&&ers!==''){evCur.sched=evCur.sched||{};(evCur.sched[ers]=evCur.sched[ers]||{}).res=t.value;return;}
    if(t.getAttribute&&t.getAttribute('data-ech')!==null&&t.getAttribute('data-ech')){evCur.channels=evCur.channels||{};evCur.channels[t.getAttribute('data-ech')]=t.checked;return;}
    var rm=t.getAttribute&&t.getAttribute('data-erem');if(rm){evCur.reminders=evCur.reminders||{h24:true,h2:true};evCur.reminders[rm]=t.checked;return;}
    var di=t.getAttribute&&t.getAttribute('data-eday');if(di!==null&&di!==undefined&&t.getAttribute('data-eday')){evCur.sched=evCur.sched||{};(evCur.sched[di]=evCur.sched[di]||{}).on=t.checked;return;}
    var ds=t.getAttribute&&t.getAttribute('data-estart');if(ds){evCur.sched=evCur.sched||{};(evCur.sched[ds]=evCur.sched[ds]||{}).start=t.value;return;}
    var de=t.getAttribute&&t.getAttribute('data-eend');if(de){evCur.sched=evCur.sched||{};(evCur.sched[de]=evCur.sched[de]||{}).end=t.value;return;}
  }
  ev.addEventListener('input',function(e){evPersist(e.target);});
  ev.addEventListener('change',function(e){evPersist(e.target);});
  function openEventCard(id){openEventEdit(id);}
  function evTabBody(){
    var e=evCur;
    if(evTab==='event'){
      var fin='width:100%;padding:11px 13px;border:1px solid var(--line);border-radius:11px;font:inherit;font-size:14px;background:var(--card-2)';
      var srvOpts=SERVICES.map(function(x){return '<option'+(e.sr===x?' selected':'')+'>'+x+'</option>';}).join('');
      var staffOnly=STAFF.filter(function(x){return x.k==='staff';});
      var resOnly=STAFF.filter(function(x){return x.k==='res';});
      var staffOpts='<option value=""'+(!e.s?' selected':'')+'>Не выбрано</option>'+staffOnly.map(function(x){return '<option value="'+x.id+'"'+(e.s===x.id?' selected':'')+'>'+x.n+'</option>';}).join('');
      var resOpts='<option value=""'+(!e.res?' selected':'')+'>Не выбрано</option>'+resOnly.map(function(x){return '<option value="'+x.id+'"'+(e.res===x.id?' selected':'')+'>'+x.n+'</option>';}).join('');
      var DAYTIMES=[];for(var H=0;H<24;H++){var hh=(H<10?'0'+H:''+H);DAYTIMES.push(hh+':00');DAYTIMES.push(hh+':30');}
      var timeOpts=DAYTIMES.map(function(x){return '<option'+(e.t===x?' selected':'')+'>'+x+'</option>';}).join('');
      var dh=(e.durH==null?1:e.durH), dm=(e.durM==null?0:e.durM);
      var durHOpts=[0,1,2,3,4,5,6,7,8].map(function(h){return '<option value="'+h+'"'+(dh==h?' selected':'')+'>'+h+' ч</option>';}).join('');
      var durMOpts=[0,5,10,15,20,25,30,40,45,50,55].map(function(m){return '<option value="'+m+'"'+(dm==m?' selected':'')+'>'+m+' мин</option>';}).join('');
      var stOpts=[['open','Открытая'],['link','Закрытая'],['cancel','Отмена']].map(function(s){return '<option value="'+s[0]+'"'+(e.st===s[0]?' selected':'')+'>'+s[1]+'</option>';}).join('');
      return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Параметры события</div>'
        +'<label class="fl2">Услуга</label><select data-ef="sr" style="'+fin+'">'+srvOpts+'</select>'
        +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Сотрудник</label><select data-ef="s" style="'+fin+'">'+staffOpts+'</select></div><div><label class="fl2">Площадка</label><select data-ef="res" style="'+fin+'">'+resOpts+'</select></div></div>'
        +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Дата</label><input type="date" data-ef="date" value="'+e.date+'" style="'+fin+'"></div><div><label class="fl2">Время</label><select data-ef="t" style="'+fin+'">'+timeOpts+'</select></div></div>'
        +'<div class="row2b" style="margin-top:12px"><div><label class="fl2">Длительность</label><div style="display:flex;gap:8px"><select data-ef="durH" style="'+fin+'">'+durHOpts+'</select><select data-ef="durM" style="'+fin+'">'+durMOpts+'</select></div></div><div><label class="fl2">Количество мест</label><input type="number" data-ef="cap" value="'+e.cap+'" style="'+fin+'"></div></div>'
        +'<div style="margin-top:12px"><label class="fl2">Статус</label><select data-ef="st" style="'+fin+'">'+stOpts+'</select>'
        +'<div style="font-size:11.5px;color:var(--ink-3);line-height:1.5;margin-top:7px"><b style="color:#16a34a">Открытая</b> — видна на сайте, доступна для записи · <b style="color:#1d5bd4">Закрытая</b> — только по прямой ссылке · <b style="color:#c23b36">Отмена</b> — игра не набралась, скрыта с сайта</div></div>'
        +(e.sr==='Кэмп'?('<div class="row2b" style="margin-top:12px"><div><label class="fl2">Дата окончания</label><input type="date" data-ef="dateEnd" value="'+(e.dateEnd||'')+'" style="'+fin+'"></div><div><label class="fl2">Локация / база</label><input data-ef="place" value="'+(e.place||'')+'" style="'+fin+'"></div></div>'):'');
    }
    if(evTab==='clients'){
      var price=priceOf(e.sr), total=price*e.clients.length;
      var head='<div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;padding-right:34px"><div style="font-weight:700;font-size:16px">Клиенты '+e.clients.length+'/'+e.cap+'</div>'
        +'<div style="margin-left:auto;font-size:13px;color:var(--ink-3)">Сумма: <b style="color:var(--ink);font-size:15px">'+total.toLocaleString('ru-RU')+' ₽</b> <span style="font-weight:400">('+e.clients.length+' × '+price.toLocaleString('ru-RU')+' ₽)</span></div></div>';
      var rows=e.clients.map(function(c,i){
        var badge = (c.sub&&c.sub.left<=0) ? '<span class="dg-st st-err">Абонемент закончился</span>'
                  : c.sub ? '<span class="dg-st st-new">Абонемент: '+c.sub.left+' ост.</span>'
                  : c.pay==='paid' ? '<span class="dg-st st-ok">Оплачено</span>'
                  : '<span class="dg-st st-wait">Не оплачено</span>';
        var extra='';
        if(c.sub&&c.came&&c.sub.left>=0)extra='<span style="font-size:11px;color:#16a34a;white-space:nowrap">−1 занятие</span>';
        else if(!c.sub&&c.pay!=='paid')extra='<button class="bn bn-gh" data-pay="'+i+'" style="padding:6px 10px;white-space:nowrap">Оплатить</button>';
        var act='<button class="bn '+(c.came?'bn-pri':'bn-sec')+'" data-came="'+i+'" style="padding:6px 12px;white-space:nowrap">'+(c.came?'✓ Пришёл':'+ Пришёл')+'</button>';
        return '<div class="cli-row"><div style="min-width:0"><div style="font-weight:600">'+c.name+'</div><div style="font-size:12px;color:var(--ink-3)">'+c.phone+'</div></div>'
          +'<span style="margin-left:auto">'+badge+'</span>'+(extra?'<span>'+extra+'</span>':'')+act+'</div>';
      }).join('');
      return head+rows+'<div class="cli-add"><input id="ev-cn" placeholder="Имя клиента"><input id="ev-cp" placeholder="Телефон"><button class="bn bn-pri" data-addcli="1">Записать</button></div>';
    }
    if(evTab==='sched'){
      var days=['Понедельник','Вторник','Среда','Четверг','Пятница','Суббота','Воскресенье'];
      var sc=e.sched||{};
      var trainers=STAFF.filter(function(x){return x.k==='staff';});
      var ress=STAFF.filter(function(x){return x.k==='res';});
      var dd=new Date(e.date+'T00:00:00');
      var curStaff=(STAFF.filter(function(x){return x.id===e.s;})[0]||{}).n||'—';
      var selCss='padding:6px 8px;border:1px solid var(--line);border-radius:7px;font:inherit;font-size:12px;background:var(--card-2)';
      return '<div style="font-weight:700;font-size:16px;margin-bottom:8px">Расписание</div>'
        +'<div style="font-size:12px;color:var(--ink-3);margin-bottom:8px">Повторять еженедельно — отметьте дни, укажите время, сотрудника и ресурс:</div>'
        +'<table class="dgtable"><thead><tr><th>День</th><th>Начало</th><th>Конец</th><th>Сотрудник</th><th>Ресурс</th></tr></thead><tbody>'
        +days.map(function(d,i){var r=sc[i]||{};
          var selS='<select data-estaff="'+i+'" style="'+selCss+'"><option value=""'+(!r.staff?' selected':'')+'>Не выбрано</option>'+trainers.map(function(x){return '<option value="'+x.id+'"'+(r.staff===x.id?' selected':'')+'>'+x.n+'</option>';}).join('')+'</select>';
          var selR='<select data-eres="'+i+'" style="'+selCss+'"><option value=""'+(!r.res?' selected':'')+'>Не выбран</option>'+ress.map(function(x){return '<option value="'+x.id+'"'+(r.res===x.id?' selected':'')+'>'+x.n+'</option>';}).join('')+'</select>';
          return '<tr><td><label style="display:flex;gap:8px;align-items:center"><input type="checkbox" data-eday="'+i+'"'+(r.on?' checked':'')+'> '+d+'</label></td><td><input value="'+(r.start||e.t)+'" data-estart="'+i+'" style="width:72px;padding:6px 8px;border:1px solid var(--line);border-radius:7px"></td><td><input value="'+(r.end||'')+'" data-eend="'+i+'" placeholder="--:--" style="width:72px;padding:6px 8px;border:1px solid var(--line);border-radius:7px"></td><td>'+selS+'</td><td>'+selR+'</td></tr>';}).join('')
        +'</tbody></table>';
    }
    if(evTab==='details'){
      var fin2='width:100%;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)';
      return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Детали события</div>'
        +'<div class="row2b"><div><label class="fl2">Категория</label><select data-ef="cat" style="'+fin2+'">'+['Не выбрано','VIP','Групповое','Детское'].map(function(o){return '<option'+(e.cat===o?' selected':'')+'>'+o+'</option>';}).join('')+'</select></div><div><label class="fl2">Цвет события</label><select data-ef="color" style="'+fin2+'">'+['По умолчанию','Зелёный','Оранжевый','Синий'].map(function(o){return '<option'+(e.color===o?' selected':'')+'>'+o+'</option>';}).join('')+'</select></div></div>'
        +(e.sr==='Кэмп'?('<div style="margin-top:12px"><label class="fl2">Предоплата / бронь</label><input data-ef="prepay" value="'+(e.prepay||'')+'" placeholder="напр. 30% или 5 000 ₽" style="'+fin2+'"></div>'
          +'<div style="margin-top:12px"><label class="fl2">Входит в стоимость</label><div style="display:flex;flex-wrap:wrap;gap:14px;margin-top:4px">'+['Проживание','Питание','Трансфер'].map(function(x){return '<label class="ckl" style="margin:0"><input type="checkbox"> '+x+'</label>';}).join('')+'</div></div>'):'')
        +'<div style="margin-top:12px"><label class="fl2">'+(e.sr==='Кэмп'?'Описание':'Комментарий')+'</label><textarea data-ef="comment" placeholder="'+(e.sr==='Кэмп'?'Подробности: программа, проживание, что взять с собой':'Комментарий к событию')+'" style="width:100%;min-height:90px;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)">'+(e.comment||'')+'</textarea></div>';
    }
    if(evTab==='notif'){
      var ch=e.channels||{};
      var rem=e.reminders||(e.reminders={h24:true,h2:true});
      return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Уведомления</div>'
        +'<label class="fl2">Автонапоминания клиентам</label>'
        +'<label class="ckl" style="display:flex"><input type="checkbox" data-erem="h24"'+(rem.h24?' checked':'')+'> За 24 часа до события</label>'
        +'<label class="ckl" style="display:flex"><input type="checkbox" data-erem="h2"'+(rem.h2?' checked':'')+'> За 2 часа до события</label>'
        +'<div class="note2" style="background:var(--card-2);color:var(--ink-3);margin-top:8px">Уйдут автоматически по выбранным каналам ниже. Текст формируется персонально под событие, напр.: «Напоминаем о вашем событии «'+e.title+'» '+(new Date(e.date+"T00:00:00")).getDate()+' '+MON[(new Date(e.date+"T00:00:00")).getMonth()]+' в '+e.t+'».</div>'
        +'<label class="fl2" style="margin-top:12px">Каналы отправки</label>'
        +'<label class="ckl"><input type="checkbox" data-ech="max"'+(ch.max?' checked':'')+'> Макс</label><label class="ckl"><input type="checkbox" data-ech="tg"'+(ch.tg?' checked':'')+'> Telegram</label><label class="ckl"><input type="checkbox" data-ech="push"'+(ch.push?' checked':'')+'> Пуш</label><label class="ckl"><input type="checkbox" data-ech="mail"'+(ch.mail?' checked':'')+'> Почта</label>';
    }
    var dl=new Date(e.date+'T00:00:00');
    var invite=e.instr||('Приглашаем на «'+e.title+'» '+dl.getDate()+' '+MON[dl.getMonth()]+' в '+e.t+'. Запись и оплата по ссылке:');
    return '<div style="font-weight:700;font-size:16px;margin-bottom:14px">Ссылка на событие</div>'
      +'<label class="fl2">Ссылка на событие</label>'
      +'<div style="display:flex;gap:8px;align-items:center"><input data-ef="link" value="'+(e.link||'')+'" readonly style="flex:1;min-width:0;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px;background:var(--card-2)"><button class="bn bn-sec" data-copylink="1" style="white-space:nowrap">Копировать</button><button class="bn bn-gh" data-openlink="1" style="white-space:nowrap">Открыть</button></div>'
      +'<div style="margin-top:8px"><button class="bn bn-gh" data-genlink="1" style="font-size:12px">Сформировать заново</button></div>'
      +'<label class="fl2" style="margin-top:14px">Текст приглашения</label><textarea data-ef="instr" style="width:100%;min-height:90px;padding:10px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">'+invite+'</textarea>';
  }
  function evRender(){
    var e=evCur, st=STAFF.filter(function(x){return x.id===e.s;})[0], rs=STAFF.filter(function(x){return x.id===e.res;})[0];
    var sub1=[(st?st.n:'Сотрудник не выбран'),(rs?rs.n:null)].filter(Boolean).join(' · ');
    var dd=new Date(e.date+'T00:00:00');
    var tabs=[['event','Событие'],['clients','Клиенты'],['sched','Расписание'],['details','Детали'],['notif','Уведомления'],['link','Ссылка']];
    ev.innerHTML='<div class="ev-card"><div class="ev-top">'
      +'<div class="ev-side">'
        +'<div class="ev-sum"><div style="font-weight:700">'+e.title+'</div><div style="font-size:12px;color:var(--ink-3);margin:4px 0">'+sub1+'</div>'
          +'<div style="font-size:12px;color:var(--ink-2)">'+dd.getDate()+' '+MON[dd.getMonth()]+' · '+e.t+'</div>'
          +'<div style="font-size:12px;color:var(--ink-3);margin-top:4px">'+e.cap+' мест · записано '+e.clients.length+'</div></div>'
        +tabs.map(function(t){return '<button class="ev-tabbtn '+(evTab===t[0]?'on':'')+'" data-et="'+t[0]+'">'+t[1]+'</button>';}).join('')
      +'</div>'
      +'<div class="ev-main">'+evTabBody()+'</div>'
      +'<button class="dw-x" data-evx="1" style="position:absolute;top:18px;right:22px;z-index:2">×</button>'
      +'</div>'
      +'<div class="ev-foot"><button class="bn bn-gh" data-evdel="1">Удалить событие</button><button class="bn bn-gh" data-evcopy="1">Копировать</button><button class="bn bn-sec" data-evx="1" style="margin-left:auto">Закрыть</button><button class="bn bn-pri" data-evsave="1">Сохранить изменения</button></div></div>';
  }
  document.addEventListener('click',function(e){if(!e.target.closest('.rc-sel'))document.querySelectorAll('.rc-pop').forEach(function(x){x.classList.remove('open');});});

  /* lightweight view drawer (просмотр записи) */
  var vw=document.createElement('div');vw.className='dw';vw.id='dw-view';
  vw.innerHTML='<div class="dw-panel"></div>';document.body.appendChild(vw);
  vw.addEventListener('click',function(e){if(e.target===vw||e.target.closest('[data-vx]'))vw.classList.remove('open');});
  function openView(name,st,el){
    var sv=(el&&el.querySelector('.aps'))?el.querySelector('.aps').textContent:'';
    var stt=STX[st]||'Открытая', cls=st==='open'?'st-ok':st==='cancel'?'st-err':'st-new';
    vw.querySelector('.dw-panel').innerHTML='<div class="dw-h"><span class="av">'+(name[0]||'З')+'</span><div><div style="font-weight:700">'+name+'</div><div style="font-size:12px;color:var(--ink-3)">+7 999 ···-45-67 · <span class="dg-chip cc-max">Макс</span></div></div><button class="dw-x" data-vx="1">×</button></div>'
      +'<div class="dw-b"><div style="margin-bottom:14px"><span class="dg-st '+cls+'">'+stt+'</span></div>'
      +'<div class="kv"><span>Услуга</span><b>'+(sv||'Тренировка')+'</b></div>'
      +'<div class="kv"><span>Сотрудник / ресурс</span><b>—</b></div>'
      +'<div class="kv"><span>Дата и время</span><b>Сегодня</b></div>'
      +'<div class="kv"><span>Стоимость</span><b>1 200 ₽</b></div>'
      +'<div class="kv"><span>Источник</span><b>Онлайн-запись</b></div></div>'
      +'<div class="dw-f">'+(st!=='paid'?'<button class="bn bn-pri">Оплатить</button>':'')+'<button class="bn bn-sec">Перенести</button><button class="bn bn-gh" style="margin-left:auto">Отменить</button></div>';
    vw.classList.add('open');
  }

  /* ---------- Клиенты ---------- */
  var side=document.querySelector('.side'), sp=document.querySelector('.side-sp'), main=document.querySelector('.main');
  function nav(p,label,svg){var b=document.createElement('button');b.className='snav';b.setAttribute('data-p',p);b.onclick=function(){go(p,b);};b.innerHTML=svg+label;side.insertBefore(b,sp);}
  function pane(id,html){var s=document.createElement('section');s.className='pane';s.id='p-'+id;s.innerHTML=html;main.appendChild(s);return s;}
  nav('cli','Клиенты','<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.5 3-5 6-5s6 1.5 6 5"/><circle cx="17" cy="9" r="2"/></svg>');
  nav('emp','Сотрудники','<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6 16c0-1.5 1.3-2.5 3-2.5s3 1 3 2.5"/><path d="M15 9h4M15 13h4"/></svg>');

  /* колонки: имя, телефон, цвет-канал, канал, продано ₽, (старая)категория, абонемент, segKey,
     далее СОБЫТИЯ для автосегментации: тренировки, игры/турниры, аренды корта, дней с последнего визита */
  var CLIENTS=[
    ['Анна Петрова','+7 926 551-68-59','cc-max','Макс',48600,'VIP','Абонемент · 12 из 24','vip',26,6,3,2],
    ['Ольга Наталия','+7 791 753-69-65','cc-tg','Telegram',24450,'VIP','Абонемент · 3 из 8','vip',14,4,1,5],
    ['Игорь Соколов','+7 925 059-20-09','cc-tg','Telegram',12800,'Постоянный','—','repeat',11,2,4,7],
    ['Марина Пухова','+7 925 715-20-25','cc-wa','WhatsApp',9500,'Постоянный','Карта лояльности','repeat',9,1,0,12],
    ['Сергей Крылов','+7 903 112-44-21','cc-max','Макс',15300,'Постоянный','Абонемент · 9 из 12','repeat',13,3,2,4],
    ['Денис Лаптев','+7 985 911-97-59','cc-max','Макс',900,'Новый','Первая тренировка','new',1,0,0,3],
    ['Юлия Орехова','+7 916 240-18-02','cc-tg','Telegram',1200,'Новый','—','new',2,0,0,9],
    ['Павел Минин','+7 999 301-77-10','cc-wa','WhatsApp',0,'Новый','—','new',1,0,0,1],
    ['Ксения Блинова','+7 962 500-33-14','cc-max','Макс',21800,'Постоянный','Абонемент · 1 из 8','subend',17,5,1,6],
    ['Роман Фомин','+7 927 818-05-66','cc-tg','Telegram',17600,'Постоянный','Абонемент · 2 из 10','subend',12,4,2,8],
    ['Алла Жданова','+7 904 655-29-80','cc-wa','WhatsApp',6400,'Лояльный','Не был(а) 68 дней','lost',7,1,1,68],
    ['Виктор Седов','+7 983 447-12-39','cc-max','Макс',3200,'Лояльный','Не был 92 дня','lost',4,0,2,92],
    ['Гость · чат Макс','+7 905 700-91-22','cc-max','Макс',0,'Лид','Диалог в Макс','lead',0,0,0,0],
    ['Гость · Telegram','+7 931 204-55-63','cc-tg','Telegram',0,'Лид','Заявка из чата','lead',0,0,0,0]
  ];
  var CTAGC={'VIP':'#fbbf24;color:#92400e','Постоянный':'#86efac;color:#166534','Лояльный':'#c7d2fe;color:#1a52be','Новый':'#e5e7eb;color:#374151','Лид':'#fde68a;color:#92400e'};
  /* ===== Универсальная автосегментация (подходит любому бизнесу) =====
     Клиент описывается универсальными метриками, а не нишевыми событиями.
     Метрики считаются из событий модуля «Записи»; сегменты — редактируемый список правил. */
  function remain(c){var m=/(\d+)\s*из\s*(\d+)/.exec(c[6]||'');return m?+m[1]:null;}
  var CMETRICS=[['sold','Сумма покупок','₽'],['visits','Визитов','визитов'],['recency','Дней без визита','дн.'],['subleft','Осталось по абонементу','визитов']];
  function metricVal(c,m){return m==='sold'?c[4]:m==='visits'?(c[8]+c[9]+c[10]):m==='recency'?c[11]:m==='subleft'?(remain(c)==null?9999:remain(c)):0;}
  function metricName(m){for(var i=0;i<CMETRICS.length;i++)if(CMETRICS[i][0]===m)return CMETRICS[i][1];return m;}
  function metricUnit(m){for(var i=0;i<CMETRICS.length;i++)if(CMETRICS[i][0]===m)return CMETRICS[i][2];return '';}
  /* сегмент = {имя, метрика, оператор, порог}. Порядок задаёт приоритет. Правятся в «⚙ Автосегменты». */
  var SEGMENTS=[
    {key:'vip',name:'VIP',metric:'sold',op:'>=',val:20000,color:'#fbbf24;color:#92400e'},
    {key:'frequent',name:'Частые',metric:'visits',op:'>=',val:12,color:'#f5d0fe;color:#86198f'},
    {key:'active',name:'Активные',metric:'visits',op:'>=',val:8,color:'#bbf7d0;color:#166534'},
    {key:'subend',name:'Абонемент заканчивается',metric:'subleft',op:'<=',val:2,color:'#fde68a;color:#92400e'},
    {key:'lost',name:'Спящие',metric:'recency',op:'>',val:60,color:'#fecaca;color:#991b1b'},
    {key:'new',name:'Новички',metric:'visits',op:'<=',val:2,color:'#e5e7eb;color:#374151'}
  ];
  var SEG_BASE={key:'repeat',name:'Постоянные',color:'#c7d2fe;color:#1a52be'};  /* fallback */
  var SEG_LEAD={key:'lead',name:'Лиды из чата',color:'#fde68a;color:#92400e'};
  var OPLAB={'>=':'больше или равно','>':'больше','<=':'меньше или равно','<':'меньше','==':'равно'};
  function opTest(v,op,val){return op==='>='?v>=val:op==='<='?v<=val:op==='>'?v>val:op==='=='?v===val:v<val;}
  function segOf(c){if(c[4]===0&&(c[8]+c[9]+c[10])===0)return SEG_LEAD;
    for(var i=0;i<SEGMENTS.length;i++){if(opTest(metricVal(c,SEGMENTS[i].metric),SEGMENTS[i].op,SEGMENTS[i].val))return SEGMENTS[i];}
    return SEG_BASE;}
  function segColor(key){if(key===SEG_BASE.key)return SEG_BASE.color;if(key===SEG_LEAD.key)return SEG_LEAD.color;for(var i=0;i<SEGMENTS.length;i++)if(SEGMENTS[i].key===key)return SEGMENTS[i].color;return '#e5e7eb;color:#374151';}
  function segList(){return [{key:'all',name:'Все'}].concat(SEGMENTS,[SEG_BASE,SEG_LEAD]);}
  var cliSeg='all', cliDate=0;  /* cliDate: 0=любой, иначе макс. дней без визита */
  var SORTS=[['visits','Визиты'],['sold','Продано'],['recency','Последний визит']];
  var cliSortKey='sold', cliSortDir=-1;
  function segCount(k){return CLIENTS.filter(function(c){return k==='all'?true:segOf(c).key===k;}).length;}
  function segSelHTML(){return '<select id="cli-seg" class="inp" style="padding:7px 10px;font-size:13px;max-width:240px">'+segList().map(function(s){return '<option value="'+s.key+'"'+(cliSeg===s.key?' selected':'')+'>'+s.name+' ('+segCount(s.key)+')</option>';}).join('')+'</select>';}
  function sortArrow(k){return cliSortKey===k?(cliSortDir<0?' ↓':' ↑'):'';}
  function cliFilter(c){if(cliSeg!=='all'&&segOf(c).key!==cliSeg)return false;if(cliDate&&c[11]>cliDate)return false;return true;}
  function lastVisit(c){return c[11]===0?'сегодня':c[11]===1?'вчера':c[11]+' дн. назад';}
  function cliTableHTML(){
    var rows=CLIENTS.map(function(c,i){return {c:c,i:i};}).filter(function(o){return cliFilter(o.c);});
    rows.sort(function(a,b){return (metricVal(a.c,cliSortKey)-metricVal(b.c,cliSortKey))*cliSortDir;});
    var th='<th>Клиент</th><th>Канал</th>'+SORTS.map(function(s){return '<th class="csort" data-sort="'+s[0]+'" style="cursor:pointer;user-select:none;white-space:nowrap">'+s[1]+sortArrow(s[0])+'</th>';}).join('')+'<th>Сегмент</th><th>Статус / лояльность</th>';
    return '<table class="dgtable"><thead><tr>'+th+'</tr></thead><tbody>'
      +rows.map(function(o){var c=o.c,seg=segOf(c);return '<tr data-ci="'+o.i+'" style="cursor:pointer"><td><span class="miniav" style="background:#1d5bd4">'+c[0][0]+'</span><b>'+c[0]+'</b><div style="font-size:12px;color:var(--ink-3);margin-left:36px">'+c[1]+'</div></td><td><span class="dg-chip '+c[2]+'">'+c[3]+'</span></td><td style="font-variant-numeric:tabular-nums">'+(c[8]+c[9]+c[10])+'</td><td style="font-variant-numeric:tabular-nums;font-weight:600">'+c[4].toLocaleString('ru-RU')+' ₽</td><td style="color:var(--ink-3);white-space:nowrap">'+lastVisit(c)+'</td><td><span class="tag" style="background:'+seg.color+'">'+seg.name+'</span></td><td style="color:var(--ink-2)">'+c[6]+'</td></tr>';}).join('')
      +'</tbody></table>';
  }
  function dateSelHTML(){var O=[[0,'Любой'],[7,'7 дней'],[30,'30 дней'],[90,'90 дней']];return '<select id="cli-date" class="inp" style="padding:7px 10px;font-size:13px;max-width:150px">'+O.map(function(o){return '<option value="'+o[0]+'"'+(cliDate===o[0]?' selected':'')+'>'+o[1]+'</option>';}).join('')+'</select>';}
  pane('cli',
    '<div class="page-head"><div><div class="h1">Клиенты</div></div><div style="display:flex;gap:8px"><button class="bn bn-sec" data-cli-settings="1">⚙ Автосегменты</button><button class="bn bn-pri" data-newcli="1">＋ Добавить клиента</button></div></div>'
    +'<div class="card" style="margin-bottom:16px"><input type="text" placeholder="Поиск по имени, телефону, email…" style="width:100%;padding:10px 12px;border:1px solid var(--line);border-radius:9px;font:inherit;font-size:13px">'
    +'<div style="margin-top:12px;display:flex;align-items:center;gap:14px;flex-wrap:wrap"><span style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)">Последний визит:'+dateSelHTML()+'</span><span style="display:flex;align-items:center;gap:6px;font-size:12px;color:var(--ink-3)">Сегмент:'+segSelHTML()+'</span></div></div>'
    +'<div class="card"><div id="cli-tbl">'+cliTableHTML()+'</div></div>');

  var EMP=[
    ['Мартынов Илья','Тренер','Классический, Пляжка',32,'от 1 000 ₽/чел','cc-max','st-ok'],
    ['Орлова Мария','Тренер','Детские группы',28,'оклад + %','cc-tg','st-ok'],
    ['Петров Сергей','Тренер','Группы, набор',21,'% с тренировки','cc-max','st-ok'],
    ['Ольга Ресепшн','Администратор','—',40,'оклад','','st-wait']
  ];
  pane('emp',
    '<div class="page-head"><div><div class="h1">Сотрудники</div><div class="sub">Тренеры, администраторы и ресурсы. Услуги, загрузка, расчёт зарплаты, доступ в кабинет.</div></div><button class="bn bn-pri">＋ Добавить</button></div>'
    +'<div class="card"><table class="dgtable"><thead><tr><th>Сотрудник</th><th>Роль</th><th>Услуги</th><th>Загрузка / нед.</th><th>Вход</th><th>Статус</th></tr></thead><tbody>'
    +EMP.map(function(x){return '<tr><td><span class="miniav" style="background:#7c3aed">'+x[0][0]+'</span><b>'+x[0]+'</b></td><td>'+x[1]+'</td><td style="color:var(--ink-2)">'+x[2]+'</td><td style="font-weight:600">'+x[3]+' ч</td><td>'+(x[5]?'<span class="dg-chip '+x[5]+'">'+(x[5]==='cc-max'?'Макс':'Telegram')+'</span>':'—')+'</td><td><span class="dg-st '+x[6]+'">'+(x[6]==='st-ok'?'Активен':'Приглашён')+'</span></td></tr>';}).join('')
    +'</tbody></table></div>');

  /* ---- модалка «Добавить клиента» ---- */
  var ncm=document.createElement('div');ncm.className='em';ncm.id='m-newcli';document.body.appendChild(ncm);
  ncm.innerHTML='<div class="em-card"><div class="em-h">Добавить клиента<button data-ncx="1" style="margin-left:auto;border:0;background:none;font-size:20px;cursor:pointer;color:var(--ink-3)">×</button></div>'
    +'<div class="em-b">'
    +'<div><label>Имя</label><input id="nc-name" placeholder="Иван Иванов"></div>'
    +'<div class="row2"><div><label>Телефон</label><input id="nc-phone" placeholder="+7 ..."></div><div><label>Канал</label><select id="nc-chan"><option>Макс</option><option>Telegram</option><option>WhatsApp</option></select></div></div>'
    +'<div><label>Комментарий</label><input id="nc-note" placeholder="необязательно"></div>'
    +'</div>'
    +'<div class="em-f"><button class="bn bn-pri" data-ncadd="1">Добавить</button><button class="bn bn-sec" data-ncx="1" style="margin-left:auto">Отмена</button></div></div>';
  function openNewClient(){ncm.classList.add('open');var f=document.getElementById('nc-name');if(f){f.value='';f.focus();}}
  ncm.addEventListener('click',function(e){
    if(e.target===ncm||e.target.closest('[data-ncx]')){ncm.classList.remove('open');return;}
    if(e.target.closest('[data-ncadd]')){
      var nm=(document.getElementById('nc-name').value||'').trim();if(!nm){document.getElementById('nc-name').focus();return;}
      var ph=(document.getElementById('nc-phone').value||'').trim()||'—';
      var chan=document.getElementById('nc-chan').value;
      var cc=({'Макс':'cc-max','Telegram':'cc-tg','WhatsApp':'cc-wa'})[chan]||'cc-max';
      CLIENTS.unshift([nm,ph,cc,chan,0,'Новый','—','new',0,0,0,0]);
      ncm.classList.remove('open');
      var tb=document.getElementById('cli-tbl');if(tb)tb.innerHTML=cliTableHTML();
      var ch=document.getElementById('cli-seg');if(ch)ch.outerHTML=segSelHTML();
    }
  });
  document.addEventListener('click',function(e){if(e.target.closest('[data-newcli]'))openNewClient();});

  /* ---- модалка «Автосегменты» — редактор сегментов (добавить / изменить / удалить) ---- */
  var SEG_PALETTE=['#fbbf24;color:#92400e','#f5d0fe;color:#86198f','#bbf7d0;color:#166534','#fde68a;color:#92400e','#fecaca;color:#991b1b','#c7d2fe;color:#1a52be','#bae6fd;color:#075985','#ddd6fe;color:#5b21b6'];
  var ssm=document.createElement('div');ssm.className='em';ssm.id='m-segset-rec';document.body.appendChild(ssm);
  var OPS=['>=','>','<=','<','=='];
  function segRowHTML(s){s=s||{name:'',metric:'visits',op:'>=',val:0};
    var mo=CMETRICS.map(function(m){return '<option value="'+m[0]+'"'+(s.metric===m[0]?' selected':'')+'>'+m[1]+'</option>';}).join('');
    var oo=OPS.map(function(o){return '<option value="'+o+'"'+(s.op===o?' selected':'')+'>'+OPLAB[o]+'</option>';}).join('');
    return '<div class="seg-row" style="display:flex;align-items:center;gap:8px;margin:7px 0">'
      +'<input class="inp sg-name" value="'+s.name+'" placeholder="Название" style="flex:1;min-width:100px;padding:7px 10px;font-size:13px">'
      +'<select class="inp sg-metric" style="width:160px;padding:7px 8px;font-size:13px">'+mo+'</select>'
      +'<select class="inp sg-op" style="width:164px;padding:7px 8px;font-size:13px">'+oo+'</select>'
      +'<input class="inp sg-val" type="number" value="'+s.val+'" style="width:92px;padding:7px 10px;font-size:13px;text-align:right">'
      +'<button class="sg-del" title="Удалить" style="border:0;background:none;color:var(--ink-3);font-size:18px;cursor:pointer;width:22px;flex:0 0 22px">×</button></div>';}
  function segSetHTML(){return '<div class="em-card" style="width:720px;max-width:94vw"><div class="em-h">Автосегменты · Записи<button data-ssx="1" style="margin-left:auto;border:0;background:none;font-size:20px;cursor:pointer;color:var(--ink-3)">×</button></div>'
    +'<div class="em-b">'
    +'<div style="font-size:12px;color:var(--ink-3);margin-bottom:8px">Сегмент вычисляется из метрик модуля «Записи» (визиты, продажи, давность). Порядок строк = приоритет (первое подходящее правило). У раздела «Рассылки» свои сегменты (данные CRM).</div>'
    +'<div style="display:flex;gap:8px;font-size:11px;color:var(--ink-3);margin-bottom:2px"><span style="flex:1;min-width:100px">Сегмент</span><span style="width:160px">Метрика</span><span style="width:164px">Условие</span><span style="width:92px;text-align:right">Порог</span><span style="width:22px"></span></div>'
    +'<div id="seg-rows">'+SEGMENTS.map(segRowHTML).join('')+'</div>'
    +'<button class="bn bn-gh" data-segadd="1" style="margin-top:6px">＋ Добавить сегмент</button>'
    +'<div style="font-size:11px;color:var(--ink-3);margin-top:8px">Не подошедшие под правила попадают в «Постоянные»; без продаж и визитов — «Лиды из чата».</div>'
    +'</div>'
    +'<div class="em-f"><button class="bn bn-pri" data-sssave="1">Сохранить</button><button class="bn bn-sec" data-ssx="1" style="margin-left:auto">Отмена</button></div></div>';}
  ssm.innerHTML=segSetHTML();
  function openSegSet(){ssm.innerHTML=segSetHTML();ssm.classList.add('open');}
  ssm.addEventListener('click',function(e){
    if(e.target===ssm||e.target.closest('[data-ssx]')){ssm.classList.remove('open');return;}
    if(e.target.closest('[data-segadd]')){var box=document.getElementById('seg-rows');if(box)box.insertAdjacentHTML('beforeend',segRowHTML());return;}
    var del=e.target.closest('.sg-del');if(del){var row=del.closest('.seg-row');if(row)row.remove();return;}
    if(e.target.closest('[data-sssave]')){
      var list=[];
      [].forEach.call(document.querySelectorAll('#seg-rows .seg-row'),function(row,i){
        var nm=(row.querySelector('.sg-name').value||'').trim();if(!nm)return;
        list.push({key:'seg'+i,name:nm,metric:row.querySelector('.sg-metric').value,op:row.querySelector('.sg-op').value,val:+row.querySelector('.sg-val').value||0,color:SEG_PALETTE[i%SEG_PALETTE.length]});
      });
      SEGMENTS=list; cliSeg='all';
      ssm.classList.remove('open');
      var tb=document.getElementById('cli-tbl');if(tb)tb.innerHTML=cliTableHTML();
      var cc=document.getElementById('cli-seg');if(cc)cc.outerHTML=segSelHTML();
    }
  });
  document.addEventListener('click',function(e){if(e.target.closest('[data-cli-settings]'))openSegSet();});
  document.addEventListener('change',function(e){if(e.target.id==='cli-date'||e.target.id==='cli-seg'){if(e.target.id==='cli-date')cliDate=+e.target.value;if(e.target.id==='cli-seg')cliSeg=e.target.value;var tb=document.getElementById('cli-tbl');if(tb)tb.innerHTML=cliTableHTML();}});

  /* общие базы платформы — ОДИН источник правды; линзы в модулях читают эти же массивы по ссылке */
  window.__DG_CLIENTS=CLIENTS; window.__DG_EMP=EMP; window.__DG_CTAGC=CTAGC;
