<?php

declare(strict_types=1);

namespace app\services\ApiClient;

final class AttributeMapper
{
    /** @var array<class-string, list<array{path: list<string>, cast: ?string, prop: string}>> */
    private static array $maps = [];

    /**
     * @template T of object
     * @param array $data ответ API
     * @param class-string<T> $class
     * @return T
     */
    public static function map(array $data, string $class): object
    {
        $map = self::$maps[$class] ??= self::buildMap($class);

        $args = [];
        foreach ($map as $field) {
            $args[] = self::extract($data, $field['path'], $field['cast'], $field['prop']);
        }

        return new $class(...$args);
    }

    /** @return list<array{path: list<string>, cast: ?string, prop: string}> */
    private static function buildMap(string $class): array
    {
        $reflection = new \ReflectionClass($class);
        $map = [];

        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(ApiField::class);
            if ($attributes === []) {
                continue;
            }

            $attr = $attributes[0]->newInstance();
            $map[] = [
                'path' => explode('.', $attr->name), // dot-нотация: quotes.USD.price
                'cast' => $attr->cast,
                'prop' => $property->getName(),
            ];
        }

        if ($map === []) {
            throw new \LogicException("У класса {$class} нет ни одного атрибута ApiField");
        }

        return $map;
    }

    private static function extract(array $data, array $path, ?string $cast, string $prop): mixed
    {
        $value = $data;
        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                throw new \InvalidArgumentException("{$prop}: ключ {$key} отсутствует в ответе API");
            }
            $value = $value[$key];
        }

        return match ($cast) {
            'float' => (float) $value,
            'int'   => (int) $value,
            'string'=> (string) $value,
            'datetime' => new \DateTimeImmutable((string) $value),
            default => $value,
        };
    }
}