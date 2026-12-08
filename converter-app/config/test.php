<?php

declare(strict_types=1);

/**
 * Конфигурация для всех типов тестов.
 * Строится поверх web.php: в тестах работает то же приложение, что и в проде,
 * отличия — только в подменах ниже (dev/test — никаких внешних хождений).
 */
$base = require __DIR__ . '/web.php';

$config = array_replace_recursive($base, [
    'id' => 'basic-tests',
    'language' => 'en-US',
    'components' => [
        'db' => require __DIR__ . '/test_db.php',
        // кэш в памяти: Redis в тестах не участвует
        'cache' => ['class' => \yii\caching\ArrayCache::class],
        // Redis оставлен для _health, но в изолированной базе
        'redis' => [
            'database' => 15,
        ],
        'assetManager' => [
            'basePath' => __DIR__ . '/../web/assets',
        ],
        'request' => [
            'enableCsrfValidation' => false,
        ],
    ],
]);

// Подмена внешнего API: тесты детерминированы и не ходят в сеть
$config['container']['definitions'][\app\services\CoinPaprika\CoinPaprikaServiceInterface::class] =
    \app\tests\Support\FakeCoinPaprikaService::class;

// MailerBootstrap добавляется ПОверх bootstrap из web.php (там уже есть 'log')
$config['bootstrap'][] = \app\tests\Support\MailerBootstrap::class;

return $config;
