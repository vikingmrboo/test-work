<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use app\services\ApiClient\ApiClientInterface;
use ArrayIterator;

class CoinPaprikaService implements CoinPaprikaServiceInterface
{
    private const COMMISSION = 0.02;

    public function __construct(
        private readonly ApiClientInterface $client,
        private readonly ResponseMapper $responseMapper,
    )
    {
    }

    public function getTickets(): ArrayIterator
    {   
        return $this->client->sendRequest(
            'get', 
            '/v1/tickers', 
            $this->responseMapper
        );
    }

    public static function effectiveRate(string $currencyFrom, float $price): float
    {
        $marketRate = $currencyFrom === 'USD' ? 1 / $price : $price;

        return $marketRate * (1 - self::COMMISSION);
    }

    public static function roundFor(string $currencyTo, float $value): float
    {
        return $currencyTo === 'USD'
            ? round($value, 2)
            : round($value, 10);
    }
}