DG.page('mapdata/bulk', function(root){
  // филиалы берём из общих демо-данных, чтобы раздел не был привязан к конкретной сети
  var branches = (window.DGDATA && window.DGDATA.branches) || [];
  var total = branches.length;

  // состояние: выбранные филиалы (по индексу), по умолчанию все
  var sel = branches.map(function(_,i){return i;});
  var file = null;      // выбранный файл (dataURL + тип)
  var what = 'main';    // main | stories
  var plat = 'ya';      // площадка: ya | gis

  // площадки с иконками (Яндекс по умолчанию)
  var PLATS = [
    {id:'ya',  name:'Яндекс', ic:'https://raw.githubusercontent.com/webdailygrow/icons/main/ymaps.webp'},
    {id:'gis', name:'2ГИС',   ic:'https://raw.githubusercontent.com/webdailygrow/icons/main/2gis.webp'}
  ];
  function platOf(id){return PLATS.filter(function(p){return p.id===id;})[0]||PLATS[0];}

  var msBtn  = root.querySelector('#bk-ms-btn');
  var msPop  = root.querySelector('#bk-ms-pop');
  var msWrap = root.querySelector('#bk-ms');
  var msSum  = root.querySelector('#bk-ms-sum');
  var whatSel= root.querySelector('#bk-what');
  var whenSel= root.querySelector('#bk-when');
  var dateInp= root.querySelector('#bk-date');
  var drop   = root.querySelector('#bk-drop');
  var dropT  = root.querySelector('#bk-drop-t');
  var fileInp= root.querySelector('#bk-file');
  var applyN = root.querySelector('#bk-apply-n');
  var infoN  = root.querySelector('#bk-info-n');
  var apply  = root.querySelector('#bk-apply');
  var prev   = root.querySelector('#bk-prev');
  var prevL  = root.querySelector('#bk-prev-list');
  var prevS  = root.querySelector('#bk-prev-sub');

  var CK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';

  // ---- выпадающий список площадки (одиночный выбор, с иконками) ----
  var platBtn = root.querySelector('#bk-plat-btn');
  var platPop = root.querySelector('#bk-plat-pop');
  var platWrap= root.querySelector('#bk-plat');
  var platCur = root.querySelector('#bk-plat-cur');
  function renderPlat(){
    var p = platOf(plat);
    platCur.innerHTML = '<img src="'+p.ic+'" alt="">'+DG.esc(p.name);
    platPop.innerHTML = PLATS.map(function(x){
      return '<div class="bk-ms-row'+(x.id===plat?' on':'')+'" data-p="'+x.id+'">'
        + '<img class="bk-plat-ic" src="'+x.ic+'" alt="">'
        + '<span>'+DG.esc(x.name)+'</span>'
        + '<span class="bk-ms-ck" style="margin-left:auto">'+CK+'</span></div>';
    }).join('');
  }
  platPop.addEventListener('click', function(e){
    var row = e.target.closest('.bk-ms-row'); if(!row) return;
    plat = row.getAttribute('data-p'); renderPlat();
    platWrap.classList.remove('open'); platPop.hidden=true;
    if(file) renderPreview();
  });
  platBtn.addEventListener('click', function(){ var op=!platWrap.classList.contains('open'); platWrap.classList.toggle('open',op); platPop.hidden=!op; });
  document.addEventListener('click', function(e){ if(!platWrap.contains(e.target)){ platWrap.classList.remove('open'); platPop.hidden=true; } });

  // детерминированный цвет-заглушка «текущей» обложки по имени филиала
  var PALETTE = ['#2f80ed','#16a34a','#e8833a','#8b5cf6','#e5484d','#0ea5a4','#d6a308','#6366f1'];
  function colorOf(name){var s=0;for(var i=0;i<name.length;i++)s=(s+name.charCodeAt(i))%997;return PALETTE[s%PALETTE.length];}
  function initials(name){return name.replace(/[^A-Za-zА-Яа-я0-9 ]/g,'').trim().split(/\s+/).slice(0,2).map(function(w){return w[0];}).join('').toUpperCase();}

  // ---- мультиселект филиалов ----
  function allOn(){return sel.length===total && total>0;}
  function syncSummary(){
    if(allOn()) msSum.textContent = 'Вся сеть — '+total+' филиалов';
    else if(sel.length===0) msSum.textContent = 'Ничего не выбрано';
    else msSum.textContent = sel.length+' '+plural(sel.length,'филиал','филиала','филиалов');
    var n = sel.length;
    applyN.textContent = n; infoN.textContent = n;
    apply.disabled = (n===0 || !file);
  }
  function plural(n,a,b,c){var m=n%100,d=n%10;return m>10&&m<20?c:d>1&&d<5?b:d===1?a:c;}
  function isOn(i){return sel.indexOf(i)>-1;}
  function toggle(i){var p=sel.indexOf(i); if(p>-1)sel.splice(p,1); else sel.push(i); renderMs(); if(file)renderPreview();}
  function toggleAll(){ sel = allOn()? [] : branches.map(function(_,x){return x;}); renderMs(); if(file)renderPreview(); }

  function renderMs(){
    var h = '<div class="bk-ms-row all'+(allOn()?' on':'')+'" data-all="1"><span class="bk-ms-ck">'+CK+'</span>Все филиалы</div>';
    h += branches.map(function(b,i){
      return '<div class="bk-ms-row'+(isOn(i)?' on':'')+'" data-i="'+i+'">'
        + '<span class="bk-ms-ck">'+CK+'</span>'
        + '<span>'+DG.esc(b.name)+'</span>'
        + '<span class="bk-ms-addr">'+DG.esc(b.addr||'')+'</span></div>';
    }).join('');
    msPop.innerHTML = h;
    syncSummary();
  }
  msPop.addEventListener('click', function(e){
    var row = e.target.closest('.bk-ms-row'); if(!row) return;
    if(row.getAttribute('data-all')) toggleAll();
    else toggle(+row.getAttribute('data-i'));
  });
  msBtn.addEventListener('click', function(){ var op=!msWrap.classList.contains('open'); msWrap.classList.toggle('open',op); msPop.hidden=!op; });
  document.addEventListener('click', function(e){ if(!msWrap.contains(e.target)){ msWrap.classList.remove('open'); msPop.hidden=true; } });

  // ---- что обновляем / когда ----
  whatSel.addEventListener('change', function(){
    what = whatSel.value;
    dropT.innerHTML = (what==='stories'?'Перетащите вертикальное фото/видео':'Перетащите фото/видео')+'<br>или <b>выберите файл</b>';
    if(file) renderPreview();
  });
  whenSel.addEventListener('change', function(){
    var d = whenSel.value==='date'; dateInp.hidden=!d; if(d&&!dateInp.value){var t=new Date(Date.now()+864e5);dateInp.value=t.toISOString().slice(0,16);}
  });

  // ---- загрузка файла ----
  function handleFile(f){
    if(!f) return;
    var isVid = /video|mp4/i.test(f.type) || /\.mp4$/i.test(f.name);
    var rd = new FileReader();
    rd.onload = function(){ file = {url:rd.result, vid:isVid, name:f.name}; drop.classList.add('has');
      dropT.innerHTML = '<b>'+DG.esc(f.name)+'</b><br>готов к загрузке'; renderPreview(); syncSummary(); };
    rd.readAsDataURL(f);
  }
  fileInp.addEventListener('change', function(){ handleFile(fileInp.files[0]); });
  drop.addEventListener('dragover', function(e){ e.preventDefault(); drop.classList.add('drag'); });
  drop.addEventListener('dragleave', function(){ drop.classList.remove('drag'); });
  drop.addEventListener('drop', function(e){ e.preventDefault(); drop.classList.remove('drag'); if(e.dataTransfer.files[0]) handleFile(e.dataTransfer.files[0]); });

  // ---- предпросмотр по филиалам ----
  function thumbNew(story){
    if(!file) return '';
    var cls = 'bk-thumb'+(story?' story':'');
    if(file.vid) return '<div class="'+cls+'" style="background:#1f2733"><div class="bk-pvid">MP4</div></div>';
    return '<div class="'+cls+'"><img src="'+file.url+'" alt=""></div>';
  }
  function thumbNow(b,story){
    var cls = 'bk-thumb'+(story?' story':'');
    return '<div class="'+cls+'" style="background:'+colorOf(b.name)+'">'+DG.esc(initials(b.name))+'</div>';
  }
  function renderPreview(){
    if(!file){ prev.hidden=true; return; }
    var story = what==='stories';
    var list = sel.map(function(i){return branches[i];});
    if(!list.length){ prev.hidden=true; return; }
    prev.hidden = false;
    prevS.textContent = (story?'Сторис':'Главное фото')+' · '+platOf(plat).name+' · '+list.length+' '+plural(list.length,'филиал','филиала','филиалов');
    prevL.innerHTML = '<div class="bk-prow" style="border-bottom:1px solid var(--line);padding-bottom:7px">'
      + '<div class="bk-pcap" style="text-align:left;margin:0">Филиал</div>'
      + '<div class="bk-pcap" style="margin:0">Сейчас</div><div></div>'
      + '<div class="bk-pcap new" style="margin:0">Станет</div></div>';
    prevL.innerHTML += list.map(function(b){
      return '<div class="bk-prow">'
        + '<div class="bk-pbranch"><b>'+DG.esc(b.name)+'</b><span>'+DG.esc(b.addr||'')+'</span></div>'
        + '<div class="bk-pcell">'+thumbNow(b,story)+'</div>'
        + '<div class="bk-parrow"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg></div>'
        + '<div class="bk-pcell">'+thumbNew(story)+'</div></div>';
    }).join('');
  }

  // ---- применить ----
  apply.addEventListener('click', function(){
    if(apply.disabled) return;
    var when = whenSel.value==='date' ? ('на '+ (dateInp.value? dateInp.value.replace('T',' ') : 'выбранную дату')) : 'сейчас';
    DG.toast('Отправлено в '+sel.length+' '+plural(sel.length,'филиал','филиала','филиалов')+' · '+platOf(plat).name+' · публикация '+when);
  });

  renderPlat();
  renderMs();
  syncSummary();
});
