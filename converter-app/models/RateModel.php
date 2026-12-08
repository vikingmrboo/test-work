<?php

declare(strict_types=1);

namespace app\models;

readonly class RateModel
{
    public function __construct(
        public string $name,
        public float $rate
    )
    {
    }
}