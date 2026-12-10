<script>
function authTab(t){
  document.getElementById('auth-reg').hidden=t!=='reg';
  document.getElementById('auth-log').hidden=t!=='log';
  // старый переключатель вкладок удалён — защищаемся от его отсутствия
  var tr=document.getElementById('tw-reg'),tl=document.getElementById('tw-log');
  if(tr)tr.classList.toggle('on',t==='reg');
  if(tl)tl.classList.toggle('on',t==='log');
  window.scrollTo({top:0});
}
// показать/скрыть пароль
function pwToggle(id,btn){var i=document.getElementById(id);if(!i)return;i.type=i.type==='password'?'text':'password';if(btn)btn.classList.toggle('on',i.type==='text');}
// маска телефона: 000 000-00-00
function maskPhone(el){
  var d=el.value.replace(/\D/g,'').slice(0,10),o='';
  if(d.length)o=d.slice(0,3);
  if(d.length>3)o+=' '+d.slice(3,6);
  if(d.length>6)o+='-'+d.slice(6,8);
  if(d.length>8)o+='-'+d.slice(8,10);
  el.value=o;
}
function enterApp(){document.getElementById('st-auth').classList.remove('on');document.getElementById('st-app').classList.add('on');window.scrollTo({top:0});}
function logout(){document.getElementById('st-app').classList.remove('on');document.getElementById('st-auth').classList.add('on');window.scrollTo({top:0});}
function go(p,el){
  document.querySelectorAll('.pane').forEach(function(x){x.classList.remove('on');});
  document.getElementById('p-'+p).classList.add('on');
  document.querySelectorAll('.snav').forEach(function(x){x.classList.remove('on');});
  if(el)el.classList.add('on');
  if(p==='scen'){closeBuilder();}
  window.scrollTo({top:0});
}
function sub(s,el){
  document.querySelectorAll('.subpane').forEach(function(x){x.classList.remove('on');});
  document.getElementById('s-'+s).classList.add('on');
  el.parentNode.querySelectorAll('.subtab').forEach(function(x){x.classList.remove('on');});el.classList.add('on');
}
function openBuilder(){document.getElementById('scen-list').hidden=true;document.getElementById('scen-build').hidden=false;window.scrollTo({top:0});}
function closeBuilder(){document.getElementById('scen-list').hidden=false;document.getElementById('scen-build').hidden=true;}
function openRec(){document.getElementById('m-rec').classList.add('open');}
function closeRec(){document.getElementById('m-rec').classList.remove('open');}
function recView(v,el){
  document.getElementById('rec-jour').hidden=v!=='jour';
  document.getElementById('rec-list').hidden=v!=='list';
  el.parentNode.querySelectorAll('button').forEach(function(b){b.classList.remove('on');});el.classList.add('on');
}
function addRec(){
  var tb=document.getElementById('rec-body');
  var tr=document.createElement('tr');
  tr.innerHTML='<td class="td-n">Новый клиент</td><td><img class="ci" src="'+MAXIC+'"> Макс</td><td>Классический</td><td>Мартынов</td><td><span class="bdg new">Создано</span></td><td>только что</td>';
  tb.insertBefore(tr,tb.firstChild);
  closeRec();
  recView('list',document.querySelectorAll('.vtoggle button')[1]);
}
/* chart bars */
var data=[62,48,70,55,80,40,30,66,52,74,58,85,44,34];
document.getElementById('bars').innerHTML=data.map(function(v){return '<div class="bar" style="height:'+v+'%"></div>';}).join('');
var MAXIC=(document.querySelector('#rec-list img.ci')||{}).src||'';
