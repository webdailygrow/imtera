<?php
declare(strict_types=1);
// Dedicated entry point for schedulers accepting a PHP file without arguments.
if(PHP_SAPI!=='cli')exit(1);
require_once __DIR__.'/reminders.php';
processNotifications(db(),true);
touch(__DIR__.'/reminders-cron.last');

require_once __DIR__.'/www/api/tg_events.php';
try {
    groupRefresh(db(),'tg_api');
    touch(__DIR__.'/group-refresh.last');
} catch(Throwable $e) {
    error_log('Telegram group refresh failed');
}
// The poller also uses an exclusive lock when launched by a separate cron job.
if(groupQuery(db(),'SELECT 1 FROM mini_groups LIMIT 1')->fetchColumn()
    || groupQuery(db(),'SELECT 1 FROM mini_group_links WHERE expires>? LIMIT 1',[time()])->fetchColumn()){
    require __DIR__.'/poll.php';
}
