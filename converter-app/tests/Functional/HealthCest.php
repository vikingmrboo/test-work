<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\tests\Support\FunctionalTester;

final class HealthCest
{
    /**
     * Нужны поднятые контейнеры mysql и redis из docker-compose:
     * проверка Redis идёт в тестовую базу 15, БД — в test_db.
     */
    public function healthReturnsOkWithAllChecksPassed(FunctionalTester $I): void
    {
        $I->sendGet('/_health');

        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();

        $body = json_decode($I->grabResponse(), true);
        self::assertSame('ok', $body['status'] ?? null);
        self::assertTrue($body['checks']['redis'] ?? null);
        self::assertTrue($body['checks']['database'] ?? null);
    }
}
