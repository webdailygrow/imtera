DG.page('mailings/clients', function(root){
  var CH = {'Макс':'#2f80ed','TG':'#229ed9','WA':'#25d366'};
  // сегменты универсальные (не привязаны к нише)
  var SEG = ['Активные','Новички','VIP','Спящие 60+'];
  var SRC = {rec:['Записи','#6b7280'], crm:['CRM','#2f80ed'], both:['Записи + CRM','#16a34a']};
  var CLI = [
    {name:'Анна Кузнецова', phone:'+7 926 ···-45-67', ch:['Макс','TG'], src:'both', seg:'VIP', act:'2 дня назад', con:true},
    {name:'Игорь Лаптев', phone:'+7 912 ···-11-02', ch:['TG'], src:'rec', seg:'Активные', act:'сегодня', con:true},
    {name:'Марина Соколова', phone:'+7 905 ···-77-10', ch:['Макс','WA'], src:'crm', seg:'Новички', act:'вчера', con:true},
    {name:'Пётр Волков', phone:'+7 999 ···-30-44', ch:['Макс'], src:'both', seg:'Спящие 60+', act:'68 дней назад', con:false},
    {name:'Ольга Миронова', phone:'+7 921 ···-55-19', ch:['TG','WA'], src:'crm', seg:'Активные', act:'4 дня назад', con:true},
    {name:'Сергей Ким', phone:'+7 913 ···-88-21', ch:['Макс','TG'], src:'rec', seg:'VIP', act:'сегодня', con:true}
  ];
  root.querySelector('#cl-f-seg').innerHTML = '<option value="all">Все сегменты</option>' + SEG.map(function(s){return '<option>'+s+'</option>';}).join('');

  var state = { seg:'all', src:'all', con:'all' };
  function srcBadge(s){ var m=SRC[s]; return '<span class="badge" style="background:'+m[1]+'1a;color:'+m[1]+'">'+m[0]+'</span>'; }
  function filtered(){
    return CLI.filter(function(c){
      var srcName = SRC[c.src][0];
      return (state.seg==='all'||c.seg===state.seg)
        && (state.src==='all'||srcName===state.src)
        && (state.con==='all'|| (state.con==='Есть')===c.con);
    });
  }
  function render(){
    var rows = filtered();
    function tile(v,l){ return '<div class="stat"><div class="stat-val" style="font-size:22px">'+v+'</div><div class="stat-sub">'+l+'</div></div>'; }
    var both = CLI.filter(function(c){return c.src==='both';}).length;
    var con = CLI.filter(function(c){return c.con;}).length;
    root.querySelector('#cl-metrics').innerHTML = tile(CLI.length,'Всего в базе')+tile(both,'Совпадения Записи+CRM')+tile(con,'С согласием на рассылку')+tile(SEG.length,'Сегментов');
    root.querySelector('#cl-rows').innerHTML = rows.length ? rows.map(function(c){
      return '<tr><td><b>'+DG.esc(c.name)+'</b><div style="color:var(--ink4);font-size:12px">'+c.phone+'</div></td>'
        + '<td style="text-align:left">'+c.ch.map(function(x){return '<span style="font-size:11px;font-weight:700;color:#fff;background:'+(CH[x]||'#888')+';border-radius:6px;padding:2px 7px;margin-right:4px">'+x+'</span>';}).join('')+'</td>'
        + '<td style="text-align:left">'+srcBadge(c.src)+'</td>'
        + '<td>'+c.seg+'</td><td>'+c.act+'</td>'
        + '<td>'+(c.con?'<span class="badge ok">есть</span>':'<span class="badge off">нет</span>')+'</td></tr>';
    }).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--ink4);padding:18px">Нет клиентов по фильтрам</td></tr>';
  }
  root.querySelector('#cl-f-seg').addEventListener('change', function(e){ state.seg=e.target.value; render(); });
  root.querySelector('#cl-f-src').addEventListener('change', function(e){ state.src=e.target.value; render(); });
  root.querySelector('#cl-f-con').addEventListener('change', function(e){ state.con=e.target.value; render(); });
  root.querySelector('#cl-seg').addEventListener('click', function(){ DG.toast('Настройка автосегментов'); });
  render();
});
