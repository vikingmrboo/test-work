<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use app\services\ApiClient\MapperInterface;
use DateTimeImmutable;

class TicketMapper implements MapperInterface
{
    public function map(array $data): TicketModel
    {
        return new TicketModel(
            $data['id'] ?? throw new \InvalidArgumentException('id required'),
            $data['name'] ?? throw new \InvalidArgumentException('name required'),
            trim($data['symbol'] ?? throw new \InvalidArgumentException('symbol required')),
            (int)($data['rank'] ?? throw new \InvalidArgumentException('rank required')),
            (int)($data['total_supply'] ?? throw new \InvalidArgumentException('total_supply required')),
            (int)($data['max_supply'] ?? throw new \InvalidArgumentException('max_supply required')),
            (float)($data['beta_value'] ?? throw new \InvalidArgumentException('beta_value required')),
            new DateTimeImmutable(
                $data['first_data_at'] ?? throw new \InvalidArgumentException('first_data_at required')
            ),
            new DateTimeImmutable(
                $data['last_updated'] ?? throw new \InvalidArgumentException('last_updated required')
            ),
            $data['quotes'] ?? throw new \InvalidArgumentException('quotes required'),
        );
    }
}
