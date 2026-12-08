<?php

declare(strict_types=1);

namespace app\services\CoinPaprika;

use ArrayIterator;

interface CoinPaprikaServiceInterface
{
    function getTickets(): ArrayIterator;
}