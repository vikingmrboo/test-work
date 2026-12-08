<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use app\services\ApiClient\ApiClientInterface;
use ArrayIterator;

class CoinPaprikaService implements CoinPaprikaServiceInterface
{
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

}