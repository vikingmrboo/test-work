<?php

declare(strict_types=1);

namespace app\tests\Support;

use app\services\CoinPaprika\CoinPaprikaServiceInterface;
use app\services\CoinPaprika\QuoteModel;
use app\services\CoinPaprika\TicketModel;
use ArrayIterator;
use DateTimeImmutable;

/**
 * Детерминированная подмена внешнего API: цены фиксированы, сети нет.
 */
final class FakeCoinPaprikaService implements CoinPaprikaServiceInterface
{
    public function getTickets(): ArrayIterator
    {
        $quote = static fn (float $price): QuoteModel => new QuoteModel(
            $price,
            30_000_000_000.0,
            1.5,
            990_000_000_000,
            2.0,
            0.1,
            0.2,
            0.3,
            0.4,
            0.5,
            1.0,
            2.0,
            3.0,
            10.0,
            69_000.0,
            new DateTimeImmutable('2021-04-13T00:00:00+00:00'),
            -15.0,
        );

        return new ArrayIterator([
            'BTC' => new TicketModel(
                'btc-bitcoin',
                'Bitcoin',
                'BTC',
                1,
                19_700_000,
                21_000_000,
                1.0,
                new DateTimeImmutable('2010-07-11T00:00:00+00:00'),
                new DateTimeImmutable('2026-12-08T09:00:00+00:00'),
                ['USD' => $quote(50_000.0)],
            ),
            'ETH' => new TicketModel(
                'eth-ethereum',
                'Ethereum',
                'ETH',
                2,
                120_000_000,
                0,
                1.2,
                new DateTimeImmutable('2015-08-07T00:00:00+00:00'),
                new DateTimeImmutable('2026-12-08T09:00:00+00:00'),
                ['USD' => $quote(3_000.0)],
            ),
        ]);
    }
}
