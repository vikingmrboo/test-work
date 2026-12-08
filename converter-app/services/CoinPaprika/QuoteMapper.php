<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use app\services\ApiClient\MapperInterface;
use DateTimeImmutable;

class QuoteMapper implements MapperInterface
{
    /**
     * Важно: каст оборачивает выражение вместе с `??`,
     * иначе (float)$data['price'] ?? throw вычисляет каст ДО `??`
     * и на отсутствующем ключе даёт warning + тихий 0.0 вместо исключения.
     */
    public function map(array $data): QuoteModel
    {
        return new QuoteModel(
            (float)($data['price'] ?? throw new \InvalidArgumentException('price required')),
            (float)($data['volume_24h'] ?? throw new \InvalidArgumentException('volume_24h required')),
            (float)($data['volume_24h_change_24h'] ?? throw new \InvalidArgumentException('volume_24h_change_24h required')),
            (int)($data['market_cap'] ?? throw new \InvalidArgumentException('market_cap required')),
            (float)($data['market_cap_change_24h'] ?? throw new \InvalidArgumentException('market_cap_change_24h required')),
            (float)($data['percent_change_15m'] ?? throw new \InvalidArgumentException('percent_change_15m required')),
            (float)($data['percent_change_30m'] ?? throw new \InvalidArgumentException('percent_change_30m required')),
            (float)($data['percent_change_1h'] ?? throw new \InvalidArgumentException('percent_change_1h required')),
            (float)($data['percent_change_6h'] ?? throw new \InvalidArgumentException('percent_change_6h required')),
            (float)($data['percent_change_12h'] ?? throw new \InvalidArgumentException('percent_change_12h required')),
            (float)($data['percent_change_24h'] ?? throw new \InvalidArgumentException('percent_change_24h required')),
            (float)($data['percent_change_7d'] ?? throw new \InvalidArgumentException('percent_change_7d required')),
            (float)($data['percent_change_30d'] ?? throw new \InvalidArgumentException('percent_change_30d required')),
            (float)($data['percent_change_1y'] ?? throw new \InvalidArgumentException('percent_change_1y required')),
            (float)($data['ath_price'] ?? throw new \InvalidArgumentException('ath_price required')),
            new DateTimeImmutable($data['ath_date'] ?? throw new \InvalidArgumentException('ath_date required')),
            (float)($data['percent_from_price_ath'] ?? throw new \InvalidArgumentException('percent_from_price_ath required')),
        );
    }
}
