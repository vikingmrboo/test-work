<?php

declare(strict_types=1);

namespace app\tests\Functional;

use app\tests\Support\FunctionalTester;

final class ApiConvertCest
{
    private const VALID_TOKEN = '100-token';

    public function convertWithoutTokenReturns401(FunctionalTester $I): void
    {
        $I->sendGet('/api/v1', ['method' => 'convert']);

        $I->seeResponseCodeIs(401);
    }

    public function convertBtcToEthUsesCrossRate(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'currency_to' => 'ETH',
            'value' => '1',
        ]);

        $I->seeResponseCodeIs(200);

        $data = json_decode($I->grabResponse(), true)['data'] ?? [];

        // BTC 50000, ETH 3000: кросс-курс через USD = 50000/3000, комиссия ×0.98
        self::assertEqualsWithDelta(50000 / 3000 * 0.98, $data['rate'] ?? 0, 1e-9);
        self::assertEqualsWithDelta(($data['value'] ?? 0) * ($data['rate'] ?? 0), $data['converted_value'] ?? 0, 1e-9);
        self::assertSame('BTC', $data['currency_from'] ?? null);
        self::assertSame('ETH', $data['currency_to'] ?? null);
    }

    public function convertUsdToBtcRoundsToTenDecimals(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'USD',
            'currency_to' => 'BTC',
            'value' => '0.01',
        ]);

        $I->seeResponseCodeIs(200);

        $data = json_decode($I->grabResponse(), true)['data'] ?? [];

        // 0.01 × (1/50000) × 0.98 = 0.000000196 — крипто, до 10 знаков
        self::assertEqualsWithDelta(0.01 / 50000 * 0.98, $data['converted_value'] ?? 0, 1e-14);
    }

    public function convertBtcToUsdRoundsToCents(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'currency_to' => 'USD',
            'value' => '1',
        ]);

        $I->seeResponseCodeIs(200);

        $data = json_decode($I->grabResponse(), true)['data'] ?? [];

        // 1 × 50000 × 0.98 = 49000 — фиат, до копеек
        self::assertEqualsWithDelta(49000.0, $data['rate'] ?? 0, 0.001);
        self::assertEqualsWithDelta(49000.0, $data['converted_value'] ?? 0, 0.001);
    }

    public function convertUsdToUsdKeepsValueOneToOne(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'USD',
            'currency_to' => 'USD',
            'value' => '10',
        ]);

        $I->seeResponseCodeIs(200);

        $data = json_decode($I->grabResponse(), true)['data'] ?? [];

        // Доллар в доллар — терять комиссию абсурдно: 10 USD = 10 USD
        self::assertEqualsWithDelta(10.0, $data['converted_value'] ?? 0, 1e-9);
    }

    public function unknownCurrencyFromReturns400(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'XYZ',
            'currency_to' => 'BTC',
            'value' => '1',
        ]);

        $I->seeResponseCodeIs(400);
        $I->seeResponseIsJson();
    }

    public function unknownCurrencyToReturns400(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'currency_to' => 'XYZ',
            'value' => '1',
        ]);

        $I->seeResponseCodeIs(400);
    }

    public function missingCurrencyReturns400(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'value' => '1',
        ]);

        $I->seeResponseCodeIs(400);
    }

    public function nonNumericValueReturns400(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'currency_to' => 'ETH',
            'value' => 'abc',
        ]);

        $I->seeResponseCodeIs(400);
    }

    public function zeroValueReturns400(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'currency_to' => 'ETH',
            'value' => '0',
        ]);

        $I->seeResponseCodeIs(400);
    }

    public function negativeValueReturns400(FunctionalTester $I): void
    {
        $I->haveHttpHeader('Authorization', 'Bearer ' . self::VALID_TOKEN);
        $I->sendGet('/api/v1', [
            'method' => 'convert',
            'currency_from' => 'BTC',
            'currency_to' => 'ETH',
            'value' => '-5',
        ]);

        $I->seeResponseCodeIs(400);
    }
}
