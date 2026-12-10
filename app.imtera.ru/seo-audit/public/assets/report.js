/* Рендер отчёта аудита. Используется на лендинге и в ЛК.
   window.SA.renderReport(container, report, opts)
   opts.aiFixAllowed — можно ли показывать кнопки AI-исправлений
   opts.pageUrl — URL страницы для запроса /fix */
(function(){
  var SA = window.SA = window.SA || {};

  // Боты для получения исправлений на бесплатном тарифе
  SA.BOTS = {
    max: 'https://max.ru/id4345489100_bot',
    tg:  'https://t.me/dailygrow_bot'
  };

  // Модалка «Исправить» для бесплатного тарифа: предлагаем ботов MAX и Telegram
  SA.showBotModal = function(itemTitle){
    var old = document.getElementById('sa-modal'); if(old) old.remove();
    var m = document.createElement('div');
    m.id = 'sa-modal';
    m.className = 'sa-modal';
    m.innerHTML =
      '<div class="sa-modal-card">'
      + '<button class="sa-modal-x" aria-label="Закрыть">&times;</button>'
      + '<div class="sa-modal-h">Готовое исправление в боте</div>'
      + '<p class="sa-modal-p">'+(itemTitle?('«'+itemTitle+'»: '):'')+'ИИ подготовит готовый код под вашу страницу. Откройте бота — он пришлёт исправление и подскажет по остальным ошибкам.</p>'
      + '<a class="btn btn-primary sa-bot" href="'+SA.BOTS.tg+'" target="_blank" rel="noopener">Открыть в Telegram</a>'
      + '<a class="btn btn-ghost sa-bot" href="'+SA.BOTS.max+'" target="_blank" rel="noopener">Открыть в MAX</a>'
      + '<div class="sa-modal-note">Полные AI-исправления и выгрузка в PDF — на тарифе Pro в личном кабинете.</div>'
      + '</div>';
    document.body.appendChild(m);
    var close = function(){ m.remove(); };
    m.addEventListener('click', function(e){ if(e.target===m) close(); });
    m.querySelector('.sa-modal-x').addEventListener('click', close);
    document.addEventListener('keydown', function esc(e){ if(e.key==='Escape'){ close(); document.removeEventListener('keydown', esc); } });
  };

  // Копирование в буфер: textarea + execCommand (работает в iframe и без https-нюансов)
  function copyText(text, btn){
    try{
      var ta=document.createElement('textarea');
      ta.value=text; ta.style.cssText='position:fixed;left:-9999px;top:0;opacity:0';
      document.body.appendChild(ta); ta.focus(); ta.select();
      document.execCommand('copy'); document.body.removeChild(ta);
      if(btn){ var old=btn.textContent; btn.textContent='Скопировано'; setTimeout(function(){btn.textContent=old;},1500); }
    }catch(e){}
  }
  SA.copyText = copyText;

  // Нормализация URL: принимает с https://, http://, без схемы, с двойным префиксом.
  // Возвращает чистый URL со схемой (http сохраняем только если явно указан).
  SA.normUrl = function(v){
    v = (v||'').trim();
    if(!v) return '';
    var scheme = /^http:\/\//i.test(v) ? 'http' : 'https';
    var host = v.replace(/^(?:\s*https?:\/\/)+/i,'').replace(/^\s*\/+/,'');
    return host ? scheme+'://'+host : '';
  };

  // Нормализация поля адреса: убираем пробелы и схлопываем повторные схемы
  // (https://https://site.ru → https://site.ru). Схему пользователя сохраняем.
  SA.bindUrlField = function(input){
    if(!input) return;
    var collapse = function(){
      var v = (input.value||'').replace(/\s+/g,'');
      var m = v.match(/^(https?:\/\/)/i);
      var scheme = m ? m[1] : '';
      input.value = scheme + v.replace(/^(?:https?:\/\/)+/i,'');
    };
    // при вводе только убираем пробелы, чтобы не мешать печатать
    input.addEventListener('input', function(){ if(/\s/.test(input.value)) input.value = input.value.replace(/\s+/g,''); });
    input.addEventListener('paste', function(){ setTimeout(collapse, 0); });
    input.addEventListener('blur', collapse);
  };

  function esc(s){ return (s==null?'':String(s)).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }

  // Иконки секций — инлайн-SVG вместо эмодзи (эмодзи рендерятся нестабильно: «????» на части систем/шрифтов).
  // Ключ — sec.id из seo_analyzers.php.
  var SEC_ICONS = {
    meta:        '<path d="M7.5 3h6.6L21 9.9v6.6a3 3 0 0 1-3 3H7.5a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M14 3v6h6"/>',
    headings:    '<path d="M6 4v16M18 4v16M6 12h12"/>',
    schema:      '<path d="M9 4a2 2 0 0 1 4 0v1h3a1 1 0 0 1 1 1v3h1a2 2 0 0 1 0 4h-1v3a1 1 0 0 1-1 1h-3v-1a2 2 0 0 0-4 0v1H6a1 1 0 0 1-1-1v-3H4a2 2 0 0 1 0-4h1V6a1 1 0 0 1 1-1h3V4Z"/>',
    tech:        '<circle cx="12" cy="12" r="3.2"/><path d="M12 3.5v2M12 18.5v2M5.5 5.5l1.4 1.4M17.1 17.1l1.4 1.4M3.5 12h2M18.5 12h2M5.5 18.5l1.4-1.4M17.1 6.9l1.4-1.4"/>',
    content:     '<path d="M5 20V10M12 20V4M19 20v-7"/>',
    ai_search:   '<rect x="5" y="8" width="14" height="11" rx="2.5"/><path d="M12 4v4M9.5 13h.01M14.5 13h.01M4 12H2.5M21.5 12H20"/>',
    indexability:'<circle cx="11" cy="11" r="6"/><path d="M20 20l-4.5-4.5"/>'
  };
  function secIconSvg(id){
    var p = SEC_ICONS[id];
    if(!p) return '';
    return '<svg class="sec-ic" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+p+'</svg>';
  }

  function scoreColor(v){ return v<50?'var(--bad)':v<75?'var(--warn)':'var(--good)'; }

  function countBy(items, st){ return (items||[]).filter(function(i){return i.status===st;}).length; }
  var STATUS_LABEL = {err:'Ошибка',warn:'Предупреждение',ok:'Пройдено',info:'Информация'};
  var STATUS_COLOR = {err:'var(--bad)',warn:'var(--warn)',ok:'var(--good)',info:'var(--ink-soft)'};

  // Плитка секции в сетке
  function secTileHtml(sec){
    var items = sec.items||[];
    var errC=countBy(items,'err'), warnC=countBy(items,'warn'), okC=countBy(items,'ok'), infoC=countBy(items,'info');
    var counts='';
    if(errC)  counts+='<span class="sec-count sc-err">'+errC+' ошибок</span>';
    if(warnC) counts+='<span class="sec-count sc-warn">'+warnC+' предупреждений</span>';
    if(okC)   counts+='<span class="sec-count sc-ok">'+okC+' пройдено</span>';
    if(infoC) counts+='<span class="sec-count sc-info">'+infoC+' инфо</span>';
    return '<div class="sec-tile" data-sec="'+esc(sec.id)+'" data-err="'+errC+'" data-warn="'+warnC+'" data-ok="'+(okC+infoC)+'">'
      + '<div class="sec-tile-top">'+secIconSvg(sec.id)+'<span class="sec-tile-title">'+esc(sec.title)+'</span>'
      + '<span class="sec-tile-status '+sec.status+'"></span></div>'
      + '<div class="sec-tile-counts">'+counts+'</div>'
      + '<span class="sec-tile-arrow">▶</span></div>';
  }

  // Правая панель: описание + исправление выбранного пункта
  function fixRightHtml(item, opts){
    var color = STATUS_COLOR[item.status]||'var(--ink-soft)';
    var label = STATUS_LABEL[item.status]||'';
    var head = '<div class="fix-status"><span class="fix-status-dot" style="background:'+color+'"></span>'
      + '<span style="color:'+color+'">'+label+'</span></div>'
      + '<div class="fix-title-text">'+esc(item.title)+'</div>';

    if(item.status==='ok'||item.status==='info'){
      return '<div class="fix-right"><div class="fix-section">'+head
        + (item.desc?'<div class="fix-desc-text">'+esc(item.desc)+'</div>':'')
        + (item.val?'<code class="fix-val">'+esc(item.val)+'</code>':'')
        + '</div></div>';
    }

    var impact = item.impact ? '<div class="fix-impact"><span class="fix-impact-ic">⚡</span><div><b>Влияние:</b> '+esc(item.impact)+'</div></div>' : '';
    var val = item.val ? '<code class="fix-val">'+esc(item.val)+'</code>' : '';
    var desc = item.desc ? '<div class="fix-desc-text">'+esc(item.desc).replace(/\n/g,'<br>')+'</div>' : '';

    var html = '<div class="fix-right"><div class="fix-section">'+head+desc+val+impact+'</div>';

    if(item.fix){
      var isContent = item.id==='textlen' || item.id==='density';
      html += '<div class="fix-section"><div class="fix-label">Исправление</div>';
      if(item.fix.desc) html += '<div class="fix-fix-desc">'+esc(item.fix.desc)+'</div>';
      if(item.fix.code){
        html += '<div class="fix-code-wrap"><div class="fix-code-hdr"><span class="fix-code-label">Код</span>'
          + '<span class="fix-code-tag" data-tag>шаблон</span></div>'
          + '<div class="fix-code-block" data-code>'+esc(item.fix.code)+'</div></div>';
      }
      html += '<div class="fix-actions">';
      if(item.fix.code && !isContent){
        if(opts.aiFixAllowed){
          html += '<button class="fix-btn-uni ai-fix" data-item=\''+esc(JSON.stringify({id:item.id,title:item.title,desc:item.desc||'',val:item.val||''}))+'\'>Получить AI-исправление</button>';
        } else {
          html += '<button class="fix-btn-uni fix-cta" data-title="'+esc(item.title)+'">Исправить</button>';
        }
      }
      if(item.fix.code) html += '<button class="fix-btn-uni fix-btn-copy" data-copy-fix>Копировать</button>';
      if(!opts.aiFixAllowed && !isContent && item.fix.code){
        // ничего: fix-cta уже добавлен выше
      } else if(opts.aiFixAllowed){
        html += '<button class="fix-btn-uni fix-btn-site fix-cta" data-title="'+esc(item.title)+'">Исправят за вас</button>';
      }
      html += '</div></div>';
    }
    html += '</div>';
    return html;
  }

  SA.renderReport = function(container, rep, opts){
    opts = opts || {};
    if(!rep || !rep.ok){
      container.innerHTML = '<div class="notice err">'+esc(rep && rep.error ? rep.error : 'Не удалось выполнить аудит')+(rep&&rep.hint?'<div class="muted" style="margin-top:6px">'+esc(rep.hint)+'</div>':'')+'</div>';
      return;
    }
    var sections = rep.sections||[];
    var allItems=[]; sections.forEach(function(s){allItems=allItems.concat(s.items||[]);});
    var tErr=countBy(allItems,'err'), tWarn=countBy(allItems,'warn'), tOk=countBy(allItems,'ok');
    var total = allItems.length;
    var grade = rep.score>=75?'ok':rep.score>=50?'warn':'err';
    var gradeLabel = rep.score>=90?'Отлично':rep.score>=75?'Хорошо':rep.score>=60?'Удовлетворительно':rep.score>=45?'Плохо':'Критично';

    var html = '<div class="report">';
    // Шапка со Score
    html += '<div class="rhead">';
    html += '<div class="gauge" style="background:conic-gradient('+scoreColor(rep.score)+' '+rep.score+'%,var(--surface-2) 0)"><b>'+rep.score+'</b></div>';
    var pageUrl = opts.pageUrl || rep.url || rep.domain || '';
    html += '<div class="rsum"><div class="u mono">'+esc(pageUrl)
      + (pageUrl?' <a class="u-open" href="'+esc(pageUrl)+'" target="_blank" rel="noopener" title="Открыть страницу в новой вкладке">↗</a>':'') + '</div>';
    html += '<div class="st">'+gradeLabel+' · проверено за '+esc(rep.scanTime||'')+'</div>';
    // Счётчики-фильтры: показывают только зоны выбранного статуса
    html += '<div class="tags rep-filter">'
      + '<button class="tag flt all active" data-flt="all">Все '+total+'</button>'
      + '<button class="tag flt e" data-flt="err">'+tErr+' ошибок</button>'
      + '<button class="tag flt w" data-flt="warn">'+tWarn+' предупреждений</button>'
      + '<button class="tag flt o" data-flt="ok">'+tOk+' в норме</button></div>';
    html += '</div></div>';

    // KPI-плашки
    var kpis=[
      {l:'SEO Score',v:rep.score+'/100',s:gradeLabel,c:grade},
      {l:'Ошибок',v:tErr,s:'критических',c:tErr===0?'ok':'err'},
      {l:'Предупреждений',v:tWarn,s:'рекомендаций',c:tWarn<=3?'ok':'warn'},
      {l:'Пройдено',v:tOk,s:'из '+total,c:'ok'}
    ];
    html += '<div class="kpi-row">'+kpis.map(function(k){
      return '<div class="kcard"><div class="klbl">'+k.l+'</div><div class="kval '+k.c+'">'+k.v+'</div><div class="ksub">'+k.s+'</div></div>';
    }).join('')+'</div>';

    // GEO: готовность к AI-поиску (доля пройденных пунктов в секции ai_search) — как на лендинге
    var geoPct = null;
    (function(){ var s=sections.find(function(x){return x.id==='ai_search';}); if(s){ var it=s.items||[]; var ok=it.filter(function(i){return i.status==='ok';}).length; geoPct=it.length?Math.round(ok/it.length*100):null; } })();
    function geoLabel(p){ var w=p>=80?'Высокая':(p>=50?'Средняя':'Низкая'); return w+' · '+p+'%'; }
    if(geoPct!=null){
      html += '<div class="geo-card">'
        + '<div class="geo-main"><div class="geo-t">Готовность к AI-поиску <span class="geo-nw">ChatGPT · Алиса · DeepSeek</span></div>'
        + '<div class="geo-v">'+geoLabel(geoPct)+'</div>'
        + '<div class="geo-bar"><span style="width:'+geoPct+'%"></span></div></div>'
        + '<div class="geo-info"><b>Как считается показатель</b>'
        + '<i>Структура и разметка<em>40%</em></i>'
        + '<i>Доступность контента<em>30%</em></i>'
        + '<i>Смысловая релевантность<em>20%</em></i>'
        + '<i>Бренд и источники<em>10%</em></i></div></div>';
    }

    // Инсайты ИИ
    if(rep.aiInsights){
      html += '<div class="insight"><div class="lbl">✦ Выводы ИИ-аналитика</div>'+esc(rep.aiInsights)+'</div>';
    }

    // Сетка секций
    html += '<div class="sec-grid">'+sections.map(secTileHtml).join('')+'</div>';

    // Панель деталей (мастер-детейл)
    html += '<div class="detail-panel"><div class="detail-left">'
      + '<div class="detail-hdr"><div class="detail-hdr-title" data-detail-title>—</div>'
      + '<button class="detail-close" aria-label="Закрыть">×</button></div>'
      + '<div class="items-list" data-items></div></div>'
      + '<div class="detail-right"><div class="detail-hdr"><div class="detail-hdr-title">Описание и исправление</div></div>'
      + '<div data-fixright><div class="fix-empty"><div class="fix-empty-ic">👆</div>Выберите пункт слева</div></div></div></div>';

    html += '</div>';
    container.innerHTML = html;

    // ── Состояние и хелперы, замкнутые на этот контейнер ──
    var panel = container.querySelector('.detail-panel');
    var itemsBox = container.querySelector('[data-items]');
    var fixRight = container.querySelector('[data-fixright]');
    var detailTitle = container.querySelector('[data-detail-title]');
    var activeSec=null, activeItem=null, curFilter='all';

    function secById(id){ return sections.find(function(s){return s.id===id;}); }
    // Совпадает ли статус пункта с активным фильтром ('ok' включает info)
    function itemMatch(st){ return curFilter==='all' || (curFilter==='ok'?(st==='ok'||st==='info'):st===curFilter); }

    function openItem(sec, itemId){
      var item = (sec.items||[]).find(function(i){return i.id===itemId;});
      if(!item) return;
      activeItem = itemId;
      itemsBox.querySelectorAll('.item-row').forEach(function(r){ r.classList.toggle('active', r.getAttribute('data-item-id')===itemId); });
      fixRight.innerHTML = fixRightHtml(item, opts);
      wireFixButtons(sec, item);
    }

    function openSec(secId){
      var sec = secById(secId); if(!sec) return;
      activeSec = secId; activeItem = null;
      container.querySelectorAll('.sec-tile').forEach(function(t){ t.classList.toggle('active', t.getAttribute('data-sec')===secId); });
      detailTitle.innerHTML = secIconSvg(sec.id)+esc(sec.title);
      var items = (sec.items||[]).filter(function(it){ return itemMatch(it.status); });
      itemsBox.innerHTML = items.map(function(it){
        return '<div class="item-row" data-item-id="'+esc(it.id)+'"><span class="item-dot '+it.status+'"></span>'
          + '<div class="item-body"><div class="item-title">'+esc(it.title)+'</div>'
          + (it.desc?'<div class="item-desc-short">'+esc(it.desc)+'</div>':'')+'</div></div>';
      }).join('') || '<div class="fix-empty" style="padding:24px 14px">Нет пунктов в этой категории</div>';
      itemsBox.querySelectorAll('.item-row').forEach(function(row){
        row.addEventListener('click', function(){ openItem(sec, row.getAttribute('data-item-id')); });
      });
      panel.classList.add('show');
      fixRight.innerHTML = '<div class="fix-empty"><div class="fix-empty-ic">👆</div>Выберите пункт слева</div>';
      var firstBad = items.find(function(i){return i.status==='err'||i.status==='warn';});
      if(items.length) openItem(sec, (firstBad||items[0]).id);
      panel.scrollIntoView({behavior:'smooth',block:'nearest'});
    }

    function wireFixButtons(sec, item){
      // Копировать код
      var copyBtn = fixRight.querySelector('[data-copy-fix]');
      var codeBox = fixRight.querySelector('[data-code]');
      if(copyBtn && codeBox){
        copyBtn.addEventListener('click', function(){ copyText(codeBox.textContent, copyBtn); });
      }
      // «Исправить» / «Исправят за вас» → модалка ботов (free)
      fixRight.querySelectorAll('.fix-cta').forEach(function(b){
        b.addEventListener('click', function(){ SA.showBotModal(b.getAttribute('data-title')); });
      });
      // AI-исправление (pro)
      var aiBtn = fixRight.querySelector('.ai-fix');
      if(aiBtn){
        aiBtn.addEventListener('click', function(){
          var it = JSON.parse(aiBtn.getAttribute('data-item'));
          aiBtn.disabled = true; var old = aiBtn.textContent; aiBtn.innerHTML = '<span class="spinner"></span> Генерирую…';
          fetch('/api/fix.php', {method:'POST', headers:{'Content-Type':'application/json'}, credentials:'include',
            body: JSON.stringify({pageUrl:opts.pageUrl||rep.url, itemId:it.id, itemTitle:it.title, itemDesc:it.desc, itemVal:it.val})})
            .then(function(r){return r.json();})
            .then(function(d){
              aiBtn.disabled=false; aiBtn.textContent=old;
              if(d.result && codeBox){
                codeBox.textContent = d.result;
                var tag = fixRight.querySelector('[data-tag]'); if(tag){ tag.textContent='✨ AI'; tag.classList.add('ai'); }
              } else if(d.error){ alert(d.error); }
            })
            .catch(function(){ aiBtn.disabled=false; aiBtn.textContent=old; });
        });
      }
    }

    // Клик по плиткам секций
    container.querySelectorAll('.sec-tile').forEach(function(tile){
      tile.addEventListener('click', function(){ openSec(tile.getAttribute('data-sec')); });
    });
    // Закрыть панель
    container.querySelector('.detail-close').addEventListener('click', function(){
      panel.classList.remove('show');
      container.querySelectorAll('.sec-tile').forEach(function(t){ t.classList.remove('active'); });
    });

    // Фильтр по статусу: показываем только плитки с пунктами выбранной категории
    function applyTileFilter(){
      var firstVisible=null;
      container.querySelectorAll('.sec-tile').forEach(function(t){
        var show = curFilter==='all' || (parseInt(t.getAttribute('data-'+curFilter),10)||0)>0;
        t.style.display = show?'':'none';
        if(show && !firstVisible) firstVisible=t;
      });
      // Открываем секцию под текущий фильтр
      if(firstVisible){
        if(activeSec && container.querySelector('.sec-tile[data-sec="'+activeSec+'"]') && container.querySelector('.sec-tile[data-sec="'+activeSec+'"]').style.display!=='none'){
          openSec(activeSec);
        } else {
          openSec(firstVisible.getAttribute('data-sec'));
        }
      } else {
        panel.classList.remove('show');
      }
    }
    container.querySelectorAll('.rep-filter .flt').forEach(function(b){
      b.addEventListener('click', function(){
        curFilter = b.getAttribute('data-flt');
        container.querySelectorAll('.rep-filter .flt').forEach(function(x){ x.classList.toggle('active', x===b); });
        applyTileFilter();
      });
    });

    // Автооткрытие первой проблемной секции
    var firstBadSec = sections.find(function(s){return s.status==='err'||s.status==='warn';});
    if(firstBadSec) openSec(firstBadSec.id);
  };
})();
