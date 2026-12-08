<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use DateTimeInterface;

readonly class TicketModel
{
    public function __construct(
        public string $id,
        public string $name,
        public string $symbol,
        public int $rank,
        public int $totalSupply,
        public int $maxSupply,
        public float $betaValue,
        public DateTimeInterface $firstDataAt,
        public DateTimeInterface $lastUpdated,

        /**
         * @param array<string, QuoteModel>
         */
        public array $quotes
    )
    {
    }
}