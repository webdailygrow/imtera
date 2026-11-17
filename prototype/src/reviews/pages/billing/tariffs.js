DG.page('billing/tariffs', function(root){
  var D = window.DGDATA, cur = D.currentPlan;
  var dataOn = !!cur.dataOption;            // состояние опции «Данные на картах»
  var sw = root.querySelector('#opt-data');
  var box = root.querySelector('#tar-table');
  var note = root.querySelector('#tar-note');

  function render(){
    sw.classList.toggle('on', dataOn);
    var rows = D.tariffs.map(function(t){
      var isCur = t.name === cur.name;
      var total = t.reviews + (dataOn ? t.data : 0);
      var btn = isCur
        ? '<button class="btn btn-out" data-pay="'+t.name+'">Продлить</button>'
        : '<button class="btn" data-pay="'+t.name+'">Перейти</button>';
      return '<tr'+(isCur?' style="background:var(--brand-weak)"':'')+'>'
        + '<td><b>'+t.name+'</b>'+(isCur?' <span class="badge ok">ваш тариф</span>':'')+'</td>'
        + '<td>'+t.branches+'</td>'
        + '<td>'+DG.money(t.reviews)+'</td>'
        + '<td class="'+(dataOn?'':'muted')+'">'+(dataOn?'+ '+DG.money(t.data):'—')+'</td>'
        + '<td><b>'+DG.money(total)+'</b></td>'
        + '<td>'+btn+'</td></tr>';
    }).join('');
    box.innerHTML = '<table class="tbl"><thead><tr>'
      + '<th>Тариф</th><th>Филиалов</th><th>Работа с отзывами</th><th>+ Данные</th><th>Итого / мес</th><th></th>'
      + '</tr></thead><tbody>'+rows+'</tbody></table>';
    note.innerHTML = dataOn
      ? 'Опция «Данные на картах» включена. Итого = «Работа с отзывами» + «Данные» (две отдельные строки в чеке). Подключение и смена тарифа — с зачётом остатка текущего периода.'
      : 'Включите тумблер «+ Данные на картах», чтобы увидеть цену с опцией. Цена опции фиксированная для тарифа и не зависит от цены отзывов.';
  }

  sw.addEventListener('click', function(){ dataOn = !dataOn; render(); });
  box.addEventListener('click', function(e){
    var b = e.target.closest('[data-pay]');
    if(!b) return;
    var t = b.getAttribute('data-pay');
    DG.toast(dataOn ? ('Оплата: '+t+' + Данные на картах') : ('Оплата: '+t));
  });

  render();
});
