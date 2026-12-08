<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use DateTimeInterface;

readonly class QuoteModel
{
    public function __construct(
        public float $price,
        public float $volume24h,
        public float $volume24HChange24h,
        public int $marketCap,
        public float $marketCapChange24h,
        public float $percentChange15m,
        public float $percentChange30m,
        public float $percentChange1h,
        public float $percentChange6h,
        public float $percentChange12h,
        public float $percentChange24h,
        public float $percentChange7d,
        public float $percentChange30d,
        public float $percentChange1y,
        public float $athPrice,
        public DateTimeInterface $athDate,
        public float $percentFromPriceAth
    )
    {
    }
}