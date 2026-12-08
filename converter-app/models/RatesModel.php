<?php

declare(strict_types=1);

namespace app\models;

class RatesModel
{
    public function __construct(
        public readonly string $status,
        public readonly int $code,
        public readonly array $data
    )
    {
    }
}