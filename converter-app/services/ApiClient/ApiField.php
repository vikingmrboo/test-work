<?php

declare(strict_types=1);

namespace app\services\ApiClient;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final class ApiField
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $cast = null,
    ) {}
}