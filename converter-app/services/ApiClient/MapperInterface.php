<?php

declare(strict_types=1);

namespace app\services\ApiClient;

interface MapperInterface
{
    function map(array $data): object;
}