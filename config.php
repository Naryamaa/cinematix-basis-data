<?php
$localConfig = is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];

function env_value(string $key, array $local, string $default = ''): string
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    return (string) ($local[$key] ?? $default);
}

define('IS_VERCEL', getenv('VERCEL') !== false);
define('DATABASE_URL', env_value('DATABASE_URL', $localConfig));
define('APP_SECRET', env_value('APP_SECRET', $localConfig, IS_VERCEL ? '' : 'dev-secret-hanya-untuk-lokal'));
define('ADMIN_PASSWORD', env_value('ADMIN_PASSWORD', $localConfig, IS_VERCEL ? '' : 'admin123'));
define('DEBUG', env_value('DEBUG', $localConfig, IS_VERCEL ? '0' : '1') === '1');

define('MAX_SEATS_PER_BOOKING', 6);

unset($localConfig);
