<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\tests\Support\FunctionalTester;

final class ApiTicketsCest
{
    private const VALID_TOKEN = '100-token';

    public function ticketsWithoutTokenReturns401(FunctionalTester $I): void
    {
        $I->sendGet('/api/v1', ['method' => 'tickets']);

        $I->seeResponseCodeIs(401);
        $I->seeResponseIsJson();
    }

    public function ticketsWithInvalidTokenReturns401(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer not-a-real-token');
        $I->sendGet('/api/v1', ['method' => 'tickets']);

        $I->seeResponseCodeIs(401);
    }

    public function ticketsWithValidTokenReturnsEnvelope(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', ['method' => 'tickets']);

        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();

        $body = json_decode($I->grabResponse(), true);

        self::assertSame('success', $body['status'] ?? null);
        self::assertSame(200, $body['code'] ?? null);

        // Фейк: BTC = 50000, ETH = 3000. Курс = цена в USD × (1 - комиссия 0.02)
        self::assertSame('Bitcoin', $body['data']['BTC']['name'] ?? null);
        self::assertEqualsWithDelta(49000.0, $body['data']['BTC']['rate'] ?? null, 0.001);
        self::assertSame('Ethereum', $body['data']['ETH']['name'] ?? null);
        self::assertEqualsWithDelta(2940.0, $body['data']['ETH']['rate'] ?? null, 0.001);
    }

    public function ticketsSortedByRateAscending(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', ['method' => 'tickets']);

        $I->seeResponseCodeIs(200);

        $body = json_decode($I->grabResponse(), true);

        // 2940 (ETH) < 49000 (BTC): порядок ключей data — по возрастанию курса
        self::assertSame(['ETH', 'BTC'], array_keys($body['data']));
    }

    public function methodParameterIsSanitized(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', ['method' => 'tickets ']); // пробел вырезается фильтром

        $I->seeResponseCodeIs(200);
    }

    public function unknownMethodReturns404(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', ['method' => 'does-not-exist']);

        $I->seeResponseCodeIs(404);
    }

    public function tokenWithoutSessionReturns401(FunctionalTester $I): void
    {
        $I->sendGet('/api/v1/token');

        $I->seeResponseCodeIs(401);
    }

    public function tokenWithSessionReturnsToken(FunctionalTester $I): void
    {
        $I->amLoggedInAs(100);
        $I->sendGet('/api/v1/token');

        $I->seeResponseCodeIs(200);

        $body = json_decode($I->grabResponse(), true);
        self::assertSame('success', $body['status'] ?? null);
        self::assertSame('100-token', $body['token'] ?? null);
    }

    public function logoutWithoutTokenReturns401(FunctionalTester $I): void
    {
        $I->amLoggedInAs(100);
        $I->sendPost('/api/v1?method=logout');

        $I->seeResponseCodeIs(401);
    }

    public function logoutWithValidTokenReturnsSuccess(FunctionalTester $I): void
    {
        $I->amLoggedInAs(100);
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendPost('/api/v1?method=logout');

        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['status' => 'success']);
    }
}
