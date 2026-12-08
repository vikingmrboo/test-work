<?php

declare(strict_types=1);

namespace app\tests\Unit\Services\ApiClient;

use app\services\ApiClient\ApiField;
use app\services\ApiClient\AttributeMapper;
use Codeception\Test\Unit;
use DateTimeImmutable;

final class SampleDto
{
    public function __construct(
        #[ApiField('name')]
        public readonly string $name,
        #[ApiField('quotes.USD.price', 'float')]
        public readonly float $price,
        #[ApiField('rank', 'int')]
        public readonly int $rank,
        #[ApiField('meta.updatedAt', 'datetime')]
        public readonly DateTimeImmutable $updatedAt,
    ) {
    }
}

final class EmptyDto
{
    public string $name = '';
}

final class AttributeMapperTest extends Unit
{
    public function testMapsFieldsWithDotNotationAndCasts(): void
    {
        $dto = AttributeMapper::map([
            'name' => 'Bitcoin',
            'quotes' => ['USD' => ['price' => '50000.5']],
            'rank' => '1',
            'meta' => ['updatedAt' => '2026-12-08T09:00:00+00:00'],
        ], SampleDto::class);

        self::assertSame('Bitcoin', $dto->name);
        self::assertSame(50000.5, $dto->price);
        self::assertSame(1, $dto->rank);
        self::assertInstanceOf(DateTimeImmutable::class, $dto->updatedAt);
    }

    public function testMissingKeyThrowsException(): void
    {
        self::expectException(\InvalidArgumentException::class);
        self::expectExceptionMessage('rank');

        AttributeMapper::map(['name' => 'Bitcoin'], SampleDto::class);
    }

    public function testClassWithoutApiFieldsIsRejected(): void
    {
        self::expectException(\LogicException::class);

        AttributeMapper::map(['name' => 'x'], EmptyDto::class);
    }
}
