# Обновлённые тесты

## Что изменилось

- `ApiTicketsCest` — переписан под конверт `{status: success, code: 200, data: {SYMBOL: {name, rate}}}`:
  проверка курса как «цена в USD × (1 − 0.02)» (BTC → 49000, ETH → 2940) и порядок ключей
  `data` по возрастанию курса (`ETH`, `BTC`). Тест метода `me` удалён — метода `me` в API нет.
- `ApiConvertCest` — новый: кросс-курс через USD, комиссия, округления (USD — до копеек,
  крипта — до 10 знаков), `USD→USD` без потери комиссии, все 400-е сценарии.
- `HealthCest` — новый: `/_health` отдаёт `ok` с зелёными `redis` и `database`.
- `ResponseModelTest` — новый: контракт сериализации конверта (итератор в `data`
  превращается в объект с ключами-символами).
- `ApiClientTest` — StubTransport запоминает последний запрос: добавлены проверки полного
  URL, метода, таймаута и раздельного кэша по URL.

## Важно: тесты сверены с контрактом, а не с текущим контроллером

Чтобы весь набор стал зелёным, в `ApiController` нужны две правки (тесты ниже их ловят
намеренно — это фича, а не бага тестов):

1. `ticketsAction`: курс сейчас считается как `effectiveRate('USD', price)` = `1/price × 0.98`,
   а фронт и контракт ждут «долларов за единицу» — `price × 0.98`. Было
   `self::effectiveRate('USD', $item->quotes['USD']->price)`, должно быть
   `self::roundFor('USD', self::effectiveRate($item->symbol, $item->quotes['USD']->price))`.
2. `convertAction`: кросс-курс инвертирован — `$marketRate = $priceTo / $priceFrom`
   даёт «1 BTC = 0.0588 ETH» вместо «≈ 16.33». Правильно: `$marketRate = $priceFrom / $priceTo`.
3. Проверка валидности `value` идёт после обращений к `$prices[...]` — при отсутствующем
   `value` запрос с неизвестной валютой отдаст 400 по валюте, но запрос с валидной парой и
   битым значением тоже упадёт в 400 раньше, чем нужно по порядку проверок; тесты ожидают
   просто 400, но лучше перенести проверку `$value` в начало.

## Прогон

```bash
docker compose exec -T php vendor/bin/codecept run Unit,Functional
```

`HealthCest` требует поднятых mysql и redis из docker-compose (Redis в тестах — база 15).
Без контейнеров: `vendor/bin/codecept run Unit,Functional --skip HealthCest`.
