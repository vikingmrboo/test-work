<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\CoinPaprika;

use app\services\CoinPaprika\QuoteMapper;
use Codeception\Test\Unit;
use DateTimeInterface;

final class QuoteMapperTest extends Unit
{
    public const SAMPLE = [
        'price' => 50000.0,
        'volume_24h' => 30_000_000_000.0,
        'volume_24h_change_24h' => 1.5,
        'market_cap' => 990_000_000_000,
        'market_cap_change_24h' => 2.0,
        'percent_change_15m' => 0.1,
        'percent_change_30m' => 0.2,
        'percent_change_1h' => 0.3,
        'percent_change_6h' => 0.4,
        'percent_change_12h' => 0.5,
        'percent_change_24h' => 1.0,
        'percent_change_7d' => 2.0,
        'percent_change_30d' => 3.0,
        'percent_change_1y' => 10.0,
        'ath_price' => 69000.0,
        'ath_date' => '2021-04-13T00:00:00Z',
        'percent_from_price_ath' => -15.0,
    ];

    public function testMapsQuote(): void
    {
        $quote = (new QuoteMapper())->map(self::SAMPLE);

        self::assertSame(50000.0, $quote->price);
        self::assertSame(990_000_000_000, $quote->marketCap);
        self::assertInstanceOf(DateTimeInterface::class, $quote->athDate);
    }

    /**
     * Регрессия: раньше `(float)$data['price'] ?? throw` вычислял каст ДО `??`,
     * и отсутствующий ключ давал warning + тихий 0.0 вместо исключения.
     */
    public function testMissingPriceThrowsInsteadOfSilentZero(): void
    {
        $data = self::SAMPLE;
        unset($data['price']);

        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('price');

        (new QuoteMapper())->map($data);
    }

    public function testMissingAthDateThrows(): void
    {
        $data = self::SAMPLE;
        unset($data['ath_date']);

        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('ath_date');

        (new QuoteMapper())->map($data);
    }
}
