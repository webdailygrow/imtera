DG.page('widgets/messengers', function(root){
  function sw(on){ return '<button class="sw'+(on?' on':'')+'" data-toggle type="button"></button>'; }
  function frow(label, on){ return '<div class="frow" style="padding:9px 0"><div class="lbl"><b style="font-weight:500">'+label+'</b></div>'+sw(on)+'</div>'; }

  // Каналы мессенджеров: иконки берём из общего набора
  var ICO = 'https://raw.githubusercontent.com/webdailygrow/icons/main/';
  var CHAN = [
    ['max','Max', ICO+'max.webp', true,  'max.ru/join/9ChLv7lUU'],
    ['tg','Telegram', ICO+'telegram.webp', true, 't.me/tochnosochno'],
    ['wa','WhatsApp', ICO+'whatsapp.webp', false, '']
  ];
  root.querySelector('#m-chan').innerHTML = CHAN.map(function(c){
    return '<div class="frow wg-chan" style="padding:9px 0"><div class="lbl" style="display:flex;align-items:center;gap:8px">'
      + '<img src="'+c[2]+'" alt="" style="width:20px;height:20px;border-radius:5px;object-fit:cover">'
      + '<b style="font-weight:500">'+c[1]+'</b></div>'+sw(c[3])+'</div>';
  }).join('');

  root.querySelector('#m-beh').innerHTML =
      frow('Показывать на мобильных', true)
    + frow('Автооткрытие через 10 сек', false)
    + frow('Скрывать ночью (22:00–9:00)', false)
    + frow('Собирать согласие на рассылку', false);

  // предпросмотр активных каналов
  root.querySelector('#m-prev').innerHTML = CHAN.filter(function(c){return c[3];}).map(function(c){
    return '<span class="wg-mprev-ch"><img src="'+c[2]+'" alt="">'+c[1]+'</span>';
  }).join('');

  var c = root.querySelector('#m-copy');
  if(c) c.addEventListener('click', function(){ DG.toast('Код виджета скопирован'); });
});
