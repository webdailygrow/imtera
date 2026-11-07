<?php
declare(strict_types=1);

function push_config(): array
{
    static $config = null;
    if ($config !== null) return $config;
    $path = __DIR__ . '/push_config.php';
    if (!is_file($path)) $path = __DIR__ . '/push_config.sample.php';
    $config = require $path;
    return $config;
}

function push_storage_path(): string
{
    return (string) push_config()['storage_file'];
}

function push_log_path(): string
{
    return (string) push_config()['log_file'];
}

function ensure_push_storage(): void
{
    $file = push_storage_path();
    $dir = dirname($file);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!is_file($file)) file_put_contents($file, json_encode([], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    $logDir = dirname(push_log_path());
    if (!is_dir($logDir)) mkdir($logDir, 0775, true);
    if (!is_file(push_log_path())) file_put_contents(push_log_path(), '');
}

function push_log(string $message): void
{
    ensure_push_storage();
    file_put_contents(push_log_path(), '['.gmdate('c').'] '.$message.PHP_EOL, FILE_APPEND);
}

function load_push_subscriptions(): array
{
    ensure_push_storage();
    $data = json_decode((string) file_get_contents(push_storage_path()), true);
    return is_array($data) ? $data : [];
}

function save_push_subscriptions(array $subscriptions): void
{
    ensure_push_storage();
    file_put_contents(push_storage_path(), json_encode(array_values($subscriptions), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function upsert_push_subscription(array $subscription, ?string $userAgent = null): void
{
    $items = load_push_subscriptions();
    $endpoint = (string)($subscription['endpoint'] ?? '');
    if ($endpoint === '') return;
    $found = false;
    foreach ($items as &$item) {
        if (($item['endpoint'] ?? '') === $endpoint) {
            $item['keys'] = $subscription['keys'] ?? [];
            $item['expirationTime'] = $subscription['expirationTime'] ?? null;
            $item['updated_at'] = gmdate('c');
            $item['user_agent'] = $userAgent;
            $found = true;
            break;
        }
    }
    unset($item);
    if (!$found) {
        $items[] = [
            'endpoint' => $endpoint,
            'keys' => $subscription['keys'] ?? [],
            'expirationTime' => $subscription['expirationTime'] ?? null,
            'created_at' => gmdate('c'),
            'updated_at' => gmdate('c'),
            'user_agent' => $userAgent,
        ];
    }
    save_push_subscriptions($items);
}

function remove_push_subscription_by_endpoint(string $endpoint): void
{
    $items = array_values(array_filter(load_push_subscriptions(), static fn(array $item): bool => ($item['endpoint'] ?? '') !== $endpoint));
    save_push_subscriptions($items);
}

function push_subscriptions_count(): int
{
    return count(load_push_subscriptions());
}
