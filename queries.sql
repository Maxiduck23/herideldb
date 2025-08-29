-- 1. Vybere všechny aktivní hry. (WHERE)
SELECT name, price_tokens FROM games WHERE is_active = 1;

-- 2. Najde konkrétního uživatele podle jeho uživatelského jména. (WHERE)
SELECT user_id, email, tokens_balance FROM users WHERE username = 'admin';

-- 3. Zobrazí všechny hry, které stojí více než 1000 tokenů. (WHERE)
SELECT name, price_tokens FROM games WHERE price_tokens > 1000;

-- 4. Vypíše názvy her a k nim názvy jejich vydavatelů. (JOIN ON, WHERE)
SELECT g.name AS game_name, p.name AS publisher_name
FROM games g
JOIN publishers p ON g.publisher_id = p.publisher_id;

-- 5. Zobrazí všechny hry, které si zakoupil uživatel s ID 1. (JOIN ON, WHERE)
SELECT u.username, g.name AS game_title
FROM user_library ul
JOIN users u ON ul.user_id = u.user_id
JOIN games g ON ul.game_id = g.game_id
WHERE u.user_id = 1;

-- 6. Spočítá celkový počet dokončených objednávek. (Agregační funkce, WHERE)
SELECT COUNT(order_id) AS completed_orders_count
FROM orders
WHERE status = 'completed';

-- 7. Vypíše všechny hry a jejich vydavatele, včetně her, které žádného vydavatele nemají. (LEFT JOIN)
SELECT g.name, p.name AS publisher_name
FROM games g
LEFT JOIN publishers p ON g.publisher_id = p.publisher_id;

-- 8. Najde všechny vydavatele, kteří vydali více než 10 her. (GROUP BY, HAVING, JOIN ON)
SELECT p.name, COUNT(g.game_id) AS games_published
FROM publishers p
JOIN games g ON p.publisher_id = g.publisher_id
GROUP BY p.name
HAVING games_published > 10;

-- 9. Najde všechny neprodané klíče pro hru s ID 1 (Persona 5 Royal). (WHERE)
SELECT key_code FROM game_keys WHERE game_id = 1 AND is_sold = 0;

-- 10. Zobrazí všechny vydavatele a k nim přiřadí hry, přičemž zobrazí i vydavatele bez her. (RIGHT JOIN)
SELECT g.name, p.name
FROM games g
RIGHT JOIN publishers p ON g.publisher_id = p.publisher_id;

-- 11. Najde všechny hry, jejichž název obsahuje slovo "Zelda". (WHERE)
SELECT name FROM games WHERE name LIKE '%Zelda%';

-- 12. Vybere všechny hry vydané společnostmi Nintendo (ID 53) nebo Capcom (ID 4). (WHERE)
SELECT name, publisher_id FROM games WHERE publisher_id IN (53, 4);

-- 13. Zobrazí všechny žánry pro hru "Elden Ring". (JOIN ON, WHERE)
SELECT g.name, ge.name AS genre
FROM games g
JOIN game_genres gg ON g.game_id = gg.game_id
JOIN genres ge ON gg.genre_id = ge.genre_id
WHERE g.name = 'Elden Ring';

-- 14. Vypíše všechny hry vydané po 1. lednu 2023. (WHERE)
SELECT name, release_date FROM games WHERE release_date > '2023-01-01';

-- 15. Najde všechny transakce, kde uživatel utratil tokeny (záporná částka). (WHERE)
SELECT user_id, amount, description FROM token_transactions WHERE transaction_type = 'spend';