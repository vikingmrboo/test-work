<?php

declare(strict_types=1);

namespace app\services\ApiClient;

use yii\base\InvalidConfigException;
use yii\caching\CacheInterface;
use yii\httpclient\Client;
use yii\httpclient\Request;

class ApiClient implements ApiClientInterface
{
    public function __construct(
        private readonly ClientConfiguration $config,
        private readonly Client $client,
        private readonly CacheInterface $cache
    )
    {
    }

    public function sendRequest(string $method, string $url, MapperInterface $mapper)
    {        
        return $this->cache->getOrSet("{$method}_{$url}", function() use ($method, $url, $mapper) {
            $response = $this->createRequest($method, $url)
                ->send();

            if (!$response->isOk) {
                throw new InvalidConfigException("Failed to fetch tickets: {$response->statusCode}");
            }

            $response->setFormat(Client::FORMAT_JSON);

            return $mapper->map($response->getData());
        }, $this->config->cacheTtl);

        // TODO делать ли permanentTtl чтобы при живом кэше на 10 дней перезапрашивать свежие данные если старше cacheTtl?
    }

    
    private function createRequest(string $method, string $url): Request
    {
        return $this->client->createRequest()
            ->setMethod($method)
            ->setOptions(['timeout' => $this->config->requestTimeout])
            ->setUrl("{$this->config->baseUrl}{$url}");
    }
}