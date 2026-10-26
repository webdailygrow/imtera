/* ===== Демо-данные раздела Отзывов (обезличенная сеть «Сочно точно», по скринам прода) ===== */
window.DGDATA = {
  company: { name:'Сочно точно', user:'Денис Турушев', balance:32697.83, branches:11 },

  overview: {
    total:1074, totalDelta:2, avg:3.88, avgDelta:-0.02,
    newReviews:27, newDelta:-10, answers:9, answersPct:38,
    dist:[{s:5,p:64},{s:4,p:5},{s:3,p:5},{s:2,p:6},{s:1,p:19}],
    platforms:[
      {name:'Яндекс', col:'#e5484d', rating:3.99, cnt:520},
      {name:'2ГИС',   col:'#39b54a', rating:3.77, cnt:554}
    ],
    sentiment:{pos:27, neu:0, neg:73},
    aiTags:[
      {name:'качество блюд', pct:38, tone:'bad'},{name:'персонал', pct:50, tone:'warn'},
      {name:'цены', pct:0, tone:'off'},{name:'обслуживание', pct:33, tone:'bad'},
      {name:'расчёты и возвраты', pct:0, tone:'off'},{name:'время ожидания', pct:0, tone:'off'},
      {name:'чистота', pct:100, tone:'ok'},{name:'оборудование', pct:0, tone:'off'}
    ],
    removal:{ total:8, review:2, done:2, rejected:0, expired:4, error:0, conv:100, avgDays:1.7 }
  },

  // филиалы: имя, рейтинг, дельта, всего, новые, доля ответов, рейтинги площадок
  branches:[
    {name:'Дацюк Арена', addr:'ул. Куйбышева, 32А, стр. 2', rating:4.20, d:-0.30, total:15, nw:2, ans:50, ya:4.6, gis:3.8, views:815, routes:37, calls:4, site:0, verif:false, data:null},
    {name:'Дивс', addr:'Олимпийская наб., 3', rating:4.55, d:0, total:65, nw:0, ans:0, ya:4.5, gis:4.6, views:1346, routes:174, calls:4, site:0, verif:false, data:null},
    {name:'Навертели 8 марта', addr:'улица 8 Марта', rating:4.70, d:-0.05, total:162, nw:9, ans:57, ya:4.8, gis:4.6, views:5624, routes:109, calls:31, site:60, verif:false, data:null},
    {name:'Навертели Высоцкого', addr:'улица Владимира Высоцкого', rating:4.55, d:0.05, total:90, nw:2, ans:100, ya:4.5, gis:4.6, views:5624, routes:109, calls:31, site:60, verif:false, data:null},
    {name:'Навертели Ясная', addr:'Ясная ул., 2', rating:4.30, d:0.05, total:65, nw:1, ans:0, ya:4.0, gis:4.6, views:5624, routes:109, calls:31, site:60, verif:false, data:null},
    {name:'Навертели, Сулимова,46', addr:'ул. Сулимова, 46', rating:null, d:0, total:0, nw:0, ans:0, ya:null, gis:null, views:0, routes:0, calls:0, site:0, verif:false, data:null},
    {name:'Столовая Ремарк', addr:'ул. Большакова, 105', rating:4.05, d:-0.60, total:7, nw:2, ans:0, ya:4.1, gis:4.0, views:778, routes:15, calls:8, site:0, verif:false, data:null},
    {name:'Точно Сочно ТК Докер', addr:'ул.Бахчиванджи,2, ТК Докер, Д9', rating:4.55, d:0, total:66, nw:4, ans:33, ya:4.6, gis:4.5, views:4731, routes:104, calls:26, site:58, verif:false, data:null},
    {name:'Точно-сочно 8 марта', addr:'ул. 8 Марта, 145/3', rating:3.90, d:0, total:225, nw:2, ans:0, ya:4.2, gis:3.6, views:4731, routes:104, calls:26, site:58, verif:false, data:null},
    {name:'Точно-сочно Высоцкого', addr:'улица Владимира Высоцкого', rating:4.35, d:0.05, total:139, nw:2, ans:50, ya:4.5, gis:4.2, views:4731, routes:104, calls:26, site:58, verif:true, data:88},
    {name:'Точно-сочно Ясная', addr:'Ясная ул., 2', rating:4.10, d:0.05, total:240, nw:3, ans:0, ya:4.0, gis:4.2, views:4731, routes:104, calls:26, site:58, verif:false, data:null}
  ],

  // лента отзывов
  reviews:[
    {date:'25.10.2026, 03:28', branch:'Навертели 8 марта', src:'ya', name:'Дима Кудрин', st:1, tone:'neg', tags:['качество блюд'],
     text:'Редко пишу отзывы, но щас не мог не написать. Номинант на самую хреновую шаурму в мире (в моей жизни - точно). Не шаурма, а лаваш с соусом, который брызжет во все стороны.'},
    {date:'24.10.2026, 09:27', branch:'Точно-сочно Высоцкого', src:'ya', name:'Аделина Зулькарнеева', st:3, tone:'neg', tags:['качество блюд'],
     text:'Сухая шаурма. Соуса мало, начинка как каша. Ставлю 3 за свежие продукты.'},
    {date:'22.10.2026, 14:08', branch:'Точно-сочно Ясная', src:'ya', name:'Belulrol P.', st:1, tone:'neg', tags:['персонал · честность сотрудника','цены'],
     text:'Сегодня зашел купить шавы за 250. Мне пробили Донер за 350.'},
    {date:'22.10.2026, 00:19', branch:'Навертели Высоцкого', src:'gis', name:'Джексон', st:5, tone:'pos', tags:[],
     text:'Всё вкусно', answer:'Приветствуем, Джексон! Огромное спасибо за ваш отзыв — мы очень рады, что всё было вкусно! Заходите к нам снова, будем ждать! С заботой, команда Навертели Высоцкого.', answerDate:'21.10.2026, 18:00'},
    {date:'20.10.2026, 17:52', branch:'Точно-сочно Высоцкого', src:'ya', name:'Игорь Кожедуб', st:5, tone:'pos', tags:['качество блюд'],
     text:'Спасибо большое за вкусную еду. Я как работник общественного питания оцениваю вас на 10 баллов. Шашлык из свинины очень сочный. Донер хрустящий и сочный.',
     answer:'Приветствуем, Игорь! Огромное спасибо за такой крутой отзыв и высокую оценку! Ждём вас снова. С заботой, команда Точно-сочно Высоцкого.', answerDate:'23.10.2026, 12:37'},
    {date:'20.10.2026, 08:06', branch:'Точно Сочно ТК Докер', src:'ya', name:'Игорь Вайц', st:1, tone:'neg', tags:['обслуживание','время ожидания'],
     text:'Не рекомендую. Пришёл за шаурмой, простоял у кассы около 5 минут — никто не подошёл. Спросил «здесь есть кто-то?» — вышел сотрудник и недовольно ответил.'}
  ],

  // тарифы «Работа с отзывами» + опция «Данные на картах» (план с 01.11.2026, ₽/мес)
  tariffs:[
    {name:'Стартовый',  branches:1,  reviews:600,   data:350},
    {name:'Базовый',    branches:3,  reviews:1300,  data:750},
    {name:'Стандартный',branches:10, reviews:3600,  data:1900},
    {name:'Бизнес',     branches:20, reviews:7200,  data:3900},
    {name:'Профи',      branches:30, reviews:11900, data:5900},
    {name:'Энтерпрайз', branches:50, reviews:29900, data:14900}
  ],
  currentPlan:{ name:'Стандартный', dataOption:false, trial:true },

  // ссылка на перехват негатива (просила Ирина) — форма обратной связи
  interceptUrl:'https://app.daily-grow.com/r/9e2895b'
};
