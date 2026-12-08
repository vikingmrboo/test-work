<?php

declare(strict_types=1);

namespace app\models;

class ResponseModel
{
    public function __construct(
        public readonly string $status,
        public readonly int $code,
        public readonly object $data
    )
    {
    }
}