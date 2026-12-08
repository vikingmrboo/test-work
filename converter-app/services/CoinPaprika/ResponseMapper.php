<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use app\services\ApiClient\MapperInterface;
use ArrayIterator;

class ResponseMapper implements MapperInterface
{


    public function __construct(
        private readonly TicketMapper $ticketMapper,
        private readonly QuoteMapper $quoteMapper
    )
    {
    }

    public function map(array $data): ArrayIterator
    {
        $result = [];

        foreach ($data as $item) {
            $item['quotes'] = array_map($this->quoteMapper->map(...), $item['quotes']);
            $ticket = $this->ticketMapper->map($item);
            $result[$ticket->symbol] = $ticket;
        }

        uasort(
            $result, 
            static fn (TicketModel $a, TicketModel $b): int => self::priceOf($a) <=> self::priceOf($b)
        );

        return new ArrayIterator($result);
    }

    private static function priceOf(TicketModel $t): float {
        return isset($t->quotes['USD']) ? $t->quotes['USD']->price : PHP_FLOAT_MAX;
    }
}
