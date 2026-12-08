<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\CoinPaprika;

use app\services\ApiClient\ApiClientInterface;
use app\services\ApiClient\MapperInterface;
use app\services\CoinPaprika\CoinPaprikaService;
use app\services\CoinPaprika\QuoteMapper;
use app\services\CoinPaprika\TicketMapper;
use app\services\CoinPaprika\TicketModel;
use ArrayIterator;
use Codeception\Test\Unit;

final class RecordingApiClient implements ApiClientInterface
{
    public array $calls = [];
    public array $payload = [];

    public function sendRequest(string $method, string $url, MapperInterface $mapper)
    {
        $this->calls[] = [$method, $url];

        return $mapper->map($this->payload);
    }
}

final class CoinPaprikaServiceTest extends Unit
{
    public function testGetTicketsRequestsTickersEndpoint(): void
    {
        $api = new RecordingApiClient();
        $api->payload = [[
            'id' => 'btc-bitcoin',
            'name' => 'Bitcoin',
            'symbol' => 'BTC',
            'rank' => 1,
            'total_supply' => 19_700_000,
            'max_supply' => 21_000_000,
            'beta_value' => 1.0,
            'first_data_at' => '2010-07-11T00:00:00Z',
            'last_updated' => '2026-12-08T09:00:00Z',
            'quotes' => ['USD' => QuoteMapperTest::SAMPLE],
        ]];

        $service = new CoinPaprikaService(
            $api,
            new \app\services\CoinPaprika\ResponseMapper(new TicketMapper(), new QuoteMapper()),
        );

        $result = $service->getTickets();

        self::assertSame([['get', '/v1/tickers']], $api->calls);
        self::assertInstanceOf(ArrayIterator::class, $result);
        self::assertSame(['BTC'], array_keys(iterator_to_array($result)));
        self::assertInstanceOf(TicketModel::class, $result['BTC']);
        self::assertSame(50000.0, $result['BTC']->quotes['USD']->price);
    }
}
