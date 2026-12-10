<?php
/**
 * Пример конфига. Скопировать в config.php и заполнить.
 * config.php НЕ коммитить в публичные репозитории.
 */
return array(
    // DeepSeek
    'DEEPSEEK_API_KEY' => 'sk-xxxxxxxxxxxxxxxxxxxxxxxx',

    // Домен приложения (для CORS и ссылок)
    'APP_DOMAIN' => 'seo-audit-ai.ru',

    // Лимиты аудитов по тарифам (кол-во в период)
    'LIMITS' => array(
        'free'   => array('per_day' => 1,  'ai_fix' => false, 'pdf' => false),
        'pro'    => array('per_month' => 30,  'ai_fix' => true, 'pdf' => true),
        'agency' => array('per_month' => 200, 'ai_fix' => true, 'pdf' => true),
    ),

    // Приём лида «устраните за нас» → входящий вебхук Bitrix24 (imtera)
    // Создаётся в Б24: Разработчикам → Входящий вебхук, права CRM (crm). URL оканчивается на crm.lead.add.json
    'B24_LEAD_WEBHOOK'  => 'https://your-portal.bitrix24.ru/rest/1/xxxxxxxx/crm.lead.add.json',
    // Необязательно: id ответственного сотрудника Б24 за лиды лендинга (иначе — по правилам Б24)
    'B24_LEAD_ASSIGNED' => null,
    // Этап воронки лидов для аудитов (SEO/GEO). STATUS_ID из crm.status.list (ENTITY_ID=STATUS).
    // Если пусто — в коде используется этап «Аудит» (UC_VC74PA).
    'B24_AUDIT_STATUS_ID' => 'UC_VC74PA',

    // Биллинг-хаб (см. project_billing_hub): подключается на этапе монетизации.
    // Приложение в общем пуле аккаунта host1888853 (там же billing/reviews/invoices),
    // поэтому доступ к БД биллинга напрямую есть → режим 'hub' (как у reviews).
    // Права читаются прямо из host1888853_billing, платежи — через шлюз (HMAC).
    // При выносе на отдельный VDS переключить на 'api' (чтение прав по HTTP).
    'BILLING_MODE'        => 'hub',
    'BILLING_APP'         => 'seo',
    'BILLING_HUB_URL'     => 'https://billing.mail-daily.ru',
    'BILLING_HMAC_SECRET' => '',

    // БД приложения (аккаунты ЛК, история аудитов) — MySQL 8.0, utf8mb4
    'DB_HOST' => 'localhost',
    'DB_NAME' => 'host1888853_seo',
    'DB_USER' => 'host1888853_seo',
    'DB_PASS' => '',

    // Секрет между фронтом ЛК и API аудита (чтобы аудит нельзя было дёргать в обход лимитов)
    'INTERNAL_TOKEN' => 'change-me-long-random',

    // Токен-гвард крон-скриптов (cron/*.php?token=...)
    'INSTALL_TOKEN' => 'setup-xxxxxxxx',

    // Отдельный токен для админки/отчётов (admin/stats.php, api/site_report.php).
    // Разведён с INSTALL_TOKEN, чтобы утечка крон-URL не открывала админку с лидами.
    // Если пусто - используется INSTALL_TOKEN (фолбэк на период перехода).
    'ADMIN_TOKEN' => 'admin-xxxxxxxx',

    // Яндекс OAuth (одно приложение «AI DailyGrow» на Метрику/Вебмастер/Директ)
    // Для Директа в приложении включить scope direct:api. Redirect строго на callback.php.
    'YANDEX_CLIENT_ID'     => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    'YANDEX_CLIENT_SECRET' => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    'YANDEX_REDIRECT_URI'  => 'https://seo-audit-ai.ru/api/yandex/callback.php',

    // Яндекс.Директ: true — песочница (api-sandbox), false — боевой API
    'DIRECT_SANDBOX' => false,

    // Wordstat / Search API — сервисный аккаунт Yandex Cloud
    'WORDSTAT_API_KEY'  => 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    'WORDSTAT_FOLDER_ID'=> 'xxxxxxxxxxxxxxxxxxxx',

    // Telegram-бот (Login Widget + уведомления)
    'TELEGRAM_BOT_TOKEN' => '0000000000:xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',

    // Тестовый режим без лимитов аудитов — ОБЯЗАТЕЛЬНО снять (false) перед публичным запуском
    'TESTING_NO_LIMIT' => false,

    // Белый лейбл для выгрузки клиентской презентации аудита сайта (api/site_report.php).
    // Имя агентства и подпись в подвале. Можно оставить дефолт сервиса.
    'REPORT_BRAND_NAME'    => 'AI SEO Аудит',
    'REPORT_BRAND_TAGLINE' => 'seo-audit-ai.ru',
);
