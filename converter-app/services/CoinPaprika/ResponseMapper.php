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

    public function map(array &$data): ArrayIterator
    {
        $result = [];

        foreach($data as $item) { //да да, все изолированно :)
            $item['quotes'] = array_map([$this->quoteMapper, 'map'], $item['quotes']);
            $ticket = $this->ticketMapper->map($item); // для читаемости
            $result[$ticket->symbol] = $ticket;
        }

        return new ArrayIterator($result); // контекст обработки грохается по выходу, память освобождается, результат входной и выходной массив. Плюс деструктор объекта, за жизненным циклом следит движек пыхи. По этому обертка в ArrayIterator вместо обычного array[] который не уберется до завершения контекста

    }
}