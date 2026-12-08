<?php

return [
    'class' => \yii\redis\Connection::class,
    'hostname' => getenv('REDIS_HOST') ?: 'localhost',
    'port' => (int)(getenv('REDIS_PORT') ?: 6379),
    'database' => 0,
];