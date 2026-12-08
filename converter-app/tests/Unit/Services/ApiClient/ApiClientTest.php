<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\ApiClient;

use app\services\ApiClient\ApiClient;
use app\services\ApiClient\ClientConfiguration;
use app\services\ApiClient\MapperInterface;
use ArrayObject;
use Codeception\Test\Unit;
use yii\base\InvalidConfigException;
use yii\caching\ArrayCache;
use yii\httpclient\Client;
use yii\httpclient\Request;
use yii\httpclient\Response;
use yii\httpclient\TransportInterface;

final class StubTransport implements TransportInterface
{
    /** @var list<array{code: int, data: array}> */
    public array $queue = [];
    public int $requests = 0;
    public ?Request $lastRequest = null;

    public function send(Request $request): Response
    {
        $this->requests++;
        $this->lastRequest = $request;

        if ($this->queue === []) {
            self::fail('Внешний запрос не ожидался: его должен был закрыть кэш');
        }

        $payload = array_shift($this->queue);

        $response = new Response();
        $response->setHeaders([
            'http-code' => $payload['code'],
            'content-type' => 'application/json',
        ]);
        $response->setContent(json_encode($payload['data'], JSON_THROW_ON_ERROR));

        return $response;
    }

    public function batchSend(array $requests): array
    {
        return array_map(fn (Request $request) => $this->send($request), $requests);
    }
}

final class PassThroughMapper implements MapperInterface
{
    public function map(array $data): object
    {
        return new ArrayObject($data);
    }
}

final class ApiClientTest extends Unit
{
    private StubTransport $transport;
    private ApiClient $client;

    protected function _before(): void
    {
        $this->transport = new StubTransport();
        $http = new Client();
        $http->setTransport($this->transport);

        $this->client = new ApiClient(
            new ClientConfiguration('https://api.coinpaprika.com', 300, 5),
            $http,
            new ArrayCache(),
        );
    }

    public function testReturnsMappedData(): void
    {
        $this->transport->queue[] = ['code' => 200, 'data' => ['key' => 'value']];

        $result = $this->client->sendRequest('get', '/v1/tickers', new PassThroughMapper());

        self::assertInstanceOf(ArrayObject::class, $result);
        self::assertSame(['key' => 'value'], $result->getArrayCopy());
    }

    public function testSecondCallServedFromCache(): void
    {
        $this->transport->queue[] = ['code' => 200, 'data' => ['key' => 'value']];

        $this->client->sendRequest('get', '/v1/tickers', new PassThroughMapper());
        $this->client->sendRequest('get', '/v1/tickers', new PassThroughMapper());

        self::assertSame(1, $this->transport->requests, 'Повторный запрос не должен ходить наружу');
    }

    public function testCacheIsSeparatedByUri(): void
    {
        $this->transport->queue[] = ['code' => 200, 'data' => ['first' => true]];
        $this->transport->queue[] = ['code' => 200, 'data' => ['second' => true]];

        $first = $this->client->sendRequest('get', '/v1/tickers', new PassThroughMapper());
        $second = $this->client->sendRequest('get', '/v1/other', new PassThroughMapper());

        self::assertSame(2, $this->transport->requests, 'Разные URL не должны попадать в один кэш');
        self::assertSame(['first' => true], $first->getArrayCopy());
        self::assertSame(['second' => true], $second->getArrayCopy());
    }

    public function testNonOkResponseThrows(): void
    {
        $this->transport->queue[] = ['code' => 404, 'data' => ['error' => 'not found']];

        self::expectException(InvalidConfigException::class);
        self::expectExceptionMessage('404');

        $this->client->sendRequest('get', '/v1/unknown', new PassThroughMapper());
    }

    public function testRequestUsesBaseUrlMethodAndTimeout(): void
    {
        $this->transport->queue[] = ['code' => 200, 'data' => []];

        $this->client->sendRequest('get', '/v1/tickers', new PassThroughMapper());

        self::assertSame('GET', $this->transport->lastRequest->getMethod());
        self::assertSame('https://api.coinpaprika.com/v1/tickers', $this->transport->lastRequest->getUrl());
        self::assertSame(5, $this->transport->lastRequest->getOptions()['timeout']);
    }
}
