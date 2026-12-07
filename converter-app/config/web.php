<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$redis = require __DIR__ . '/redis.php';

$config = [
    'id' => 'basic',
    'name' => 'Apllcation title',
    'basePath' => dirname(__DIR__),
    'on beforeRequest' => function ($event) {
        $pathInfo = \Yii::$app->request->pathInfo;

        if ($pathInfo === 'api' || str_starts_with($pathInfo, 'api/')) {
            \Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;
        }
    },
    'bootstrap' => ['log'],
    'container' => [
        'singletons' => [
            \yii\caching\CacheInterface::class => static fn () => \Yii::$app->cache,
            \yii\mail\MailerInterface::class => [
                'class' => \yii\symfonymailer\Mailer::class,
                'useFileTransport' => true,
                'viewPath' => '@app/mail',
            ],
            'coinPaprikaConfiguration' => [
                'class' => \app\services\ApiClient\ClientConfiguration::class,
                '__construct()' => ['baseUrl' => $params['coinPaprika']['baseUrl']],
            ],
            'coinPaprikaClient' => [
                '__class' => \app\services\ApiClient\ApiClient::class,
                '__construct()' => [
                    'config' => \yii\di\Instance::of('coinPaprikaConfiguration'),
                ],
            ],
        ],
        'definitions' => [
            \app\services\CoinPaprika\CoinPaprikaServiceInterface::class => [
                '__class' => \app\services\CoinPaprika\CoinPaprikaService::class,
                '__construct()' => [
                    'client' => \yii\di\Instance::of('coinPaprikaClient'),
                ],
            ],
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'httpClient' => [
            'class' => 'yii\httpclient\Client',
            'defaultOptions' => [
                'headers' => [
                    'User-Agent' => 'TestWorkApp/1.0',
                ],
            ],
        ],
        'request' => [
            'cookieValidationKey' => 'QLDJ3-Svi6nEzPGHO-bsGEG2xwjL28Uj',
        ],
        'cache' => [
            'class' => \yii\redis\Cache::class,
        ],
        'user' => [
            'identityClass' => \app\models\User::class,
            'enableAutoLogin' => true,
        ],
        'apiUser' => [
            'class' => 'yii\web\User',
            'identityClass' => 'app\models\User',
            'enableSession' => false,   // никаких сессий
            'loginUrl' => null,         // не редиректить на логин при 401
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => \yii\mail\MailerInterface::class,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
        'redis' => $redis,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                'GET /' => 'site/index',
                'GET /about' => 'site/about',
                'login' => 'site/login',
                'POST /logout' => 'site/logout',
                'GET _health' => 'health/index',
                'api/v1' => 'api/dispatch',
                'api/v1/token' => 'api/token',
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1', '172.16.0.0/12'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['components']['log']['targets'] = [
        [
            'class' => \yii\log\FileTarget::class,
            'levels' => ['error', 'warning', 'info', 'trace', 'profile'],
        ],
    ];
    $config['modules']['gii'] = [
        'class' => \yii\gii\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1', '172.16.0.0/12'],
    ];
}

return $config;
