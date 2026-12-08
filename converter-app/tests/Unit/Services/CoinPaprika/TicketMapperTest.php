<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\CoinPaprika;

use app\services\CoinPaprika\TicketMapper;
use Codeception\Test\Unit;
use DateTimeInterface;

final class TicketMapperTest extends Unit
{
    public const SAMPLE = [
        'id' => 'btc-bitcoin',
        'name' => 'Bitcoin',
        'symbol' => ' BTC ',
        'rank' => 1,
        'total_supply' => 19_700_000,
        'max_supply' => 21_000_000,
        'beta_value' => 1.0,
        'first_data_at' => '2010-07-11T00:00:00Z',
        'last_updated' => '2026-12-08T09:00:00Z',
        'quotes' => [],
    ];

    public function testMapsTicker(): void
    {
        $ticket = (new TicketMapper())->map(self::SAMPLE);

        self::assertSame('btc-bitcoin', $ticket->id);
        self::assertSame('BTC', $ticket->symbol, 'symbol должен быть обрезан');
        self::assertSame(1, $ticket->rank);
        self::assertSame(19_700_000, $ticket->totalSupply);
        self::assertInstanceOf(DateTimeInterface::class, $ticket->firstDataAt);
        self::assertInstanceOf(DateTimeInterface::class, $ticket->lastUpdated);
    }

    public function testCastsNumericFieldsFromStrings(): void
    {
        $data = self::SAMPLE;
        $data['rank'] = '3';
        $data['total_supply'] = '19700000';
        $data['max_supply'] = '21000000';
        $data['beta_value'] = '1.5';

        $ticket = (new TicketMapper())->map($data);

        self::assertSame(3, $ticket->rank);
        self::assertSame(19_700_000, $ticket->totalSupply);
        self::assertSame(21_000_000, $ticket->maxSupply);
        self::assertSame(1.5, $ticket->betaValue);
    }

    public function testMissingRequiredKeyThrows(): void
    {
        $data = self::SAMPLE;
        unset($data['id']);

        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('id');

        (new TicketMapper())->map($data);
    }
}
