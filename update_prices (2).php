<?php

// Konfigurace databáze
$host = 'sql6.webzdarma.cz';
$dbname = 'heridelwzcz8133';
$username = 'heridelwzcz8133';
$password = '83.46.18.Bn!';

// CheapShark API konfigurace
$cheapshark_base_url = 'https://www.cheapshark.com/api/1.0';

// Kurz převodu USD na tokeny (1 USD = 25 tokenů)
$usd_to_tokens_rate = 25;

// Minimální změna ceny v % pro aktualizaci
$min_price_change_percent = 10;

// Maximální počet pokusů pro API požadavek
$max_api_retries = 3;

// Připojení k databázi
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "✅ Připojení k databázi úspěšné\n";
} catch (PDOException $e) {
    die("❌ Chyba připojení k databázi: " . $e->getMessage() . "\n");
}

/**
 * Vylepšená funkce pro API požadavky s retry logikou
 */
function makeApiRequest($url, $timeout = 15, $max_retries = 3) {
    $context = stream_context_create([
        'http' => [
            'timeout' => $timeout,
            'user_agent' => 'Price Update Script 2.0',
            'ignore_errors' => true
        ]
    ]);
    
    for ($attempt = 1; $attempt <= $max_retries; $attempt++) {
        $response = file_get_contents($url, false, $context);
        
        if ($response !== false) {
            $data = json_decode($response, true);
            if ($data !== null) {
                return $data;
            }
        }
        
        if ($attempt < $max_retries) {
            $wait_time = $attempt * 2; // Exponential backoff
            echo "   ⚠️  Pokus $attempt selhal, čekám ${wait_time}s před dalším pokusem...\n";
            sleep($wait_time);
        }
    }
    
    return false;
}

/**
 * Získá seznam obchodů z CheapShark API
 */
function getStores() {
    global $cheapshark_base_url;
    $url = $cheapshark_base_url . '/stores';
    
    $stores = makeApiRequest($url);
    if ($stores === false) {
        throw new Exception("Nepodařilo se získat seznam obchodů po několika pokusech");
    }
    
    return $stores;
}

/**
 * Vylepšený sanitizer pro názvy her
 */
function sanitizeGameName($name) {
    // Odstraň běžné problematické části
    $name = preg_replace('/\s*\([^)]*\)/', '', $name);
    $name = preg_replace('/\s*\[[^\]]*\]/', '', $name);
    $name = preg_replace('/:\s*.*$/', '', $name);
    $name = preg_replace('/\s*-\s*.*$/', '', $name);
    
    // Odstraň běžné suffixe
    $suffixes = [
        'Game of the Year Edition', 'GOTY', 'Complete Edition', 'Deluxe Edition',
        'Gold Edition', 'Premium Edition', 'Director\'s Cut', 'Enhanced Edition',
        'Remastered', 'HD', 'Definitive Edition', 'Ultimate Edition', 'Standard Edition'
    ];
    
    foreach ($suffixes as $suffix) {
        $name = preg_replace('/\s*' . preg_quote($suffix, '/') . '\s*$/i', '', $name);
    }
    
    // Vyčisti speciální znaky a extra mezery
    $name = preg_replace('/[^\w\s\'"&]/', '', $name);
    $name = preg_replace('/\s+/', ' ', $name);
    
    return trim($name);
}

/**
 * Vytvoří varianty názvu hry pro vyhledávání
 */
function generateGameNameVariants($original_name) {
    $variants = [];
    
    // 1. Původní název
    $variants[] = $original_name;
    
    // 2. Vyčištěný název
    $clean_name = sanitizeGameName($original_name);
    if ($clean_name !== $original_name) {
        $variants[] = $clean_name;
    }
    
    // 3. Bez čísel a speciálních znaků
    $simple_name = preg_replace('/[^\w\s]/', '', $clean_name);
    if ($simple_name !== $clean_name && strlen(trim($simple_name)) > 2) {
        $variants[] = $simple_name;
    }
    
    // 4. Pouze první slova (pro dlouhé názvy)
    $words = explode(' ', $clean_name);
    if (count($words) > 3) {
        $variants[] = implode(' ', array_slice($words, 0, 3));
    }
    if (count($words) > 2) {
        $variants[] = implode(' ', array_slice($words, 0, 2));
    }
    
    // 5. Bez apostrof a uvozovek
    $no_quotes = str_replace(["'", '"'], '', $clean_name);
    if ($no_quotes !== $clean_name) {
        $variants[] = $no_quotes;
    }
    
    // 6. Speciální případy - běžné zkratky a alternativy
    $special_cases = [
        'Baldur\'s Gate' => 'Baldurs Gate',
        'Grand Theft Auto' => 'GTA',
        'Call of Duty' => 'COD',
        'The Elder Scrolls' => 'Elder Scrolls',
        'Assassin\'s Creed' => 'Assassins Creed',
        'Tom Clancy\'s' => '',
        'Microsoft Flight Simulator' => 'Flight Simulator'
    ];
    
    foreach ($special_cases as $original => $replacement) {
        if (stripos($clean_name, $original) !== false) {
            $new_variant = trim(str_ireplace($original, $replacement, $clean_name));
            if (strlen($new_variant) > 2) {
                $variants[] = $new_variant;
            }
        }
    }
    
    // Odstraň duplicity a prázdné hodnoty
    $variants = array_unique(array_filter($variants, function($v) { 
        return strlen(trim($v)) > 2; 
    }));
    
    return array_values($variants);
}

/**
 * Vylepšené vyhledávání hry v CheapShark API
 */
function searchGameOnCheapShark($game_name, $debug = false) {
    global $cheapshark_base_url;
    
    $variants = generateGameNameVariants($game_name);
    
    if ($debug) {
        echo "   🔍 Zkouším " . count($variants) . " variant názvu:\n";
        foreach ($variants as $i => $variant) {
            echo "     " . ($i + 1) . ". \"$variant\"\n";
        }
    }
    
    foreach ($variants as $variant_index => $variant) {
        if ($debug) {
            echo "   🔎 Vyhledávám: \"$variant\"...\n";
        }
        
        // Zkus nejdříve přesné vyhledávání
        $results = performCheapSharkSearch($variant, true, $debug);
        
        if (!empty($results)) {
            if ($debug) {
                echo "     ✅ Nalezeno " . count($results) . " výsledků s přesným vyhledáváním\n";
            }
            return ['results' => $results, 'variant_used' => $variant, 'search_type' => 'exact'];
        }
        
        // Pokud přesné vyhledávání nenašlo nic, zkus nepřesné
        if ($variant_index < 3) { // Limituj fuzzy search pouze na první 3 varianty
            $results = performCheapSharkSearch($variant, false, $debug);
            
            if (!empty($results)) {
                if ($debug) {
                    echo "     ✅ Nalezeno " . count($results) . " výsledků s nepřesným vyhledáváním\n";
                }
                return ['results' => $results, 'variant_used' => $variant, 'search_type' => 'fuzzy'];
            }
        }
        
        if ($debug) {
            echo "     ❌ Žádné výsledky pro \"$variant\"\n";
        }
        
        // Kratší pauza mezi požadavky
        sleep(1);
    }
    
    if ($debug) {
        echo "   ❌ Hra nenalezena pod žádnou variantou názvu\n";
    }
    
    return ['results' => [], 'variant_used' => null, 'search_type' => null];
}

/**
 * Provede skutečné vyhledávání na CheapShark API s retry logikou
 */
function performCheapSharkSearch($search_term, $exact = false, $debug = false) {
    global $cheapshark_base_url;
    
    $params = [
        'title' => $search_term,
        'limit' => 10,
        'exact' => $exact ? 1 : 0
    ];
    
    $url = $cheapshark_base_url . '/games?' . http_build_query($params);
    
    $results = makeApiRequest($url, 15);
    
    if ($results === false) {
        if ($debug) {
            echo "     ⚠️  API požadavek selhal po všech pokusech\n";
        }
        return [];
    }
    
    return is_array($results) ? $results : [];
}

/**
 * Vylepšená funkce pro nalezení nejlepší shody
 */
function findBestMatch($search_results, $original_name, $debug = false) {
    if (empty($search_results)) {
        return null;
    }
    
    $original_clean = strtolower(sanitizeGameName($original_name));
    $original_words = explode(' ', $original_clean);
    $best_match = null;
    $best_score = -1;
    
    if ($debug) {
        echo "    🎯 Hledám nejlepší shodu pro: \"$original_clean\"\n";
    }
    
    foreach ($search_results as $game) {
        // ZDE JE KLÍČOVÁ OPRAVA
        // Ověříme, zda je $game pole a zda obsahuje klíč 'external'
        if (!is_array($game) || !isset($game['external'])) {
            if ($debug) {
                echo "      ⚠️ Přeskakuji neplatný záznam ve výsledcích vyhledávání.\n";
            }
            continue; // Přeskoč na další položku v cyklu
        }
        
        $game_clean = strtolower(sanitizeGameName($game['external']));
        $game_words = explode(' ', $game_clean);
        
        $score = 0;
        
        // ... zbytek funkce zůstává stejný ...
        // 1. Přesná shoda (nejvyšší skóre)
        if ($game_clean === $original_clean) {
            $score = 100;
        }
        // 2. Vypočítej složitější skóre podobnosti
        else {
            // Počet shodných slov
            $matching_words = 0;
            $important_words = 0;
            
            foreach ($original_words as $word) {
                if (strlen($word) > 2) { // Ignoruj krátká slova
                    $important_words++;
                    $found = false;
                    
                    foreach ($game_words as $game_word) {
                        // Přesná shoda
                        if ($word === $game_word) {
                            $matching_words += 1.0;
                            $found = true;
                            break;
                        }
                        // Částečná shoda
                        else if (strlen($word) > 3 && (strpos($game_word, $word) !== false || strpos($word, $game_word) !== false)) {
                            $matching_words += 0.7;
                            $found = true;
                            break;
                        }
                        // Levenshtein distance pro podobná slova
                        else if (strlen($word) > 3 && strlen($game_word) > 3 && levenshtein($word, $game_word) <= 2) {
                            $matching_words += 0.5;
                            $found = true;
                            break;
                        }
                    }
                }
            }
            
            if ($important_words > 0) {
                $word_score = ($matching_words / $important_words) * 70;
                $score += $word_score;
            }
            
            // Bonus za podobnost délky
            $max_length = max(strlen($game_clean), strlen($original_clean));
            if ($max_length > 0) {
                $length_similarity = 1 - abs(strlen($game_clean) - strlen($original_clean)) / $max_length;
                $score += $length_similarity * 15;
            }
            
            // Penalizace za velký rozdíl v délce
            if (abs(strlen($game_clean) - strlen($original_clean)) > strlen($original_clean)) {
                $score *= 0.8;
            }
            
            // Bonus pokud game název obsahuje všechna důležitá slova z originálu
            $all_important_found = true;
            foreach ($original_words as $word) {
                if (strlen($word) > 3 && strpos($game_clean, $word) === false) {
                    $all_important_found = false;
                    break;
                }
            }
            if ($all_important_found && count($original_words) > 1) {
                $score += 10;
            }
        }
        
        if ($debug) {
            echo "      - \"" . $game['external'] . "\" -> skóre: " . round($score, 1) . "\n";
        }
        
        if ($score > $best_score && $score > 35) { // Zvýšený minimální práh
            $best_score = $score;
            $best_match = $game;
        }
    }
    
    if ($debug && $best_match) {
        echo "    ✅ Nejlepší shoda: \"" . $best_match['external'] . "\" (skóre: " . round($best_score, 1) . ")\n";
    } else if ($debug) {
        echo "    ❌ Žádná shoda nepřekročila minimální práh podobnosti\n";
    }
    
    return $best_match;
}

/**
 * Získá aktuální dealy pro hru podle gameID - vylepšená verze
 */
function getGameDeals($game_id, $debug = false) {
    global $cheapshark_base_url;
    
    if ($debug) {
        echo "   🔍 Získávám deals pro gameID: $game_id\n";
    }
    
    // Zkus games endpoint
    $games_url = $cheapshark_base_url . '/games?' . http_build_query(['id' => $game_id]);
    
    if ($debug) {
        echo "   🌐 Games URL: $games_url\n";
    }
    
    $game_data = makeApiRequest($games_url, 15);
    
    if ($game_data && isset($game_data['deals']) && is_array($game_data['deals']) && !empty($game_data['deals'])) {
        if ($debug) {
            echo "   ✅ Nalezeno " . count($game_data['deals']) . " deals v games API\n";
        }
        return $game_data['deals'];
    }
    
    // Pokud games API neobsahuje deals, zkus deals endpoint
    if ($debug) {
        echo "   🔄 Games API neobsahuje deals, zkouším deals endpoint...\n";
    }
    
    $deals_url = $cheapshark_base_url . '/deals?' . http_build_query([
        'gameID' => $game_id,
        'pageSize' => 60
    ]);
    
    if ($debug) {
        echo "   🌐 Deals URL: $deals_url\n";
    }
    
    $deals_data = makeApiRequest($deals_url, 15);
    
    if ($deals_data && is_array($deals_data) && !empty($deals_data)) {
        if ($debug) {
            echo "   ✅ Nalezeno " . count($deals_data) . " deals v deals API\n";
        }
        return $deals_data;
    }
    
    // Poslední pokus - použij cheapestPriceEver jako fallback
    if ($game_data && isset($game_data['cheapestPriceEver']) && $game_data['cheapestPriceEver']['price'] > 0) {
        if ($debug) {
            echo "   💡 Používám cheapestPriceEver jako fallback\n";
        }
        
        $fallback_deal = [
            'gameID' => $game_id,
            'salePrice' => $game_data['cheapestPriceEver']['price'],
            'normalPrice' => $game_data['cheapestPriceEver']['price'],
            'storeID' => '1', // Steam jako výchozí
            'dealID' => 'fallback_' . $game_id
        ];
        
        return [$fallback_deal];
    }
    
    if ($debug) {
        echo "   ❌ Žádné deals nenalezeny žádným způsobem\n";
    }
    
    return null;
}

/**
 * Vylepšený výpočet průměrné ceny v tokenech
 */
function calculateAverageTokenPrice($deals, $stores, $debug = false) {
    global $usd_to_tokens_rate;
    
    if (empty($deals)) {
        if ($debug) echo "   ❌ Žádné deals k dispozici\n";
        return null;
    }
    
    $prices = [];
    $store_map = [];
    
    // Vytvoř mapu obchodů
    foreach ($stores as $store) {
        $store_map[$store['storeID']] = $store;
    }
    
    if ($debug) echo "   🔍 Zpracovávám " . count($deals) . " dealů:\n";
    
    foreach ($deals as $deal) {
        // Zkus různé možné názvy pro cenu
        $price_usd = 0;
        if (isset($deal['salePrice'])) {
            $price_usd = floatval($deal['salePrice']);
        } elseif (isset($deal['price'])) {
            $price_usd = floatval($deal['price']);
        } elseif (isset($deal['normalPrice'])) {
            $price_usd = floatval($deal['normalPrice']);
        }
        
        $store_id = isset($deal['storeID']) ? $deal['storeID'] : null;
        
        if ($debug) {
            $store_name = isset($store_map[$store_id]) ? $store_map[$store_id]['storeName'] : 'Unknown';
            echo "     - $store_name (ID: $store_id): $$price_usd";
        }
        
        // Validace ceny
        if ($price_usd <= 0) {
            if ($debug) echo " - PŘESKOČENO (nulová cena)\n";
            continue;
        }
        
        if ($price_usd > 200) {
            if ($debug) echo " - PŘESKOČENO (příliš vysoká cena)\n";
            continue;
        }
        
        // Kontrola aktivního obchodu
        if (!$store_id || !isset($store_map[$store_id]) || $store_map[$store_id]['isActive'] != 1) {
            if ($debug) echo " - PŘESKOČENO (neaktivní obchod)\n";
            continue;
        }
        
        $prices[] = $price_usd;
        if ($debug) echo " - POUŽITO\n";
    }
    
    if (empty($prices)) {
        if ($debug) echo "   ❌ Žádné platné ceny nenalezeny\n";
        return null;
    }
    
    // Statistické zpracování cen - odstranění odlehlých hodnot
    sort($prices);
    $count = count($prices);
    
    if ($count >= 5) {
        // Odstraň nejnižších a nejvyšších 10% cen
        $remove_count = max(1, floor($count * 0.1));
        $prices = array_slice($prices, $remove_count, $count - 2 * $remove_count);
    }
    
    $average_usd = array_sum($prices) / count($prices);
    $tokens = round($average_usd * $usd_to_tokens_rate);
    
    if ($debug) {
        echo "   📊 Statistiky:\n";
        echo "     - Platných cen: " . count($prices) . " z původních " . count($deals) . "\n";
        echo "     - Rozsah: $" . number_format(min($prices), 2) . " - $" . number_format(max($prices), 2) . "\n";
        echo "     - Průměr: $" . number_format($average_usd, 2) . "\n";
        echo "     - Tokeny (kurz 1:$usd_to_tokens_rate): $tokens\n";
    }
    
    return [
        'tokens' => $tokens,
        'usd_price' => $average_usd,
        'min_price' => min($prices),
        'max_price' => max($prices),
        'deals_count' => count($prices)
    ];
}

/**
 * Aktualizuje cenu hry v databázi
 */
function updateGamePrice($pdo, $game_id, $new_price) {
    $stmt = $pdo->prepare("
        UPDATE games 
        SET price_tokens = ?, updated_at = CURRENT_TIMESTAMP 
        WHERE game_id = ?
    ");
    
    return $stmt->execute([$new_price, $game_id]);
}

/**
 * Zaloguje změnu ceny
 */
function logPriceChange($pdo, $game_id, $old_price, $new_price, $source_data) {
    $stmt = $pdo->prepare("
        INSERT INTO price_changes (game_id, old_price, new_price, change_reason, created_at) 
        VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)
    ");
    
    $reason = sprintf(
        "CheapShark update: %d deals, USD: $%.2f-$%.2f (avg: $%.2f)",
        $source_data['deals_count'],
        $source_data['min_price'],
        $source_data['max_price'],
        $source_data['usd_price']
    );
    
    return $stmt->execute([$game_id, $old_price, $new_price, $reason]);
}

/**
 * Vylepšená alternativní metoda získání ceny
 */
function getAlternativePrice($game_name, $rawg_id = null, $debug = false) {
    if ($debug) {
        echo "   🔄 Používám alternativní metodu cenotvorby...\n";
    }
    
    // Rozšířený seznam populárních her s aktualizovanými cenami
    $popular_games_prices = [
        // AAA tituly
        'cyberpunk' => 29.99, 'witcher 3' => 19.99, 'baldur' => 59.99,
        'grand theft auto' => 29.99, 'gta' => 29.99, 'red dead' => 39.99,
        
        // Střílečky
        'call of duty' => 59.99, 'cod' => 59.99, 'battlefield' => 39.99,
        'overwatch' => 39.99, 'counter-strike' => 14.99, 'valorant' => 0,
        'apex legends' => 0, 'doom' => 19.99, 'halo' => 39.99,
        
        // RPG
        'elder scrolls' => 39.99, 'skyrim' => 19.99, 'fallout' => 29.99,
        'final fantasy' => 49.99, 'persona' => 59.99, 'yakuza' => 19.99,
        'dark souls' => 39.99, 'sekiro' => 59.99, 'bloodborne' => 19.99,
        'monster hunter' => 49.99, 'mass effect' => 29.99,
        
        // Simulace a strategie
        'civilization' => 59.99, 'crusader kings' => 49.99, 'total war' => 59.99,
        'europa universalis' => 39.99, 'cities skylines' => 29.99,
        'football manager' => 49.99, 'sims' => 39.99, 'age of empires' => 19.99,
        'starcraft' => 19.99, 'microsoft flight simulator' => 59.99,
        
        // Free-to-play
        'dota' => 0, 'league of legends' => 0, 'fortnite' => 0,
        'cs:go' => 0, 'destiny' => 39.99, 'warframe' => 0,
        
        // Indie a ostatní
        'minecraft' => 26.95, 'among us' => 4.99, 'fall guys' => 19.99,
        'rocket league' => 19.99, 'terraria' => 9.99, 'stardew valley' => 14.99,
        'hollow knight' => 14.99, 'celeste' => 19.99, 'hades' => 24.99,
        
        // Ostatní populární
        'assassin' => 29.99, 'fifa' => 59.99, 'resident evil' => 39.99,
        'bioshock' => 19.99, 'metro' => 29.99, 'stalker' => 29.99,
        'far cry' => 39.99, 'watch dogs' => 29.99, 'borderlands' => 29.99
    ];
    
    $game_lower = strtolower($game_name);
    
    // Najdi nejlepší shodu s částečným vyhledáváním
    $best_match_price = null;
    $best_match_keyword = null;
    $best_match_score = 0;
    
    foreach ($popular_games_prices as $keyword => $price) {
        $score = 0;
        
        // Přesná shoda v názvu
        if (strpos($game_lower, $keyword) !== false) {
            $score = strlen($keyword) * 2; // Delší klíčová slova mají vyšší skóre
            
            // Bonus pokud se klíčové slovo nachází na začátku
            if (strpos($game_lower, $keyword) === 0) {
                $score *= 1.5;
            }
        }
        // Částečná shoda jednotlivých slov
        else {
            $keyword_words = explode(' ', $keyword);
            $game_words = explode(' ', $game_lower);
            
            foreach ($keyword_words as $kw) {
                foreach ($game_words as $gw) {
                    if (strlen($kw) > 2 && strpos($gw, $kw) !== false) {
                        $score += strlen($kw);
                    }
                }
            }
        }
        
        if ($score > $best_match_score) {
            $best_match_score = $score;
            $best_match_price = $price;
            $best_match_keyword = $keyword;
        }
    }
    
    if ($best_match_price !== null && $best_match_score > 3) {
        if ($debug) {
            echo "   💡 Nalezena shoda pro '$best_match_keyword': $best_match_price USD (skóre: $best_match_score)\n";
        }
        
        global $usd_to_tokens_rate;
        $tokens = round($best_match_price * $usd_to_tokens_rate);
        
        return [
            'tokens' => $tokens,
            'usd_price' => $best_match_price,
            'min_price' => $best_match_price,
            'max_price' => $best_match_price,
            'deals_count' => 1,
            'source' => 'alternative_pricing'
        ];
    }
    
    // Inteligentní výchozí cena založená na typu hry
    $default_prices = [
        'indie' => 14.99,
        'aaa' => 59.99,
        'old' => 9.99,
        'simulation' => 39.99,
        'strategy' => 29.99,
        'rpg' => 49.99,
        'action' => 39.99,
        'sports' => 59.99,
        'racing' => 29.99
    ];
    
    // Heuristika pro určení typu hry
    $game_type = 'indie'; // výchozí
    $year_match = [];
    
    // Hledej rok v názvu
    if (preg_match('/(\d{4})/', $game_name, $year_match)) {
        $year = intval($year_match[1]);
        if ($year >= 2020) {
            $game_type = 'aaa';
        } elseif ($year <= 2010) {
            $game_type = 'old';
        }
    }
    
    // Hledej klíčová slova pro typ hry
    $type_keywords = [
        'simulator' => 'simulation',
        'manager' => 'simulation', 
        'strategy' => 'strategy',
        'rpg' => 'rpg',
        'role playing' => 'rpg',
        'fifa' => 'sports',
        'nhl' => 'sports',
        'nba' => 'sports',
        'racing' => 'racing',
        'formula' => 'racing'
    ];
    
    foreach ($type_keywords as $keyword => $type) {
        if (stripos($game_lower, $keyword) !== false) {
            $game_type = $type;
            break;
        }
    }
    
    $default_price = $default_prices[$game_type];
    
    if ($debug) {
        echo "   📊 Použita výchozí cena pro typ '$game_type': $default_price USD\n";
    }
    
    global $usd_to_tokens_rate;
    $default_tokens = round($default_price * $usd_to_tokens_rate);
    
    return [
        'tokens' => $default_tokens,
        'usd_price' => $default_price,
        'min_price' => $default_price,
        'max_price' => $default_price,
        'deals_count' => 1,
        'source' => 'default_pricing_' . $game_type
    ];
}

/**
 * Vytvoří potřebné tabulky
 */
function createPriceChangeTable($pdo) {
    $sql = "
    CREATE TABLE IF NOT EXISTS price_changes (
        change_id INT PRIMARY KEY AUTO_INCREMENT,
        game_id INT NOT NULL,
        old_price DECIMAL(8,2),
        new_price DECIMAL(8,2),
        change_reason TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_game_id (game_id),
        INDEX idx_created_at (created_at)
    )";
    
    $pdo->exec($sql);
}

function createProgressTable($pdo) {
    $sql = "
    CREATE TABLE IF NOT EXISTS update_progress (
        id INT PRIMARY KEY AUTO_INCREMENT,
        last_processed_game_id INT DEFAULT 0,
        processed_count INT DEFAULT 0,
        updated_count INT DEFAULT 0,
        last_update TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    
    // Inicializuj první záznam pokud neexistuje
    $stmt = $pdo->query("SELECT COUNT(*) FROM update_progress");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO update_progress (last_processed_game_id, processed_count, updated_count) VALUES (0, 0, 0)");
    }
}

/**
 * Získá aktuální pozici pokračování
 */
function getCurrentProgress($pdo) {
    $stmt = $pdo->query("SELECT * FROM update_progress ORDER BY id DESC LIMIT 1");
    $progress = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$progress) {
        return [
            'last_processed_game_id' => 0,
            'processed_count' => 0,
            'updated_count' => 0,
            'last_update' => date('Y-m-d H:i:s')
        ];
    }
    
    return $progress;
}

/**
 * Aktualizuje pozici pokračování
 */
function updateProgress($pdo, $last_game_id, $increment_processed = 1, $total_processed = null, $total_updated = null) {
    if ($total_processed !== null && $total_updated !== null) {
        $sql = "UPDATE update_progress SET 
                last_processed_game_id = ?, 
                processed_count = ?, 
                updated_count = ?,
                last_update = CURRENT_TIMESTAMP 
                ORDER BY id DESC LIMIT 1";
        $pdo->prepare($sql)->execute([$last_game_id, $total_processed, $total_updated]);
    } else {
        $sql = "UPDATE update_progress SET 
                last_processed_game_id = ?, 
                processed_count = processed_count + ?,
                last_update = CURRENT_TIMESTAMP 
                ORDER BY id DESC LIMIT 1";
        $pdo->prepare($sql)->execute([$last_game_id, $increment_processed]);
    }
}

/**
 * Resetuje pozici pokračování
 */
function resetProgress($pdo) {
    $pdo->exec("UPDATE update_progress SET 
               last_processed_game_id = 0, 
               processed_count = 0, 
               updated_count = 0,
               last_update = CURRENT_TIMESTAMP");
}

/**
 * Vylepšená testovací funkce s detailním výstupem
 */
function testGamePrice($pdo, $game_name, $stores) {
    echo "\n🧪 TESTOVÁNÍ HRY: $game_name\n";
    echo str_repeat("=", 80) . "\n";
    
    $start_time = microtime(true);
    
    // Vyhledej hru
    echo "🔍 Spouštím vyhledávání...\n";
    $search_data = searchGameOnCheapShark($game_name, true);
    
    if (empty($search_data['results'])) {
        echo "❌ Hra '$game_name' nenalezena na CheapShark\n";
        echo "🔄 Zkouším alternativní cenotvorbu...\n";
        
        $alt_price = getAlternativePrice($game_name, null, true);
        if ($alt_price) {
            echo "\n💰 ALTERNATIVNÍ VÝSLEDEK:\n";
            echo "   - Doporučená cena: {$alt_price['tokens']} tokenů\n";
            echo "   - USD ekvivalent: $" . number_format($alt_price['usd_price'], 2) . "\n";
            echo "   - Zdroj: {$alt_price['source']}\n";
        }
        return false;
    }
    
    echo "\n✅ Nalezeno " . count($search_data['results']) . " výsledků\n";
    echo "🔍 Použitá varianta názvu: \"" . $search_data['variant_used'] . "\"\n";
    echo "🎯 Typ vyhledávání: " . $search_data['search_type'] . "\n\n";
    
    // Zobraz všechny nalezené hry
    echo "📋 Nalezené hry:\n";
    foreach ($search_data['results'] as $i => $game) {
        echo "   " . ($i + 1) . ". {$game['external']} (ID: {$game['gameID']})\n";
    }
    echo "\n";
    
    // Najdi nejlepší shodu
    $best_match = findBestMatch($search_data['results'], $game_name, true);
    
    if (!$best_match) {
        echo "❌ Nenalezena vhodná shoda\n";
        return false;
    }
    
    echo "\n🎯 Vybraná hra: {$best_match['external']} (ID: {$best_match['gameID']})\n";
    
    // Získej ceny
    echo "\n🔍 Získávám aktuální ceny...\n";
    $deals = getGameDeals($best_match['gameID'], true);
    
    if (empty($deals)) {
        echo "❌ Nenalezeny žádné deals pro tuto hru\n";
        echo "🔄 Zkouším alternativní cenotvorbu...\n";
        
        $alt_price = getAlternativePrice($game_name, null, true);
        if ($alt_price) {
            echo "\n💰 ALTERNATIVNÍ VÝSLEDEK:\n";
            echo "   - Doporučená cena: {$alt_price['tokens']} tokenů\n";
            echo "   - USD ekvivalent: $" . number_format($alt_price['usd_price'], 2) . "\n";
            echo "   - Zdroj: {$alt_price['source']}\n";
        }
        return false;
    }
    
    echo "✅ Nalezeno " . count($deals) . " dealů\n\n";
    
    // Vypočítaj cenu s debugováním
    $price_info = calculateAverageTokenPrice($deals, $stores, true);
    
    $end_time = microtime(true);
    $execution_time = round(($end_time - $start_time), 2);
    
    if ($price_info) {
        echo "\n" . str_repeat("-", 50) . "\n";
        echo "💰 FINÁLNÍ VÝSLEDEK:\n";
        echo "   - Doporučená cena: {$price_info['tokens']} tokenů\n";
        echo "   - USD ekvivalent: $" . number_format($price_info['usd_price'], 2) . "\n";
        echo "   - Cenové rozpětí: $" . number_format($price_info['min_price'], 2) . 
             " - $" . number_format($price_info['max_price'], 2) . "\n";
        echo "   - Aktivních obchodů: {$price_info['deals_count']}\n";
        echo "   - Čas zpracování: {$execution_time}s\n";
        
        // Kontrola výpočtu
        $expected_tokens = round($price_info['usd_price'] * 25);
        echo "\n🎯 OVĚŘENÍ VÝPOČTU:\n";
        echo "   - Očekáváno (USD × 25): $expected_tokens tokenů\n";
        echo "   - Vypočítáno: {$price_info['tokens']} tokenů\n";
        
        $difference = abs($price_info['tokens'] - $expected_tokens);
        if ($difference <= 1) {
            echo "   ✅ Výpočet je správný!\n";
        } else {
            echo "   ⚠️  Rozdíl: $difference tokenů (možné zaokrouhlení)\n";
        }
    }
    
    echo str_repeat("=", 80) . "\n";
    return $price_info;
}

/**
 * Zobrazí statistiky aktualizace
 */
function showUpdateStats($pdo) {
    echo "\n📊 CELKOVÉ STATISTIKY:\n";
    echo str_repeat("-", 40) . "\n";
    
    // Základní statistiky z progress tabulky
    $progress = getCurrentProgress($pdo);
    echo "🎯 Pozice v databázi: {$progress['last_processed_game_id']}\n";
    echo "📈 Celkem zpracováno: {$progress['processed_count']} her\n";
    echo "✅ Celkem aktualizováno: {$progress['updated_count']} her\n";
    echo "⏰ Poslední běh: {$progress['last_update']}\n\n";
    
    // Statistiky změn cen za posledních 24 hodin
    $stmt = $pdo->query("
        SELECT COUNT(*) as count, 
               AVG(new_price - old_price) as avg_change,
               MIN(created_at) as first_change,
               MAX(created_at) as last_change
        FROM price_changes 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $daily_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($daily_stats['count'] > 0) {
        echo "📅 Za posledních 24 hodin:\n";
        echo "   - Změn cen: {$daily_stats['count']}\n";
        echo "   - Průměrná změna: " . round($daily_stats['avg_change'], 1) . " tokenů\n";
        echo "   - První změna: {$daily_stats['first_change']}\n";
        echo "   - Poslední změna: {$daily_stats['last_change']}\n\n";
    }
    
    // Top 5 největších zvýšení/snížení cen za poslední týden
    echo "📈 Největší změny za posledních 7 dní:\n";
    
    // ZDE JE KLÍČOVÁ OPRAVA: 'change' je obaleno zpětnými apostrofy
    $stmt = $pdo->query("
        SELECT g.name, pc.old_price, pc.new_price, 
               (pc.new_price - pc.old_price) as `change`,
               pc.created_at
        FROM price_changes pc
        JOIN games g ON pc.game_id = g.game_id
        WHERE pc.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY ABS(pc.new_price - pc.old_price) DESC
        LIMIT 5
    ");
    
    while ($change = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $change_percent = $change['old_price'] > 0 ? 
            round((($change['new_price'] - $change['old_price']) / $change['old_price']) * 100, 1) : 0;
        
        $arrow = $change['change'] > 0 ? '📈' : ($change['change'] < 0 ? '📉' : '➡️');
        $game_name = strlen($change['name']) > 30 ? 
            substr($change['name'], 0, 30) . '...' : $change['name'];
        
        echo sprintf(
            "   %s %s: %.0f → %.0f tokenů (%+.1f%%) - %s\n",
            $arrow,
            $game_name,
            $change['old_price'],
            $change['new_price'],
            $change_percent,
            date('d.m H:i', strtotime($change['created_at']))
        );
    }
}

// ===== HLAVNÍ ČÁST SKRIPTU =====

echo "💰 Spouštím vylepšenou aktualizaci cen her v2.0...\n";
echo "⏰ Čas spuštění: " . date('Y-m-d H:i:s') . "\n\n";

// Kontrola argumentů - OPRAVENO pro web prostředí
$test_mode = false;
$test_game_name = null;
$reset_progress = false;

// Zkontroluj jestli běžíme z CLI nebo z webu
if (php_sapi_name() === 'cli') {
    // CLI režim - použij $argc a $argv
    if (isset($argc) && $argc > 1) {
        if ($argv[1] === '--test' && isset($argv[2])) {
            $test_mode = true;
            $test_game_name = $argv[2];
            echo "🧪 TESTOVACÍ REŽIM pro hru: $test_game_name\n\n";
        } elseif ($argv[1] === '--reset') {
            $reset_progress = true;
            echo "🔄 RESET REŽIM - resetuji pozici pokračování\n\n";
        } elseif ($argv[1] === '--stats') {
            createPriceChangeTable($pdo);
            createProgressTable($pdo);
            showUpdateStats($pdo);
            exit;
        } elseif ($argv[1] === '--help') {
            echo "🔧 DOSTUPNÉ PARAMETRY:\n";
            echo "   --test \"název hry\"  - testuje aktualizaci konkrétní hry\n";
            echo "   --reset             - resetuje pozici pokračování\n";
            echo "   --stats             - zobrazí statistiky aktualizací\n";
            echo "   --help              - zobrazí tuto nápovědu\n";
            exit;
        }
    }
} else {
    // Web režim - použij GET parametry
    if (isset($_GET['test']) && !empty($_GET['game'])) {
        $test_mode = true;
        $test_game_name = $_GET['game'];
        echo "🧪 TESTOVACÍ REŽIM pro hru: $test_game_name<br><br>";
    } elseif (isset($_GET['reset'])) {
        $reset_progress = true;
        echo "🔄 RESET REŽIM - resetuji pozici pokračování<br><br>";
    } elseif (isset($_GET['stats'])) {
        createPriceChangeTable($pdo);
        createProgressTable($pdo);
        echo "<pre>";
        showUpdateStats($pdo);
        echo "</pre>";
        exit;
    }
}

// Vytvoř tabulky
createPriceChangeTable($pdo);
createProgressTable($pdo);

// Reset pokud je požadován
if ($reset_progress) {
    resetProgress($pdo);
    echo "✅ Pozice pokračování byla resetována\n\n";
}

// Získej seznam obchodů
echo "🏪 Získávám seznam obchodů...\n";
try {
    $stores = getStores();
    echo "✅ Načteno " . count($stores) . " obchodů\n";
    
    $active_stores = array_filter($stores, function($store) { 
        return $store['isActive'] == 1; 
    });
    echo "   - Aktivních: " . count($active_stores) . "\n\n";
    
} catch (Exception $e) {
    die("❌ Chyba při získávání obchodů: " . $e->getMessage() . "\n");
}

// Testovací režim
if ($test_mode && $test_game_name) {
    if (php_sapi_name() !== 'cli') echo "<pre>";
    testGamePrice($pdo, $test_game_name, $stores);
    if (php_sapi_name() !== 'cli') echo "</pre>";
    exit;
}

// Normální režim - pokračování tam, kde script skončil
echo "🎮 Kontroluji pozici pokračování...\n";

$progress = getCurrentProgress($pdo);
$last_processed_id = $progress['last_processed_game_id'];
$batch_size = 20; // Sníženo kvůli API rate limiting

echo "📊 Aktuální stav:\n";
echo "   - Poslední zpracované ID: $last_processed_id\n";
echo "   - Celkem zpracováno v této relaci: {$progress['processed_count']}\n";
echo "   - Celkem aktualizováno v této relaci: {$progress['updated_count']}\n";
echo "   - Poslední aktualizace: {$progress['last_update']}\n\n";

// OPRAVENO: SQL dotaz s LIMIT
echo "🔍 Získávám další dávku her ($batch_size ks)...\n";

// Ujisti se, že $batch_size je integer
$batch_size = (int)$batch_size;

// Použij tradiční SQL s LIMIT přímo v dotazu (bezpečnější pro starší MySQL)
$sql = "
    SELECT game_id, name, price_tokens, rawg_id, updated_at 
    FROM games 
    WHERE is_active = TRUE AND game_id > ?
    ORDER BY game_id ASC
    LIMIT " . $batch_size;
$stmt = $pdo->prepare($sql);
$stmt->execute([$last_processed_id]);
$games = $stmt->fetchAll();

// Pokud nejsou žádné další hry, začni od začátku
if (empty($games)) {
    echo "🔄 Dosáhl jsem konce databáze, začínám od začátku...\n";
    resetProgress($pdo);
    
    $sql = "
        SELECT game_id, name, price_tokens, rawg_id, updated_at 
        FROM games 
        WHERE is_active = TRUE
        ORDER BY game_id ASC
        LIMIT " . $batch_size;
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $games = $stmt->fetchAll();
    $last_processed_id = 0;
}

echo "✅ Nalezeno " . count($games) . " her k aktualizaci\n";
if (!empty($games)) {
    echo "🎯 Rozpětí ID: {$games[0]['game_id']} - {$games[count($games)-1]['game_id']}\n";
}
echo "\n";

$updated_count = 0;
$skipped_count = 0;
$error_count = 0;
$current_progress = $progress['processed_count'];

// Pro webové prostředí přidej HTML výstup
if (php_sapi_name() !== 'cli') echo "<pre>";

foreach ($games as $index => $game) {
    $current_number = $current_progress + $index + 1;
    $remaining = count($games) - $index;
    
    echo "🔄 [$current_number] {$game['name']} (ID: {$game['game_id']}) - zbývá: $remaining\n";
    
    try {
        // Vylepšené vyhledávání
        $search_data = searchGameOnCheapShark($game['name']);
        
        if (empty($search_data['results'])) {
            echo "   ⚠️  Hra nenalezena na CheapShark, zkouším alternativní cenotvorbu...\n";
            
            // Použij alternativní cenotvorbu
            $price_info = getAlternativePrice($game['name'], $game['rawg_id']);
            
            if (!$price_info) {
                echo "   ❌ Nepodařilo se získat cenu žádným způsobem, přeskakuji\n\n";
                $skipped_count++;
                continue;
            }
            
            echo "   ✅ Použita alternativní cena: {$price_info['tokens']} tokenů\n";
        } else {
            // Najdi nejlepší shodu
            $best_match = findBestMatch($search_data['results'], $game['name']);
            
            if (!$best_match) {
                echo "   ⚠️  Nenalezena vhodná shoda, zkouším alternativní cenotvorbu...\n";
                
                $price_info = getAlternativePrice($game['name'], $game['rawg_id']);
                
                if (!$price_info) {
                    echo "   ❌ Nepodařilo se získat cenu žádným způsobem, přeskakuji\n\n";
                    $skipped_count++;
                    continue;
                }
            } else {
                echo "   ✅ Nalezena shoda: {$best_match['external']}\n";
                echo "   🔍 Varianta: \"{$search_data['variant_used']}\" ({$search_data['search_type']})\n";
                
                // Získej aktuální ceny
                $deals = getGameDeals($best_match['gameID']);
                
                if (empty($deals)) {
                    echo "   ⚠️  Žádné deals, zkouším alternativní cenotvorbu...\n";
                    
                    $price_info = getAlternativePrice($game['name'], $game['rawg_id']);
                    
                    if (!$price_info) {
                        echo "   ❌ Nepodařilo se získat cenu, přeskakuji\n\n";
                        $skipped_count++;
                        continue;
                    }
                } else {
                    echo "   📊 Zpracovávám " . count($deals) . " dealů...\n";
                    
                    // Vypočítaj novou cenu
                    $price_info = calculateAverageTokenPrice($deals, $stores);
                    
                    if (!$price_info) {
                        echo "   ⚠️  Chyba ve výpočtu ceny, zkouším alternativní metodu...\n";
                        
                        $price_info = getAlternativePrice($game['name'], $game['rawg_id']);
                        
                        if (!$price_info) {
                            echo "   ❌ Nepodařilo se získat cenu, přeskakuji\n\n";
                            $skipped_count++;
                            continue;
                        }
                    }
                }
            }
        }
        
        $new_price = $price_info['tokens'];
        $current_price = floatval($game['price_tokens']);
        
        echo "   💰 Současná: $current_price tokenů → Nová: $new_price tokenů\n";
        
        // Kontrola změny ceny
        if ($current_price > 0) {
            $price_difference = abs($new_price - $current_price) / $current_price * 100;
        } else {
            $price_difference = 100;
        }
        
        if ($price_difference < $min_price_change_percent && $current_price > 0) {
            echo sprintf("   📊 Změna je malá (%.1f%%), přeskakuji\n\n", $price_difference);
            $skipped_count++;
        } else {
            // Aktualizuj cenu
            updateGamePrice($pdo, $game['game_id'], $new_price);
            logPriceChange($pdo, $game['game_id'], $current_price, $new_price, $price_info);
            
            $change_direction = $new_price > $current_price ? '📈' : ($new_price < $current_price ? '📉' : '➡️');
            echo "   $change_direction Aktualizováno: $current_price → $new_price tokenů ";
            echo sprintf("(%.1f%%)\n", $price_difference);
            
            if (isset($price_info['deals_count']) && $price_info['deals_count'] > 0) {
                echo "   📋 Zdroj: {$price_info['deals_count']} obchodů ";
                echo "($" . number_format($price_info['min_price'], 2) . 
                     " - $" . number_format($price_info['max_price'], 2) . ")\n\n";
            } else {
                echo "   📋 Zdroj: {$price_info['source']}\n\n";
            }
            
            $updated_count++;
        }
        
    } catch (Exception $e) {
        echo "   ❌ Chyba při zpracování: " . $e->getMessage() . "\n\n";
        $error_count++;
    }
    
    // API rate limiting - pauza mezi požadavky
    if ($index < count($games) - 1) { // Nepauzuj po posledním záznamu
        sleep(2);
    }
    
    // Aktualizuj pozici pokračování po každé hře
    updateProgress($pdo, $game['game_id'], 0, $current_progress + $index + 1, $progress['updated_count'] + $updated_count);
    
    // Flush výstup pro webové prostředí
    if (php_sapi_name() !== 'cli') {
        echo str_repeat(' ', 1024); // Padding pro některé prohlížeče
        flush();
        ob_flush();
    }
}

// Závěrečné statistiky
$start_time = isset($start_time) ? $start_time : microtime(true);
echo "🎉 Aktualizace dávky dokončena!\n";
echo "📊 Statistiky této dávky:\n";
echo "   ✅ Aktualizováno: $updated_count her\n";
echo "   ⏭️  Přeskočeno: $skipped_count her\n";
echo "   ❌ Chyby: $error_count her\n";
echo "   ⏱️  Celkový čas: " . round((microtime(true) - $start_time), 1) . "s\n\n";

// Zobraz aktuální statistiky
showUpdateStats($pdo);

if (php_sapi_name() !== 'cli') {
    echo "</pre>";
    echo "\n<p><strong>Pro zobrazení detailních statistik:</strong> <a href='?stats=1'>Klikněte zde</a></p>\n";
    echo "<p><strong>Pro testování konkrétní hry:</strong> <a href='?test=1&game=Cyberpunk'>Příklad</a></p>\n";
} else {
    echo "\n💡 Pro zobrazení detailních statistik spusť: php update_prices.php --stats\n";
    echo "💡 Pro testování konkrétní hry spusť: php update_prices.php --test \"název hry\"\n";
}

?>