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

    public function ticketsWithValidTokenReturnsJsonData(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', ['method' => 'tickets']);

        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();

        $body = json_decode($I->grabResponse(), true);
        self::assertIsArray($body);
        self::assertArrayHasKey('BTC', $body);
        self::assertSame('BTC', $body['BTC']['symbol']);
        self::assertSame(50000.0, $body['BTC']['quotes']['USD']['price']);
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

    public function meReturnsAuthenticatedUser(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', ['method' => 'me']);

        $I->seeResponseCodeIs(200);

        $body = json_decode($I->grabResponse(), true);
        self::assertSame('100', $body['id']);
        self::assertSame('admin', $body['username']);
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
