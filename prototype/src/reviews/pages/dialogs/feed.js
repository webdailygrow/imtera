DG.page('dialogs/feed', function(root){
  var D = window.DGDIALOGS;
  var cur = D.feed[0].id;
  var tab = 'all';
  var q = '';
  var fMan = '', fStage = '';

  function scoreCls(s){ return s>=70 ? 'hi' : s>=50 ? 'mid' : 'low'; }
  function gLabel(t){ return D.growthTags[t]||t; }
  function rLabel(t){ return D.riskTags[t]||t; }
  function partner(t){ return t==='client'?'клиент':t==='agent'?'партнёр':'служебный'; }
  // бейдж канала
  var CH = { max:['MAX','#7c3aed'], tg:['TG','#2aabee'], wa:['WA','#25d366'] };
  function chBadge(c){ var x=CH[c]||['·','#9ca3af']; return '<span class="dlg-ch" style="background:'+x[1]+'">'+x[0]+'</span>'; }

  // фильтр менеджеров
  var mans = D.managers.map(function(m){return m.name;});
  root.querySelector('#dlg-f-man').innerHTML = '<option value="">Все менеджеры</option>'+mans.map(function(n){return '<option>'+DG.esc(n)+'</option>';}).join('');

  function matchTab(d){ return tab==='all' ? true : tab==='archive' ? d.state==='archive' : d.state===tab; }
  function list(){
    return D.feed.filter(function(d){
      if(!matchTab(d)) return false;
      if(fMan && d.manager!==fMan) return false;
      if(fStage && d.stage!==fStage) return false;
      if(q){ var s=(d.name+' '+d.phone+' '+(d.tags||[]).join(' ')).toLowerCase(); if(s.indexOf(q.toLowerCase())<0) return false; }
      return true;
    });
  }

  // табы со счётчиками
  function renderTabs(){
    var cnt = { all:D.feed.length, new:0, wait:0, archive:0 };
    D.feed.forEach(function(d){ if(cnt[d.state]!=null) cnt[d.state]++; });
    var tabs = [['all','Все',cnt.all],['new','Новые',cnt.new],['wait','Ожидают',cnt.wait],['archive','Архив',cnt.archive]];
    root.querySelector('#dlg-ltabs').innerHTML = tabs.map(function(t){
      return '<button class="dlg-ltab'+(t[0]===tab?' on':'')+'" data-tab="'+t[0]+'">'+t[1]+' <span>'+t[2]+'</span></button>';
    }).join('');
  }

  // список чатов
  function renderList(){
    var items = list();
    if(!items.length){ root.querySelector('#dlg-chatlist').innerHTML='<div class="muted" style="padding:16px;text-align:center">Нет чатов</div>'; return; }
    root.querySelector('#dlg-chatlist').innerHTML = items.map(function(d){
      var last = d.messages[d.messages.length-1];
      var tags = (d.tags||[]).slice(0,2).map(function(t){return '<span class="dlg-ctag">'+DG.esc(t)+'</span>';}).join('');
      return '<button class="dlg-ci'+(d.id===cur?' on':'')+'" data-id="'+d.id+'">'
        + '<span class="dlg-ci-av">'+d.name.charAt(0)+chBadge(d.channel)+'</span>'
        + '<span class="dlg-ci-b">'
        +   '<span class="dlg-ci-top"><b>'+DG.esc(d.name)+'</b><span class="dlg-ci-time">'+d.lastTime+'</span></span>'
        +   '<span class="dlg-ci-msg">'+DG.esc(last.file?last.text:last.text)+(d.unread?'<span class="dlg-ci-unread">'+d.unread+'</span>':'')+'</span>'
        +   '<span class="dlg-ci-tags"><span class="dlg-ctag deal">'+DG.esc(d.dealTag)+'</span>'+tags+'</span>'
        + '</span></button>';
    }).join('');
  }

  // шапка чата
  function renderHead(d){
    root.querySelector('#dlg-chat-head').innerHTML =
      '<span class="dlg-ci-av lg">'+d.name.charAt(0)+chBadge(d.channel)+'</span>'
      + '<div class="dlg-ch-who"><div class="nm">'+DG.esc(d.name)+' '+chBadge(d.channel)+'</div>'
      +   '<div class="ph">'+DG.esc(d.phone)+'</div></div>'
      + '<a class="dlg-b24-link" href="#" onclick="return false">Сделка в Битрикс24 ↗</a>';
  }

  // переписка
  function renderBody(d){
    root.querySelector('#dlg-chat-body').innerHTML = d.messages.map(function(m){
      var mine = m.who==='manager';
      var body = m.file
        ? '<span class="dlg-file"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'+DG.esc(m.text)+'</span>'
        : DG.esc(m.text);
      return '<div class="dlg-msg '+(mine?'me':'them')+'"><div class="dlg-msg-b">'+body+'<span class="dlg-msg-t">'+m.t+(mine?' <span class="dlg-rr">✓✓</span>':'')+'</span></div></div>';
    }).join('');
    var b = root.querySelector('#dlg-chat-body'); b.scrollTop = b.scrollHeight;
  }

  // аккордеон
  function acc(id, icon, title, body, open, extra){
    return '<div class="dlg-acc'+(open?' open':'')+'" data-acc="'+id+'">'
      + '<button class="dlg-acc-h"><span class="dlg-acc-ic">'+icon+'</span>'+title
      +   (extra||'')+'<span class="dlg-acc-cv">▾</span></button>'
      + '<div class="dlg-acc-b">'+body+'</div></div>';
  }

  // правая панель
  function renderRight(d){
    // анализ
    var gp = d.growthPoints.map(function(p){
      return '<li class="'+(p.type==='pos'?'g':'a')+'">'+DG.esc(p.text)+'</li>';
    }).join('');
    var rk = (d.risks||[]).map(function(r){ return '<li class="r">'+DG.esc(r.text)+'</li>'; }).join('') || '<li class="muted">Рисков нет</li>';
    var analysis = '<div class="dlg-an-top"><span class="score '+scoreCls(d.score)+' big">'+d.score+'</span>'
      + '<div class="dlg-an-side"><span class="dlg-ptype pt-'+d.partnerType+'">'+partner(d.partnerType)+'</span>'
      + '<span class="dlg-an-stage">стадия: '+DG.esc(d.stage)+'</span></div></div>'
      + '<div class="dlg-an-reason">'+DG.esc(d.reason)+'</div>'
      + '<div class="dlg-an-sub">Точки роста</div><ul class="dlg-pts sm">'+gp+'</ul>'
      + '<div class="dlg-an-sub">Риски</div><ul class="dlg-pts sm">'+rk+'</ul>';

    // подсказки ИИ
    var sug = d.suggestions.map(function(s,i){
      var tags=(s.tags||[]).map(function(t){return '<span class="dlg-stag">'+DG.esc(t)+'</span>';}).join('');
      return '<div class="dlg-sug"><div class="dlg-sug-h"><span class="dlg-sug-n">Вариант '+(i+1)+'</span>'+tags+'</div>'
        + '<div class="dlg-sug-t">'+DG.esc(s.text)+'</div>'
        + '<button class="dlg-sug-copy" data-sug="'+i+'">Вставить в ответ</button></div>';
    }).join('');

    // шаблоны
    var tpl = (d.templates||[]).map(function(t){ return '<button class="dlg-tpl" data-tpl="'+DG.esc(t)+'">'+DG.esc(t)+'</button>'; }).join('');

    // CRM Б24
    var comments = (d.deal.comments||[]).map(function(c){
      return '<div class="dlg-cmt"><div class="dlg-cmt-d">'+DG.esc(c.date)+'</div><div>'+DG.esc(c.text)+'</div></div>';
    }).join('') || '<div class="muted" style="font-size:12px">Комментариев нет</div>';
    var ctags = (d.deal.crmTags||[]).map(function(t){ return '<span class="dlg-ctag">'+DG.esc(t)+'</span>'; }).join('');
    var crm = '<div class="dlg-crm-row"><span class="dlg-crm-l">Клиент</span><b>'+DG.esc(d.name)+'</b></div>'
      + '<div class="dlg-crm-row"><span class="dlg-crm-l">Телефон</span>'+DG.esc(d.phone)+'</div>'
      + '<div class="dlg-crm-deal"><div class="dlg-crm-l">Сделка</div><div class="dlg-crm-dname">'+DG.esc(d.deal.name)+'</div>'
      +   '<select class="group-sel dlg-crm-st"><option>'+DG.esc(d.deal.status)+'</option><option>Новый</option><option>В работе</option><option>Оформление</option><option>Успешно</option></select></div>'
      + '<div class="dlg-crm-l" style="margin-top:10px">Комментарии</div>'+comments
      + '<div class="dlg-crm-l" style="margin-top:10px">Теги</div><div class="dlg-ctags">'+ctags+'</div>';

    var genBtn = '<button class="dlg-acc-gen" data-gen title="Сгенерировать заново">↻</button>';
    root.querySelector('#dlg-right').innerHTML =
        acc('crm','Б24','<b>Клиент из Битрикс24</b>', crm, true)
      + acc('ai','AI','<b>Подсказки ИИ</b>', sug, true, genBtn)
      + acc('an','Σ','<b>Анализ диалога</b>', analysis, false)
      + acc('tpl','✎','<b>Шаблоны сообщений</b>', '<div class="dlg-tpls">'+tpl+'</div>', false);
  }

  function D_(){ return D.feed.filter(function(x){return x.id===cur;})[0]; }
  function renderChat(){ var d=D_(); if(!d) return; renderHead(d); renderBody(d); renderRight(d); }
  function renderAll(){ renderTabs(); renderList(); renderChat(); }
  renderAll();

  // события
  root.querySelector('#dlg-ltabs').addEventListener('click', function(e){
    var b=e.target.closest('[data-tab]'); if(!b) return; tab=b.getAttribute('data-tab');
    var items=list(); if(items.length) cur=items[0].id; renderAll();
  });
  root.querySelector('#dlg-chatlist').addEventListener('click', function(e){
    var b=e.target.closest('[data-id]'); if(!b) return; cur=b.getAttribute('data-id'); renderList(); renderChat();
  });
  root.querySelector('#dlg-f-man').addEventListener('change', function(e){ fMan=e.target.value; var i=list(); cur=(i[0]||{}).id||cur; renderList(); renderChat(); });
  root.querySelector('#dlg-f-stage').addEventListener('change', function(e){ fStage=e.target.value; var i=list(); cur=(i[0]||{}).id||cur; renderList(); renderChat(); });
  root.querySelector('#dlg-search').addEventListener('input', function(e){ q=e.target.value; renderList(); });

  // правая панель: аккордеоны, вставка подсказок/шаблонов, генерация
  root.querySelector('#dlg-right').addEventListener('click', function(e){
    var gen=e.target.closest('[data-gen]');
    if(gen){ e.stopPropagation(); DG.toast('Подсказки сгенерированы заново'); return; }
    var h=e.target.closest('.dlg-acc-h');
    if(h){ h.parentNode.classList.toggle('open'); return; }
    var s=e.target.closest('[data-sug]');
    if(s){ var i=+s.getAttribute('data-sug'); root.querySelector('#dlg-input').value=D_().suggestions[i].text; DG.toast('Подсказка вставлена в ответ'); return; }
    var t=e.target.closest('[data-tpl]');
    if(t){ DG.toast('Шаблон «'+t.getAttribute('data-tpl')+'» вставлен'); }
  });

  // отправка (демо)
  function send(){ var inp=root.querySelector('#dlg-input'); if(!inp.value.trim()) return; DG.toast('Сообщение отправлено'); inp.value=''; }
  root.querySelector('#dlg-send').addEventListener('click', send);
  root.querySelector('#dlg-input').addEventListener('keydown', function(e){ if(e.key==='Enter') send(); });
  var wr=root.querySelector('.dlg-write'); if(wr) wr.addEventListener('click', function(){ DG.toast('Новый исходящий диалог'); });
});
