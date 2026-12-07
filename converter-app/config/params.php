<?php

return [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'coinPaprika' => [
        'baseUrl' => getenv('COIN_PAPRIKA_BASE_URL') ?: 'https://api.coinpaprika.com'
    ]
];
