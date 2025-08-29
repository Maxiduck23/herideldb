<?php

// Databáze
$host = 'sql6.webzdarma.cz';
$dbname = 'heridelwzcz8133';
$username = 'heridelwzcz8133';
$password = '83.46.18.Bn!';

// RAWG API
$rawg_api_key = 'db6ee1a8ed194d909a65dcea397d09db';
$rawg_base_url = 'https://api.rawg.io/api/games';

// Nastavení importu
$max_pages_to_import = 8;
$games_per_page = 20;

// --- Připojení k databázi ---
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Připojení k databázi úspěšné\n";
} catch (PDOException $e) {
    die("❌ Chyba připojení k databázi: " . $e->getMessage() . "\n");
}

// --- Funkce ---

/**
 * Generuje "slug" (URL-friendly text) z názvu.
 */
function generateSlug($text) {
    $text = mb_strtolower($text, 'UTF-8');
    $text = str_replace(
        ['á','à','ä','â','ã','å','é','è','ë','ê','í','ì','ï','î','ó','ò','ö','ô','õ','ú','ù','ü','û','ý','ÿ','ñ','ç','š','č','ř','ž','ď','ť','ň','ľ','ě','ů'],
        ['a','a','a','a','a','a','e','e','e','e','i','i','i','i','o','o','o','o','o','u','u','u','u','y','y','n','c','s','c','r','z','d','t','n','l','e','u'],
        $text
    );
    $text = preg_replace('/[^a-z0-9\-\s]/', '', $text);
    $text = preg_replace('/[\s\-]+/', '-', $text);
    $text = trim($text, '-');
    return substr($text, 0, 100);
}

/**
 * Zajišťuje, že slug je v databázi unikátní. Pokud ne, přidá na konec číslo.
 */
function ensureUniqueSlug($pdo, $slug, $table, $column) {
    $original_slug = $slug;
    $counter = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetchColumn() == 0) {
            return $slug;
        }
        $slug = $original_slug . '-' . $counter;
        $counter++;
        if ($counter > 100) { // Pojistka proti nekonečné smyčce
            return $original_slug . '-' . uniqid();
        }
    }
}

/**
 * Získá data z RAWG API pomocí cURL pro lepší spolehlivost.
 */
function fetchApiData($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_USERAGENT, 'RAWG Game Importer/2.0');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        throw new Exception("Chyba při volání API: " . curl_error($ch));
    }
    curl_close($ch);
    
    $data = json_decode($response, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Chyba při parsování JSON: " . json_last_error_msg());
    }
    return $data;
}

/**
 * Získá seznam her z RAWG API.
 */
function getRawgGames($page, $page_size) {
    global $rawg_api_key, $rawg_base_url;
    $params = [
        'key' => $rawg_api_key,
        'page' => $page,
        'page_size' => $page_size,
        'metacritic' => '60,100',
        'ordering' => '-rating',
        'dates' => '2018-01-01,' . date('Y-m-d'),
    ];
    $url = $rawg_base_url . '?' . http_build_query($params);
    echo "🌐 Volám URL pro seznam her: $url\n";
    return fetchApiData($url);
}

/**
 * Získá detail konkrétní hry z RAWG API.
 */
function getRawgGameDetail($game_id) {
    global $rawg_api_key, $rawg_base_url;
    $url = "{$rawg_base_url}/{$game_id}?key={$rawg_api_key}";
    echo "  📄 Získávám detail pro hru ID: {$game_id}\n";
    try {
        return fetchApiData($url);
    } catch (Exception $e) {
        echo "  ⚠️ Nepodařilo se získat detail hry ID: {$game_id}. Chyba: " . $e->getMessage() . "\n";
        return null;
    }
}

/**
 * Získá screenshoty pro konkrétní hru.
 */
function getRawgGameScreenshots($game_id) {
    global $rawg_api_key, $rawg_base_url;
    $url = "{$rawg_base_url}/{$game_id}/screenshots?key={$rawg_api_key}&page_size=10";
    try {
        $data = fetchApiData($url);
        return $data['results'] ?? [];
    } catch (Exception $e) {
        echo "  ⚠️ Nepodařilo se získat screenshoty pro hru ID: {$game_id}. Chyba: " . $e->getMessage() . "\n";
        return [];
    }
}

/**
 * Vloží nebo najde vydavatele v databázi.
 */
function insertOrFindPublisher($pdo, $publisher_name) {
    if (empty($publisher_name)) {
        return null;
    }
    
    // Zkontroluj, zda vydavatel již existuje (bez ohledu na velikost písmen)
    $stmt = $pdo->prepare("SELECT publisher_id FROM publishers WHERE LOWER(name) = LOWER(?)");
    $stmt->execute([$publisher_name]);
    $existing = $stmt->fetch();

    if ($existing) {
        echo "    ✓ Vydavatel '{$publisher_name}' již existuje (ID: {$existing['publisher_id']})\n";
        return $existing['publisher_id'];
    }

    // Pokud neexistuje, vloží nového
    echo "    🆕 Vytvářím nového vydavatele: {$publisher_name}\n";
    $stmt = $pdo->prepare("INSERT INTO publishers (name, description) VALUES (?, ?)");
    $stmt->execute([$publisher_name, "Herní vydavatel importovaný z RAWG API."]);
    
    return $pdo->lastInsertId();
}

/**
 * Vloží nebo najde žánr v databázi.
 */
function insertOrFindGenre($pdo, $genre_data) {
    $stmt = $pdo->prepare("SELECT genre_id FROM genres WHERE slug = ?");
    $stmt->execute([$genre_data['slug']]);
    $existing = $stmt->fetch();

    if ($existing) {
        return $existing['genre_id'];
    }

    $stmt = $pdo->prepare("INSERT INTO genres (name, slug) VALUES (?, ?)");
    $stmt->execute([$genre_data['name'], $genre_data['slug']]);
    return $pdo->lastInsertId();
}

/**
 * Hlavní funkce pro vložení jedné hry a všech souvisejících dat.
 */
function insertGame($pdo, $game_data, $game_detail) {
    // 1. Zkontroluj, zda hra již existuje podle RAWG ID
    $stmt = $pdo->prepare("SELECT game_id FROM games WHERE rawg_id = ?");
    $stmt->execute([$game_data['id']]);
    if ($stmt->fetch()) {
        echo "  ⭐ Hra '{$game_data['name']}' (RAWG ID: {$game_data['id']}) již existuje. Přeskakuji.\n";
        return false;
    }

    // 2. Zpracuj vydavatele
    $publisher_id = null;
    $publishers_array = $game_detail['publishers'] ?? $game_data['publishers'] ?? [];
    if (!empty($publishers_array)) {
        $main_publisher_name = trim($publishers_array[0]['name']);
        echo "  🏢 Zpracovávám vydavatele: {$main_publisher_name}\n";
        $publisher_id = insertOrFindPublisher($pdo, $main_publisher_name);
    } else {
        echo "  ⚠️ Pro hru '{$game_data['name']}' nebyl nalezen vydavatel.\n";
    }

    // 3. Připrav data pro vložení hry
    $unique_slug = ensureUniqueSlug($pdo, generateSlug($game_data['name']), 'games', 'slug');
    $description = strip_tags($game_detail['description_raw'] ?? $game_detail['description'] ?? "Skvělá hra z naší kolekce!");
    $image_url = $game_data['background_image'] ?? null;
    $release_date = !empty($game_data['released']) ? $game_data['released'] : null;

    // 4. Vlož hru do databáze
    echo "  🎮 Vkládám hru '{$game_data['name']}' do databáze...\n";
    $stmt = $pdo->prepare(
        "INSERT INTO games (rawg_id, name, slug, description, publisher_id, release_date, image_url, is_active, price_tokens) 
         VALUES (?, ?, ?, ?, ?, ?, ?, TRUE, 0.00)"
    );
    $stmt->execute([
        $game_data['id'],
        $game_data['name'],
        $unique_slug,
        substr($description, 0, 1000), // Omezení délky popisu
        $publisher_id,
        $release_date,
        $image_url
    ]);
    $game_id = $pdo->lastInsertId();
    echo "    ✅ Hra vložena s ID: {$game_id}\n";
    
    // 5. Zpracuj žánry
    if (!empty($game_data['genres'])) {
        echo "    🎯 Vkládám žánry...\n";
        foreach ($game_data['genres'] as $genre_data) {
            $genre_id = insertOrFindGenre($pdo, $genre_data);
            $stmt = $pdo->prepare("INSERT IGNORE INTO game_genres (game_id, genre_id) VALUES (?, ?)");
            $stmt->execute([$game_id, $genre_id]);
        }
    }

    // 6. Zpracuj screenshoty
    $screenshots = getRawgGameScreenshots($game_data['id']);
    if (!empty($screenshots)) {
        echo "    📸 Vkládám screenshoty...\n";
        foreach (array_slice($screenshots, 0, 8) as $index => $screenshot) { // Max 8 screenshotů
            if (!empty($screenshot['image'])) {
                $stmt = $pdo->prepare("INSERT INTO game_screenshots (game_id, image_url, display_order) VALUES (?, ?, ?)");
                $stmt->execute([$game_id, $screenshot['image'], $index]);
            }
        }
    }
    
    // 7. Generuj herní klíče
    echo "    🔑 Generuji herní klíče...\n";
    $keys_to_generate = rand(8, 25);
    for ($i = 0; $i < $keys_to_generate; $i++) {
        $key_code = strtoupper(
            implode('-', str_split(substr(md5(uniqid(rand(), true)), 0, 20), 5))
        );
        $stmt = $pdo->prepare("INSERT INTO game_keys (game_id, key_code, is_sold) VALUES (?, ?, FALSE)");
        $stmt->execute([$game_id, $key_code]);
    }
    echo "      ✓ Vygenerováno {$keys_to_generate} klíčů.\n";
    
    return true;
}

// --- Hlavní skript ---
echo "🚀 Spouštím import her z RAWG API...\n\n";

$total_imported = 0;
$total_skipped = 0;
$total_errors = 0;

for ($page = 1; $page <= $max_pages_to_import; $page++) {
    echo "📄 Zpracovávám stránku {$page} z {$max_pages_to_import}...\n";
    try {
        $response = getRawgGames($page, $games_per_page);
        if (empty($response['results'])) {
            echo "  🤷 Na stránce {$page} nebyly nalezeny žádné další hry. Končím.\n";
            break;
        }

        echo "  🎮 Nalezeno " . count($response['results']) . " her na této stránce.\n";

        foreach ($response['results'] as $game) {
            echo "\n---\n";
            echo "  Zpracovávám hru: {$game['name']} (RAWG ID: {$game['id']})\n";
            
            $pdo->beginTransaction();
            try {
                $game_detail = getRawgGameDetail($game['id']);
                if (insertGame($pdo, $game, $game_detail)) {
                    $total_imported++;
                } else {
                    $total_skipped++;
                }
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $total_errors++;
                echo "❌ CHYBA při importu hry '{$game['name']}': " . $e->getMessage() . "\n";
            }
            
            usleep(500000); // Pauza 0.5 sekundy pro šetření API
        }
        
    } catch (Exception $e) {
        $total_errors++;
        echo "❌ Kritická chyba při získávání stránky {$page}: " . $e->getMessage() . "\n";
    }
    echo "\n⏸️ Čekám 2 sekundy před další stránkou...\n";
    sleep(2);
}

// --- Závěrečné statistiky ---
echo "\n🎉 Import dokončen!\n";
echo "----------------------------------------\n";
echo "📊 VÝSLEDKY:\n";
echo "  ✅ Úspěšně importováno: {$total_imported} her\n";
echo "  ⭐ Přeskočeno (duplicity): {$total_skipped} her\n";
echo "  ❌ Chyby: {$total_errors}\n";
echo "----------------------------------------\n";

try {
    echo "📈 Aktuální stav databáze:\n";
    $total_games = $pdo->query("SELECT COUNT(*) FROM games")->fetchColumn();
    $total_publishers = $pdo->query("SELECT COUNT(*) FROM publishers")->fetchColumn();
    $total_genres = $pdo->query("SELECT COUNT(*) FROM genres")->fetchColumn();
    $total_keys = $pdo->query("SELECT COUNT(*) FROM game_keys")->fetchColumn();
    
    echo "  🎮 Celkem her v DB: {$total_games}\n";
    echo "  🏢 Celkem vydavatelů v DB: {$total_publishers}\n";
    echo "  🎯 Celkem žánrů v DB: {$total_genres}\n";
    echo "  🔑 Celkem klíčů v DB: {$total_keys}\n";
} catch (Exception $e) {
    echo "❌ Chyba při získávání statistik z DB: " . $e->getMessage() . "\n";
}

echo "\n✨ Skript úspěšně doběhl do konce.\n";
?>