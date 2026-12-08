<?php

declare(strict_types=1);

namespace app\tests\Unit\Models;

use app\models\RateModel;
use app\models\ResponseModel;
use ArrayIterator;
use Codeception\Test\Unit;
use yii\helpers\Json;

final class ResponseModelTest extends Unit
{
    /**
     * Сериализация конверта — то, что видит фронт: data разворачивается
     * из итератора в объект с ключами-символами.
     */
    public function testEnvelopeSerializesStatusCodeAndData(): void
    {
        $model = new ResponseModel('success', 200, new ArrayIterator([
            'BTC' => new RateModel('Bitcoin', 49000.0),
            'ETH' => new RateModel('Ethereum', 2940.0),
        ]));

        $body = json_decode(Json::encode($model), true);

        self::assertSame('success', $body['status']);
        self::assertSame(200, $body['code']);
        self::assertSame(['BTC', 'ETH'], array_keys($body['data']), 'ключи data — символы валют');
        self::assertSame('Bitcoin', $body['data']['BTC']['name']);
        self::assertSame(49000.0, $body['data']['BTC']['rate']);
    }

    public function testEmptyIteratorStaysEmptyObject(): void
    {
        $model = new ResponseModel('success', 200, new ArrayIterator());

        $body = json_decode(Json::encode($model), true);

        self::assertSame('success', $body['status']);
        self::assertSame([], $body['data']);
    }
}
