<?php

declare(strict_types=1);

namespace app\services\ApiClient;

interface ApiClientInterface
{
    function sendRequest(string $method, string $url, MapperInterface $mapper);
}