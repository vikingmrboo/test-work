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
