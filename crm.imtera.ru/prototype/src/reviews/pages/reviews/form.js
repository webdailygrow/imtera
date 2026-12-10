DG.page('reviews/form', function(root){
  var branches = (window.DGDATA && window.DGDATA.branches) || [];
  var listView = root.querySelector('#form-list-view');
  var editView = root.querySelector('#form-edit-view');
  var phTitle  = root.querySelector('#form-ph-title');
  var body     = root.querySelector('#form-rows');

  var ICO = {
    ya:'https://raw.githubusercontent.com/webdailygrow/icons/main/ymaps.webp',
    gis:'https://raw.githubusercontent.com/webdailygrow/icons/main/2gis.webp'
  };
  // доступ тех. аккаунтов: [отзывы (dailygrow@yandex.ru), данные (dailygrowteam@yandex.ru)]
  // 1 — подтверждён, 0 — не подтверждён, 2 — на модерации
  var ACCESS = {
    'Точно-сочно Высоцкого':[1,1], 'Точно-сочно Ясная':[1,1], 'Точно-сочно 8 марта':[1,0],
    'Навертели 8 марта':[1,1], 'Навертели Высоцкого':[0,1], 'Навертели Ясная':[1,1],
    'Точно Сочно ТК Докер':[1,1], 'Дивс':[1,2], 'Дацюк Арена':[1,0],
    'Столовая Ремарк':[0,0], 'Навертели, Сулимова,46':[1,1]
  };
  var CODES = {};

  function initials(name){ return (name||'?').replace(/[«»"]/g,'').trim().slice(0,2).toUpperCase(); }
  function code(name){ if(!CODES[name]){ var s=0; for(var i=0;i<name.length;i++) s=(s*31+name.charCodeAt(i))>>>0; CODES[name]=s.toString(16).slice(0,7); } return CODES[name]; }

  function statCell(v){
    if(v===1) return '<td><span class="acc-ok" title="Доступ подтверждён">✓</span></td>';
    if(v===2) return '<td><span class="acc-mod" title="На модерации">◐</span></td>';
    return '<td><span class="acc-no" title="Доступ не предоставлен">✓</span></td>';
  }
  function platCell(){
    return '<td><span class="verif-wrap">'
      + '<img class="verif-ico" src="'+ICO.ya+'" alt="Яндекс" title="Яндекс">'
      + '<img class="verif-ico" src="'+ICO.gis+'" alt="2ГИС" title="2ГИС">'
      + '<span class="verif-ico-go" title="Google">G</span></span></td>';
  }

  function copyLink(url){
    try{ navigator.clipboard.writeText(url); }catch(_){}
    DG.toast('Ссылка скопирована');
  }

  function showList(){ if(listView)listView.hidden=false; if(editView)editView.hidden=true; if(phTitle)phTitle.textContent='Настройки'; }
  function showEdit(){ if(listView)listView.hidden=true; if(editView)editView.hidden=false; }

  function render(q){
    if(!body) return;
    q=(q||'').toLowerCase().trim();
    var rows = branches.filter(function(b){ return !q || (b.name+' '+b.addr).toLowerCase().indexOf(q)>=0; });
    body.innerHTML = rows.length ? rows.map(function(b){
      var a = ACCESS[b.name] || [1,1];
      return '<tr class="org-row" data-name="'+DG.esc(b.name)+'">'
        + '<td><div class="org-name"><span class="org-logo">'+initials(b.name)+'</span>'
        +   '<div><div class="org-nm">'+DG.esc(b.name)+'</div><div class="org-ad">Екатеринбург, '+DG.esc(b.addr)+'</div></div></div></td>'
        + platCell()
        + statCell(a[0])
        + statCell(a[1])
        + '<td><span class="form-link-cell"><a class="form-link" data-formlink title="Открыть форму сбора отзывов">app.daily-grow.com/r/'+code(b.name)+'</a>'
        +   '<button class="form-copy" data-copy="https://app.daily-grow.com/r/'+code(b.name)+'" title="Скопировать ссылку">'
        +   '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg></button></span></td>'
        + '</tr>';
    }).join('') : '<tr><td colspan="5" style="text-align:center;color:var(--ink4);padding:28px">Ничего не найдено</td></tr>';
    body.querySelectorAll('.org-row').forEach(function(tr){
      tr.addEventListener('click', function(e){
        var cp=e.target.closest('[data-copy]');
        if(cp){ copyLink(cp.getAttribute('data-copy')); return; }
        openEditor(tr.getAttribute('data-name'));
      });
    });
  }

  function openEditor(name){
    showEdit();
    var b = branches.filter(function(x){ return x.name===name; })[0];
    var nm = root.querySelector('#form-branch-name'); if(nm) nm.textContent = name;
    var addr = root.querySelector('#form-prev-addr'); if(addr && b) addr.textContent = 'Екатеринбург, '+b.addr;
  }

  var search = root.querySelector('#form-search');
  if(search) search.addEventListener('input', function(){ render(search.value); });
  var back = root.querySelector('#form-back');
  if(back) back.addEventListener('click', showList);
  var saveBtn = root.querySelector('#form-save');
  if(saveBtn) saveBtn.addEventListener('click', function(){ DG.toast('Настройки подключения сохранены'); });
  var urlCopy = root.querySelector('#form-url-copy');
  if(urlCopy) urlCopy.addEventListener('click', function(){ var u=root.querySelector('#form-url'); copyLink(u?u.value:''); });

  render('');
  showList();
  DG.onShow('reviews/form', showList);
});
