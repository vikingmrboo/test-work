<?php

declare(strict_types=1);

namespace app\services\ApiClient;

class ClientConfiguration
{
    public function __construct(
        public readonly string $baseUrl,
        public readonly int $cacheTtl = 1800,
        public readonly int $requestTimeout = 5
    )
    {}
}