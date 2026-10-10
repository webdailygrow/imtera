<script>
/* ===== v25: Диалоги — лента чатов + панель ИИ-анализа (под промт отчёта), тема DailyGrow ===== */
(function(){
  var css='#p-dlgs{'
   +'--b:#2f80ed;--b2:#1f6fe0;--bsoft:#eaf2fe;--ink:#141b2e;--mut:#48546b;--faint:#8390a4;--line:#e4e8ef;--line2:#d6dbe4;--card:#fff;--soft:#f6f8fb;--soft2:#eef1f6;'
   +'--good:#1f9d63;--goodS:#e7f6ee;--warn:#c47d12;--warnS:#fdf3e2;--crit:#e0524c;--critS:#fdecec;'
   +'color:var(--ink);font-size:14px;'
   +'.dl2-wrap{display:grid;grid-template-columns:300px 1fr 310px;gap:14px;align-items:start;height:calc(100vh - 190px);min-height:520px}'
   +'.dl2-col{background:var(--card);border:1px solid var(--line);border-radius:14px;box-shadow:0 1px 2px rgba(20,27,46,.05);display:flex;flex-direction:column;overflow:hidden;height:100%}'
   +'.dl2-fh{padding:12px;border-bottom:1px solid var(--line);display:flex;flex-direction:column;gap:9px}'
   +'.dl2-fh .ttl{font-weight:700;font-size:14px;display:flex;justify-content:space-between;align-items:center}'
   +'.dl2-fh .ttl .cnt{font-size:11px;color:var(--faint);font-weight:600}'
   +'.dl2-seg{display:inline-flex;background:var(--soft);border:1px solid var(--line);border-radius:8px;padding:2px;gap:2px;flex-wrap:wrap}'
   +'.dl2-seg button{font-size:11.5px;font-weight:600;border:0;background:transparent;color:var(--mut);padding:5px 9px;border-radius:6px;cursor:pointer;font-family:inherit}'
   +'.dl2-seg button[aria-pressed="true"]{background:var(--card);color:var(--b);box-shadow:0 1px 2px rgba(20,27,46,.08)}'
   +'.dl2-chk{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--mut);cursor:pointer}'
   +'.dl2-chk input{accent-color:var(--b)}'
   +'.dl2-list{overflow:auto;flex:1}'
   +'.dl2-it{padding:11px 12px;border-bottom:1px solid var(--line);cursor:pointer;display:flex;gap:10px;align-items:flex-start}'
   +'.dl2-it:hover{background:var(--soft)}.dl2-it[aria-current="true"]{background:var(--bsoft)}'
   +'.dl2-av{width:36px;height:36px;border-radius:10px;flex:none;display:grid;place-items:center;color:#fff;font-weight:700;font-size:13px}'
   +'.dl2-it .mid{min-width:0;flex:1}'
   +'.dl2-it .nm{font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
   +'.dl2-it .last{font-size:11.5px;color:var(--faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}'
   +'.dl2-it .meta{display:flex;align-items:center;gap:6px;margin-top:6px;flex-wrap:wrap}'
   +'.dl2-sc{width:26px;height:26px;border-radius:50%;flex:none;display:grid;place-items:center;font-size:11px;font-weight:800;color:#fff}'
   +'.dl2-sc.na{background:var(--soft2);color:var(--faint);border:1px dashed var(--line2)}'
   +'.badge{font-size:10px;font-weight:700;padding:2px 7px;border-radius:5px;display:inline-flex;align-items:center;gap:4px;white-space:nowrap}'
   +'.badge::before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}'
   +'.b-won{color:var(--good);background:var(--goodS)}.b-prog{color:var(--b);background:var(--bsoft)}.b-new{color:var(--mut);background:var(--soft2)}.b-lost{color:var(--crit);background:var(--critS)}.b-srv{color:var(--faint);background:var(--soft2)}'
   +'.ptype{font-size:10px;font-weight:700;padding:2px 7px;border-radius:5px;background:var(--soft2);color:var(--mut)}'
   +'.dl2-th{padding:14px 18px;border-bottom:1px solid var(--line);display:flex;align-items:center;gap:12px}'
   +'.dl2-th .nm{font-weight:700;font-size:15px}.dl2-th .sub{font-size:12px;color:var(--faint);margin-top:2px}'
   +'.dl2-msgs{flex:1;overflow:auto;padding:18px;display:flex;flex-direction:column;gap:9px;background:linear-gradient(180deg,var(--soft),var(--card))}'
   +'.dl2-day{align-self:center;font-size:11px;color:var(--faint);background:var(--card);border:1px solid var(--line);border-radius:999px;padding:3px 12px;margin:4px 0}'
   +'.bub{max-width:76%;padding:9px 12px;border-radius:13px;font-size:13px;line-height:1.45;position:relative}'
   +'.bub .tm{font-size:10px;color:var(--faint);margin-top:4px;text-align:right}'
   +'.bub.cl{align-self:flex-start;background:var(--card);border:1px solid var(--line);border-bottom-left-radius:4px}'
   +'.bub.mgr{align-self:flex-end;background:var(--b);color:#fff;border-bottom-right-radius:4px}.bub.mgr .tm{color:rgba(255,255,255,.75)}'
   +'.bub.srv{align-self:center;background:var(--warnS);color:var(--warn);font-size:11.5px;max-width:90%;text-align:center;border-radius:8px}'
   +'.bub .file{display:flex;align-items:center;gap:7px;font-weight:600}'
   +'.dl2-ap{padding:14px;overflow:auto;flex:1;display:flex;flex-direction:column;gap:14px}'
   +'.ap-card{border:1px solid var(--line);border-radius:12px;padding:13px}'
   +'.ap-h{display:flex;align-items:center;gap:11px}'
   +'.ap-ring{width:52px;height:52px;border-radius:50%;flex:none;display:grid;place-items:center;font-size:17px;font-weight:800;color:#fff}'
   +'.ap-ring.na{background:var(--soft2);color:var(--faint);font-size:20px;border:1px dashed var(--line2)}'
   +'.ap-h .t{font-weight:700;font-size:14px}.ap-h .s{font-size:11.5px;color:var(--faint);margin-top:2px}'
   +'.ap-rsn{font-size:12.5px;color:var(--mut);line-height:1.5;margin-top:11px;padding-top:11px;border-top:1px solid var(--line)}'
   +'.ap-note{font-size:11.5px;color:var(--mut);background:var(--soft);border:1px solid var(--line);border-radius:9px;padding:9px 11px;line-height:1.45;display:flex;gap:8px}'
   +'.ap-note b{color:var(--ink)}'
   +'.ap-sec h4{font-size:10.5px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--faint);margin:0 0 9px}'
   +'.ap-pt{display:grid;grid-template-columns:16px 1fr;gap:9px;font-size:12.5px;line-height:1.4;margin-bottom:9px;align-items:start}'
   +'.ap-pt .ic{width:16px;height:16px;border-radius:5px;display:grid;place-items:center;font-size:11px;font-weight:800;margin-top:1px}'
   +'.ap-pt.pos .ic{background:var(--goodS);color:var(--good)}.ap-pt.neg .ic{background:var(--warnS);color:var(--warn)}'
   +'.ap-risk{font-size:12.5px;color:var(--mut);line-height:1.4;padding-left:16px;position:relative;margin-bottom:8px}'
   +'.ap-risk::before{content:"";position:absolute;left:0;top:7px;width:6px;height:6px;border-radius:50%;background:var(--crit)}'
   +'.ap-run{margin-top:2px;font-size:12px;font-weight:600;border:1px solid var(--line);background:var(--card);color:var(--mut);border-radius:9px;padding:8px;cursor:pointer;font-family:inherit;display:flex;align-items:center;justify-content:center;gap:6px}'
   +'.ap-run:hover{color:var(--b);border-color:var(--b)}'
   +'.dl2-empty{flex:1;display:grid;place-items:center;color:var(--faint);font-size:13px;text-align:center;padding:20px}'
   +'@media(max-width:1100px){.dl2-wrap{grid-template-columns:260px 1fr;height:auto}.dl2-col.ap{grid-column:1/-1}.dl2-ap{max-height:none}}'
   +'}';
  var st=document.createElement('style');st.textContent=css;document.head.appendChild(st);

  var MGRC="#2f80ed";
  function esc(s){return String(s).replace(/[&<>]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;"}[c];});}
  /* демо (обезличено): диалоги одного менеджера направления Автограф, покрывают кейсы промта */
  var D=[
   {id:1,name:"Алексей К.",c:"#2f80ed",ch:"MAX",status:"Сделка успешна",bucket:"won",last:"Отправил договор на подпись",
    msgs:[{d:"Сегодня"},{f:"cl",t:"Добрый день! Хочу уточнить по кладовой в вашем ЖК",tm:"10:02"},{f:"mgr",t:"Алексей, добрый день! Кладовая 4.2 м² — 696 800 ₽, можно в рассрочку. Подобрать расчёт?",tm:"10:06"},{f:"cl",t:"Да, и сразу бронь если подойдёт",tm:"10:10"},{f:"mgr",t:"Отправила расчёт и форму брони. Бронируем за 50 000 ₽, сумма идёт в стоимость. Готовы оформить?",tm:"10:21"},{f:"cl",t:"Да, бронируем",tm:"10:40"},{f:"mgr",t:"Готово, бронь зафиксирована. Договор на подпись пришлю до 18:00.",tm:"10:42"}],
    an:{empty:false,partnerType:"client",score:91,growth:[{type:"pos",t:"Отработала возражение по цене внутри направления и сразу дала расчёт"},{type:"pos",t:"Закончила конкретным следующим шагом с зафиксированным сроком"}],risks:[],reason:"Возражение по цене отработано внутри направления и клиент доведён до платной брони с зафиксированным сроком договора."}},
   {id:2,name:"Марина С.",c:"#8A5AC2",ch:"MAX",status:"Переговоры",bucket:"prog",last:"Хорошо, я подумаю",
    msgs:[{d:"Вчера"},{f:"cl",t:"Пришлите, пожалуйста, расчёт по 2-комнатной",tm:"15:11"},{f:"mgr",t:"Конечно, отправила расчёт с двумя вариантами ПВ. Стоимость 8,9 млн, ипотека от 6,2%.",tm:"15:19"},{f:"cl",t:"Хорошо, я подумаю",tm:"15:40"}],
    an:{empty:false,partnerType:"client",score:72,growth:[{type:"neg",t:"После расчёта не задан открытый вопрос — клиент ушёл думать без следующего шага"},{type:"pos",t:"Быстро отправила расчёт с вариантами первого взноса"}],risks:["Клиент взял паузу («я подумаю») — риск остывания без фоллоу-апа"],reason:"После отправки расчёта не предложен следующий шаг и не задан вопрос — клиент взял паузу без договорённости."}},
   {id:3,name:"АН «Этаж» · Елена",c:"#0E8C8C",ch:"WhatsApp",status:"Консультация для АН",bucket:"prog",last:"Передаю ещё двоих клиентов",
    msgs:[{d:"2 дня назад"},{f:"cl",t:"Здравствуйте, я риелтор. Веду клиента на 69 м², нужен расчёт и реквизиты брони",tm:"11:00"},{f:"mgr",t:"Добрый день! Отправила расчёт по 69 м² и реквизиты. Статус клиента подскажете — на какой стадии?",tm:"11:14"},{f:"cl",t:"Выбирает между вами и соседним ЖК. И передаю ещё двоих клиентов — Дмитрий и Олеся",tm:"12:30"},{f:"mgr",t:"Поняла, спасибо. По новым клиентам заведу отдельные диалоги, чтобы не смешивать.",tm:"12:41"}],
    an:{empty:false,partnerType:"agent",score:70,growth:[{type:"neg",t:"Поздно уточнила стадию клиента агента — инициатива осталась у партнёра"},{type:"pos",t:"Деловой тон с агентом, корректно развела новых клиентов по отдельным диалогам"}],risks:["Клиент выбирает между ЖК — упоминание конкурента","Передача новых клиентов без явного запроса — риск нецелевого времени"],reason:"С агентом выдержан деловой тон и реквизиты отправлены, но стадия клиента уточнена поздно, а клиент сравнивает с конкурентом."}},
   {id:4,name:"Денис (подключение)",c:"#B9800C",ch:"MAX",status:"Нецелевой",bucket:"lost",last:"фото QR-кода",
    msgs:[{d:"16.09"},{f:"cl",t:"Привет, подключи интеграцию на этот номер",tm:"09:30"},{f:"mgr",t:"Подключила ✅",tm:"09:41"},{d:"Сегодня"},{f:"mgr",t:"Денис, привет! А по проекту на Левобережной что решили?",tm:"13:05"}],
    an:{empty:false,partnerType:"service",score:null,growth:[{type:"neg",t:"Не уточнила, отсканирован ли QR и работает ли интеграция"},{type:"pos",t:"Оперативно подтвердила выполнение технической задачи"}],risks:["Смешение рабочего технического диалога и нового предложения в одном чате"],reason:"Служебная переписка с коллегой по подключению — качество продаж не оценивается, но позже в тот же чат ушло сообщение о другом проекте без контекста."}},
   {id:5,name:"Ольга Д.",c:"#C0603A",ch:"Telegram",status:"Новая",bucket:"new",last:"(нет ответа клиента)",
    msgs:[{d:"Сегодня"},{f:"mgr",t:"Ольга, здравствуйте! Это Автограф, вы оставляли заявку. Подскажу по планировкам — что интересует?",tm:"18:40"}],
    an:{empty:true,partnerType:"service",score:null,growth:[],risks:[],reason:"Нет содержательного диалога для анализа — ответа клиента пока нет."}},
   {id:6,name:"Виктор М.",c:"#3E8E6E",ch:"MAX",status:"Оформление договора",bucket:"won",last:"Реквизиты получил, спасибо",trunc:true,
    msgs:[{d:"30 дней назад · начало периода"},{f:"mgr",t:"Виктор, по этапам: сегодня бронь, далее договор, затем запись на сделку. Идём по шагам.",tm:"12:00"},{f:"cl",t:"Ок, реквизиты пришлите",tm:"12:20"},{f:"mgr",t:"Отправила реквизиты и сумму. После оплаты запишу на сделку.",tm:"12:24"},{f:"cl",t:"Реквизиты получил, спасибо",tm:"12:50"}],
    an:{empty:false,partnerType:"client",score:85,growth:[{type:"pos",t:"Чётко ведёт по этапам оформления — один шаг за сообщение"}],risks:[],reason:"Клиент доведён до оплаты по этапам; диалог упёрся в границу периода, отсутствие продолжения не является недоработкой."}}
  ];
  var SB={won:"b-won",prog:"b-prog",new:"b-new",lost:"b-lost"};
  var PT={client:"клиент",agent:"агент",service:"служебный"};
  function scColor(s){return s>=80?"#1f9d63":s>=65?"#c47d12":"#e0524c";}

  var main=document.getElementById('b24-main'),side=document.getElementById('b24-side');
  var pane=document.createElement('div');pane.className='pane';pane.id='p-dlgs';
  pane.innerHTML='<div class="page-head"><div><div class="h1">Диалоги</div><div class="sub">Переписки менеджера с ИИ-оценкой каждого диалога (B24-ассистент). Служебные и пустые диалоги не влияют на среднюю оценку. Данные обезличены.</div></div></div>'
    +'<div class="dl2-wrap">'
      +'<div class="dl2-col"><div class="dl2-fh"><div class="ttl"><span>Ольга К. · Автограф</span><span class="cnt" id="dl2cnt"></span></div>'
        +'<div class="dl2-seg" id="dl2type"><button data-t="all" aria-pressed="true">Все</button><button data-t="client" aria-pressed="false">Клиенты</button><button data-t="agent" aria-pressed="false">Агенты</button><button data-t="service" aria-pressed="false">Служебные</button></div>'
        +'<label class="dl2-chk"><input type="checkbox" id="dl2only"> только с ИИ-оценкой</label></div>'
        +'<div class="dl2-list" id="dl2list"></div></div>'
      +'<div class="dl2-col"><div id="dl2thread" style="display:flex;flex-direction:column;height:100%"></div></div>'
      +'<div class="dl2-col ap"><div class="dl2-ap" id="dl2ap"></div></div>'
    +'</div>';
  main.appendChild(pane);

  var nav=document.createElement('button');nav.className='snav';nav.setAttribute('data-p','dlgs');nav.setAttribute('onclick',"goB24('dlgs',this)");
  nav.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>Диалоги';
  side.appendChild(nav);

  var $=function(s){return pane.querySelector(s);};
  var state={type:"all",only:false,cur:1};
  function filtered(){return D.filter(function(d){if(state.only&&(d.an.empty||d.an.score==null&&d.an.partnerType!=='service'))return state.only?false:true;if(state.only&&d.an.empty)return false;if(state.type!=="all"&&d.an.partnerType!==state.type)return false;return true;});}
  function list(){
    var arr=D.filter(function(d){if(state.only&&d.an.empty)return false;if(state.type!=="all"&&d.an.partnerType!==state.type)return false;return true;});
    $("#dl2cnt").textContent=arr.length+" из "+D.length;
    $("#dl2list").innerHTML=arr.map(function(d){
      var sc=d.an.score;var ring=sc==null?'<span class="dl2-sc na">—</span>':'<span class="dl2-sc" style="background:'+scColor(sc)+'">'+sc+'</span>';
      var bcl=d.an.partnerType==='service'?'b-srv':(SB[d.bucket]||'b-prog');
      return '<div class="dl2-it" data-id="'+d.id+'" aria-current="'+(d.id===state.cur)+'">'
        +'<span class="dl2-av" style="background:linear-gradient(135deg,'+d.c+',color-mix(in srgb,'+d.c+' 65%,#000 8%))">'+esc(d.name[0])+'</span>'
        +'<div class="mid"><div class="nm">'+esc(d.name)+'</div><div class="last">'+esc(d.last)+'</div>'
        +'<div class="meta"><span class="badge '+bcl+'">'+esc(d.status)+'</span><span class="ptype">'+PT[d.an.partnerType]+'</span></div></div>'+ring+'</div>';
    }).join("")||'<div class="dl2-empty">Нет диалогов под фильтр</div>';
    [].forEach.call(pane.querySelectorAll(".dl2-it"),function(el){el.addEventListener("click",function(){state.cur=+el.dataset.id;list();open();});});
  }
  function open(){
    var d=D.filter(function(x){return x.id===state.cur;})[0];if(!d){$("#dl2thread").innerHTML='<div class="dl2-empty">Выберите диалог</div>';$("#dl2ap").innerHTML='';return;}
    var th='<div class="dl2-th"><span class="dl2-av" style="width:40px;height:40px;background:linear-gradient(135deg,'+d.c+',color-mix(in srgb,'+d.c+' 65%,#000 8%))">'+esc(d.name[0])+'</span>'
      +'<div><div class="nm">'+esc(d.name)+'</div><div class="sub">'+d.ch+' · <span class="badge '+(d.an.partnerType==='service'?'b-srv':(SB[d.bucket]||'b-prog'))+'">'+esc(d.status)+'</span></div></div></div>'
      +'<div class="dl2-msgs">'+d.msgs.map(function(m){
        if(m.d)return '<div class="dl2-day">'+esc(m.d)+'</div>';
        var body=m.file?'<span class="file">📎 '+esc(m.file)+'</span>':esc(m.t);
        var cls=m.f==='srv'?'srv':(m.f==='mgr'?'mgr':'cl');
        return '<div class="bub '+cls+'">'+body+(m.tm?'<div class="tm">'+m.tm+' ✓✓</div>':'')+'</div>';
      }).join("")+'</div>';
    $("#dl2thread").innerHTML=th;
    renderAP(d);
  }
  function renderAP(d){
    var a=d.an,sc=a.score;
    var ring=sc==null?'<div class="ap-ring na">—</div>':'<div class="ap-ring" style="background:'+scColor(sc)+'">'+sc+'</div>';
    var head='<div class="ap-h">'+ring+'<div><div class="t">'+(sc==null?(a.empty?'Нет анализа':'Служебный диалог'):'Оценка диалога')+'</div><div class="s">Тип: '+PT[a.partnerType]+(sc!=null?' · шкала 0–100':'')+'</div></div></div>';
    var html='<div class="ap-card">'+head+'<div class="ap-rsn">'+esc(a.reason)+'</div></div>';
    if(a.partnerType==='service'&&!a.empty)html+='<div class="ap-note">🔧 <span><b>Служебный диалог</b> — качество продаж не оценивается и <b>не влияет на среднюю оценку</b> менеджера.</span></div>';
    if(a.empty)html+='<div class="ap-note">⏳ <span><b>Пустой/односторонний диалог</b> — ответа клиента нет, оценка не выставляется.</span></div>';
    if(d.trunc)html+='<div class="ap-note">📐 <span>Диалог <b>упёрся в границу периода</b> — отсутствие продолжения не штрафуется как «нет следующего шага».</span></div>';
    if(a.growth.length){html+='<div class="ap-card ap-sec"><h4>Точки роста и сильные стороны</h4>'+a.growth.map(function(g){return '<div class="ap-pt '+g.type+'"><span class="ic">'+(g.type==='pos'?'✓':'!')+'</span><span>'+esc(g.t)+'</span></div>';}).join("")+'</div>';}
    if(a.risks.length){html+='<div class="ap-card ap-sec"><h4>Риски для сделки</h4>'+a.risks.map(function(r){return '<div class="ap-risk">'+esc(r)+'</div>';}).join("")+'</div>';}
    html+='<button class="ap-run" onclick="return false">↻ Повторный анализ</button>';
    $("#dl2ap").innerHTML=html;
  }
  $("#dl2type").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;[].forEach.call(pane.querySelectorAll("#dl2type button"),function(x){x.setAttribute("aria-pressed",String(x===b));});state.type=b.dataset.t;list();});
  $("#dl2only").addEventListener("change",function(e){state.only=e.target.checked;list();});
  list();open();
})();
</script>
