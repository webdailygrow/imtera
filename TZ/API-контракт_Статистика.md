# API-контракт — Статистика (дашборд ↔ бэкенд)

> Эндпоинт-агрегат для дашборда статистики (активные клиенты, регистрации, оплаты, выручка по месяцам).
> Направление: **потребитель — дашборд/фронт**, **провайдер — бэкенд**.
> Принцип: **только агрегаты, без персональных строк (PII)**. Сырые клиенты/платежи наружу не отдаём.
> Статус: СКЕЛЕТ к согласованию. Макет дашборда: `scratchpad/stats-dashboard.html` (демо-данные).

## 1. Общее
- Транспорт: REST/JSON, `GET https://<backend>/api/v1/stats/summary`.
- **Аутентификация — по заголовку, НЕ токеном в URL:**
  ```
  Authorization: Bearer <service_token>
  ```
  Токен не передаём в query-string (утечёт в логи/прокси/историю). Текущий `adm_...` из URL — **ротировать**.
- Только чтение (идемпотентно), кэшируемо (см. §5).
- Таймзона границ месяца — фиксированная (напр. `Europe/Moscow`), указать в ответе (`timezone`).
- Деньги в ответе API — целые **копейки** (`int`), чтобы без float; валюта в `currency`.
- ⚠️ **Единицы хранения в БД `ads`:** суммы в `account_transactions.amount`, `billing_plans.price`, `billing_subscription_costs.cost` хранятся как **рубли × 1000** (не копейки!). Сверено с админкой: Базовый `810000` → 810 ₽; Энтерпрайз `27500000` → 27 500 ₽. То есть **рубли = raw / 1000**, копейки = `raw / 10`. `billing_payments.amount` — уже рубли (double).

## 2. Запрос
`GET /api/v1/stats/summary`

| Параметр | Тип | Обяз. | Описание |
|---|---|---|---|
| `months` | int (1–24) | нет | Число последних месяцев (по умолчанию 9). Взаимоисключающе с `from`/`to`. |
| `from` | `YYYY-MM` | нет | Начало периода (включительно). |
| `to` | `YYYY-MM` | нет | Конец периода (включительно). |
| `project_id` | int | нет | Фильтр по проекту платформы (если мультипроект). Без него — по всему аккаунту. |

Если переданы и `months`, и `from/to` — приоритет у `from/to`; при конфликте — `400`.

## 3. Ответ `200`
```json
{
  "generated_at": "2026-10-21T08:30:00Z",
  "timezone": "Europe/Moscow",
  "currency": "RUB",
  "period": { "from": "2026-02", "to": "2026-10", "months": 9 },
  "months": [
    {
      "month": "2026-02",
      "active_clients": 842,      // активные на конец месяца (int)
      "registrations": 96,        // новые регистрации за месяц (int)
      "payments_count": 51,       // число оплат за месяц (int)
      "revenue": 12240000         // выручка за месяц в КОПЕЙКАХ (int) = 122 400,00 ₽
    }
    // ... по одному объекту на месяц, по возрастанию даты
  ],
  "totals": {
    "registrations": 1080,        // сумма за период
    "payments_count": 612,
    "revenue": 151200000,
    "active_clients_last": 1534,  // активные на конец последнего месяца
    "conversion_reg_to_pay": 0.567 // доля оплат от регистраций за период (0..1), опц. — можно считать на фронте
  }
}
```

### Определения метрик (согласовать с бэкендом)
- **active_clients** — уникальные клиенты с ≥1 целевым действием за месяц (вход/визит/оплата — уточнить критерий «активности»), срез на конец месяца.
- **registrations** — новые аккаунты/клиенты, созданные в этом месяце.
- **payments_count** — успешные оплаты за месяц (без возвратов; возвраты — опц. поле `refunds_count`/`refunds` ниже).
- **revenue** — сумма успешных оплат за месяц, копейки; возвраты вычтены или вынесены — решить при согласовании.

### Опциональные поля (по запросу, добавлять без слома существующих)
`refunds_count`, `refunds` (копейки), `mrr` (копейки), `churn` (0..1), `new_vs_returning` `{new,returning}`, разбивка `by_tariff` `[{tariff, payments_count, revenue}]`.

## 4. Ошибки
| Код | Когда |
|---|---|
| `400` | неверные `months`/`from`/`to`, конфликт параметров |
| `401` | нет/недействителен `Authorization` |
| `403` | токен без доступа к `project_id`/аккаунту |
| `429` | превышен rate-limit |
| `5xx` | ошибка бэкенда |
Тело ошибки: `{ "error": { "code": "bad_request", "message": "..." } }`.

## 5. Кэш, лимиты, безопасность
- Ответ можно кэшировать (агрегаты меняются не чаще раза в час): `Cache-Control: private, max-age=3600`; текущий месяц — короче (напр. 5–15 мин).
- Rate-limit на токен; служебный токен ≠ токен пользователя.
- **Никакого PII** в ответе — только счётчики/суммы. Персональные списки клиентов этим контрактом не отдаются.
- Доступ скоупится по аккаунту/`project_id`.
- CORS — только доверенный домен дашборда.

## 6. Как подключает фронт
Дашборд (`stats-dashboard.html`) заменяет демо-массив на `fetch('/api/v1/stats/summary?months='+N, { headers:{ Authorization:'Bearer '+token }})`; маппинг: `active_clients→active`, `registrations→regs`, `payments_count→pays`, `revenue(коп.)/100→rev`. Токен хранится/проксируется на стороне сервера дашборда (не зашивать в статику).

## 7. Открытые вопросы
- Возвраты: вычитать из `revenue` (`subscription_refund`) или отдавать отдельно.
- Период нормировки MRR для «отзывных» контрактов (см. §9, аномалия 31-дн. cost-строк).
- Нужны ли разбивки (по проекту) в v1.

## 8. Готовые SQL (MariaDB 10.5, БД `ads`) — проверено read-only
> Время в БД UTC → месяц/день приводим к МСК через `DATE_ADD(col, INTERVAL 3 HOUR)`.
> Деньги: `billing_payments.amount` — рубли; `account_transactions.amount`, `billing_plans.price`, `billing_subscription_costs.cost` — **рубли × 1000** (рубли = `raw/1000`; сверено с админкой). Выручку берём из реестра `account_transactions` (карта+счёт), а НЕ из `billing_payments` (только карта).
> В SQL ниже суммы возвращаются «как есть» (×1000) с суффиксом `_m` — **в рубли переводит потребитель делением на 1000** (в копейки для API-ответа — `raw/10`).

**Выручка по месяцам (карта + расчётный счёт):**
```sql
SELECT DATE_FORMAT(DATE_ADD(created_at,INTERVAL 3 HOUR),'%Y-%m') ym,
  SUM(type='refill_from_card')  card_cnt,
  SUM(type='refill_by_invoice') inv_cnt,
  ROUND(SUM(CASE WHEN type='refill_from_card'  THEN amount ELSE 0 END)) card_kop,
  ROUND(SUM(CASE WHEN type='refill_by_invoice' THEN amount ELSE 0 END)) inv_kop
FROM account_transactions
WHERE type IN ('refill_from_card','refill_by_invoice')
GROUP BY ym ORDER BY ym;           -- для дней: DATE(DATE_ADD(created_at,INTERVAL 3 HOUR))
```
**Регистрации по месяцам:**
```sql
SELECT DATE_FORMAT(DATE_ADD(created_at,INTERVAL 3 HOUR),'%Y-%m') ym, COUNT(*) regs
FROM users WHERE created_at IS NOT NULL GROUP BY ym ORDER BY ym;
```
**Активные подписки (вкл. бесплатные) и отток по месяцам:**
```sql
WITH RECURSIVE m(d) AS (
  SELECT DATE '2025-03-01' UNION ALL SELECT d+INTERVAL 1 MONTH FROM m WHERE d < DATE_FORMAT(CURDATE(),'%Y-%m-01'))
SELECT DATE_FORMAT(d,'%Y-%m') ym,
  (SELECT COUNT(DISTINCT user_id) FROM billing_subscriptions
     WHERE is_trial=0 AND started_at<d AND (expired_at IS NULL OR expired_at>=d) AND suppressed_at IS NULL) active_start,
  (SELECT COUNT(*) FROM billing_subscriptions
     WHERE is_trial=0 AND expired_at>=d AND expired_at<d+INTERVAL 1 MONTH) expired_in_month
FROM m ORDER BY ym;               -- churn = expired_in_month / active_start
```
**MRR и активные по тарифам (дедуп cost-строки):**
```sql
SELECT p.type, COUNT(DISTINCT s.id) active_subs, COUNT(DISTINCT s.user_id) active_users,
  ROUND(SUM(cc.cost/GREATEST(DATEDIFF(cc.date_to,cc.date_from),1)*30.44)) mrr_kop
FROM billing_subscriptions s JOIN billing_plans p ON p.id=s.plan_id
LEFT JOIN (SELECT subscription_id,cost,date_from,date_to,
             ROW_NUMBER() OVER(PARTITION BY subscription_id ORDER BY date_from DESC) rn
           FROM billing_subscription_costs WHERE date_from<=UTC_TIMESTAMP() AND date_to>UTC_TIMESTAMP()) cc
  ON cc.subscription_id=s.id AND cc.rn=1
WHERE s.is_trial=0 AND s.started_at<=UTC_TIMESTAMP()
  AND (s.expired_at IS NULL OR s.expired_at>UTC_TIMESTAMP()) AND s.suppressed_at IS NULL
GROUP BY p.type;
```
**Новые vs повторные оплаты (по месяцам):**
```sql
WITH firsts AS (SELECT user_id,MIN(created_at) fr FROM account_transactions
                WHERE type IN ('refill_from_card','refill_by_invoice') GROUP BY user_id)
SELECT DATE_FORMAT(DATE_ADD(t.created_at,INTERVAL 3 HOUR),'%Y-%m') ym,
  ROUND(SUM(CASE WHEN t.created_at=f.fr THEN t.amount ELSE 0 END)) rev_new_kop,
  ROUND(SUM(CASE WHEN t.created_at>f.fr THEN t.amount ELSE 0 END)) rev_ret_kop
FROM account_transactions t JOIN firsts f ON f.user_id=t.user_id
WHERE t.type IN ('refill_from_card','refill_by_invoice') GROUP BY ym ORDER BY ym;
```
**Когорты (регистрация → оплата → активность) и всего платящих:**
```sql
WITH firsts AS (SELECT user_id,MIN(created_at) fr FROM account_transactions
                WHERE type IN ('refill_from_card','refill_by_invoice') GROUP BY user_id),
act AS (SELECT DISTINCT user_id FROM billing_subscriptions
        WHERE is_trial=0 AND started_at<=UTC_TIMESTAMP() AND (expired_at IS NULL OR expired_at>UTC_TIMESTAMP()) AND suppressed_at IS NULL)
SELECT DATE_FORMAT(DATE_ADD(u.created_at,INTERVAL 3 HOUR),'%Y-%m') ym,
  COUNT(*) registered, SUM(f.user_id IS NOT NULL) ever_paid, SUM(a.user_id IS NOT NULL) active_now
FROM users u LEFT JOIN firsts f ON f.user_id=u.id LEFT JOIN act a ON a.user_id=u.id
WHERE u.deleted_at IS NULL GROUP BY ym ORDER BY ym;
-- всего платящих за всё время:
-- SELECT COUNT(DISTINCT user_id) FROM account_transactions WHERE type IN ('refill_from_card','refill_by_invoice');
```

## 9. Нюансы данных (выявлено при сверке)
- **«Активные подписки» включают бесплатные тарифы** (free-виджеты, `billing_plans.price=0`). Для «платящих» — отдельная метрика (см. когорты/`ever_paid`; всего ~483 за всё время).
- **Выручка только из `account_transactions`** типов `refill_from_card`+`refill_by_invoice`. Исключены: `trial_balance`, `elama_auto_refill`, `discount_code_amount`, `subscription_charge` (списания с баланса), `subscription_refund` (возвраты — опционально вычитать).
- **Единицы ×1000 (КРИТИЧНО):** все суммы `account_transactions`/`billing_*` хранятся как рубли×1000. Рубли = `raw/1000`. Ранний расчёт делил на 100 → все деньги были завышены в 10×; исправлено. Сверено 1-в-1 с админкой «Транзакции» (локально; конкретные цифры в git не коммитим).
- **MRR:** 31-дн. cost-строки «отзывных» подписок — это легитимные крупные месячные тарифы (Профи 11 000 ₽, Энтерпрайз 27 500 ₽), НЕ годовые. Годовые идут 365-дн. строками и нормируются к месяцу через `×30.44/дни`. MRR согласуется с кассой ~100–180 тыс/мес.
- **Аномалия ledger:** `2026-06` повторные −340 тыс (отрицательный `refill_by_invoice` — вероятно корректировка/возврат). Проверить происхождение.
