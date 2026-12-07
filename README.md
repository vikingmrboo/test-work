# test-work

## Задание 1
```sql
SELECT 
    u.id as ID, 
    CONCAT(u.first_name, ' ', u.last_name) as Name, 
    b.author as Author, 
    GROUP_CONCAT(b.name SEPARATOR ', ') as Books
FROM 
    user_book ub 
INNER JOIN
    user u ON u.id = ub.user_id 
INNER JOIN
    book b ON b.id = ub.book_id 
WHERE
    TIMESTAMPDIFF(WEEK, ub.get_date, ub.return_date) <= 2
    AND TIMESTAMPDIFF(YEAR, u.birthdate, CURRENT_DATE) BETWEEN 7 AND 17
GROUP BY
    u.id, u.first_name, u.last_name, b.author HAVING COUNT(b.id) = 2;
```

## Задание 2
### Задание
Необходимо реализовать JSON API сервис на языке **php 8** (можно использовать любой php framework) для работы с курсами обмена валют (относительно USD). 
Реализовать необходимо с помощью **Docker**.

Сервис для получения текущих курсов валют: https://api.coinpaprika.com/v1/tickers
**Важно:** сервис сторонний и мы не можем гарантировать его стабильную работу.

Все методы API будут доступны только после авторизации, т.е. все методы должны быть по умолчанию не доступны и отдавать ошибку авторизации.

Для авторизации будет использоваться фиксированный токен (64 символа включающих в себя a-z A-Z 0-9 а так-же символы - и _ ), передавать его будем в заголовках запросов. Тип **Authorization: Bearer**.

Формат запросов: <your_domain>**/api/v1?method=**<method_name>&<parameter>=<value>

Формат ответа API: **JSON (все ответы при любых сценариях должны иметь JSON формат)**

**Все значения курса обмена должны считаться учитывая нашу комиссию = 2%**

---

API должен иметь 2 метода:

1) **rates**: Получение всех курсов с учетом комиссии = 2% (GET запрос) в формате:
```json
{
    "status": "success",
    "code": 200,
    "data": {
        "USD" : <rate>,
        ...
    }
}
```
**В случае ошибки:**
```json
{   
    "status": "error",
    "code": 403,
    "message": "Invalid token"
}
```
Сортировка от меньшего курса к большему курсу.

В качестве параметров может передаваться интересующая валюта, в формате USD,RUB,EUR и тп В этом случае, отдаем указанные в качестве параметра currency значения.

2) **convert:** Запрос на обмен валюты c учетом комиссии = 2%. POST запрос с параметрами:
currency_from: USD
currency_to: BTC
value: 1.00

или в обратную сторону

currency_from: BTC
currency_to: USD
value: 1.00

В случае успешного запроса, отдаем:

```json
{
    "status": "success",
    "code": 200,
    "data": {
        "currency_from" : "BTC",
        "currency_to" : "USD",
        "value": 1.00,
        "converted_value": 1.00,
        "rate" : 1.00
    }
}
```

**В случае ошибки:**
```json
{   
    "status": "error",
    "code": 403,
    "message": "Invalid token"
}
```

Важно, минимальный обмен равен 0,01 валюты from
Например: USD = 0.01 меняется на 0.0000005556 (считаем до 10 знаков)
Если идет обмен из BTC в USD - округляем до 0.01

### Запуск проекта
```bash
docker compose up
```
`требуется запущенный docker и установленный модуль docker compose. Для первого запуска, контейнеру нужен доступ к github.com. Для работы с артифактори нужно поменять curl запросы в converter-app/Dockerfile`

### Процесс инита

```bash
docker run -v$(pwd):/app --rm -it composer sh
```

```bash
composer create-project --prefer-dist yiisoft/yii2-app-basic converter-app
```
