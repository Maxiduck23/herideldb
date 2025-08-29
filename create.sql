--
-- Databáze: `heridelwzcz8133`
--

-- --------------------------------------------------------

--
-- Struktura tabulky `games`
--
CREATE TABLE `games` (
  `game_id` int NOT NULL,
  `rawg_id` int DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb3_unicode_ci,
  `price_tokens` decimal(8,2) NOT NULL,
  `publisher_id` int DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `image_url` varchar(500) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `game_categories`
--
CREATE TABLE `game_categories` (
  `category_id` int NOT NULL,
  `user_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb3_unicode_ci,
  `color_hex` varchar(7) COLLATE utf8mb3_unicode_ci DEFAULT '#007bff',
  `icon` varchar(50) COLLATE utf8mb3_unicode_ci DEFAULT 'folder',
  `display_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `game_genres`
--
CREATE TABLE `game_genres` (
  `game_id` int NOT NULL,
  `genre_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `game_keys`
--
CREATE TABLE `game_keys` (
  `key_id` int NOT NULL,
  `game_id` int NOT NULL,
  `key_code` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `is_sold` tinyint(1) DEFAULT '0',
  `sold_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `game_screenshots`
--
CREATE TABLE `game_screenshots` (
  `screenshot_id` int NOT NULL,
  `game_id` int NOT NULL,
  `image_url` varchar(500) COLLATE utf8mb3_unicode_ci NOT NULL,
  `display_order` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `genres`
--
CREATE TABLE `genres` (
  `genre_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb3_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `key_views`
--
CREATE TABLE `key_views` (
  `view_id` int NOT NULL,
  `user_id` int NOT NULL,
  `key_id` int NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb3_unicode_ci,
  `viewed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `library_categories`
--
CREATE TABLE `library_categories` (
  `library_id` int NOT NULL,
  `category_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `orders`
--
CREATE TABLE `orders` (
  `order_id` int NOT NULL,
  `user_id` int NOT NULL,
  `total_tokens` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','cancelled','refunded') COLLATE utf8mb3_unicode_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `payment_method` varchar(50) COLLATE utf8mb3_unicode_ci DEFAULT 'card'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `order_items`
--
CREATE TABLE `order_items` (
  `item_id` int NOT NULL,
  `order_id` int NOT NULL,
  `game_id` int NOT NULL,
  `key_id` int NOT NULL,
  `tokens_spent` decimal(8,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `price_changes`
--
CREATE TABLE `price_changes` (
  `change_id` int NOT NULL,
  `game_id` int NOT NULL,
  `old_price` decimal(8,2) DEFAULT NULL,
  `new_price` decimal(8,2) DEFAULT NULL,
  `change_reason` text COLLATE utf8mb3_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `publishers`
--
CREATE TABLE `publishers` (
  `publisher_id` int NOT NULL,
  `name` varchar(150) COLLATE utf8mb3_unicode_ci NOT NULL,
  `website` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb3_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `token_transactions`
--
CREATE TABLE `token_transactions` (
  `transaction_id` int NOT NULL,
  `user_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `transaction_type` enum('purchase','admin_add','spend','refund') COLLATE utf8mb3_unicode_ci NOT NULL,
  `reference_order_id` int DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `update_progress`
--
CREATE TABLE `update_progress` (
  `id` int NOT NULL,
  `last_processed_game_id` int DEFAULT '0',
  `processed_count` int DEFAULT '0',
  `updated_count` int DEFAULT '0',
  `last_update` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `users`
--
CREATE TABLE `users` (
  `user_id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb3_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb3_unicode_ci NOT NULL,
  `tokens_balance` decimal(10,2) DEFAULT '0.00',
  `is_admin` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `user_library`
--
CREATE TABLE `user_library` (
  `library_id` int NOT NULL,
  `user_id` int NOT NULL,
  `game_id` int NOT NULL,
  `key_id` int NOT NULL,
  `purchase_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `last_accessed` timestamp NULL DEFAULT NULL,
  `play_time_hours` decimal(8,2) DEFAULT '0.00',
  `is_favorite` tinyint(1) DEFAULT '0',
  `notes` text COLLATE utf8mb3_unicode_ci,
  `rating` tinyint DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

-- --------------------------------------------------------

--
-- Struktura tabulky `user_wishlist`
--
CREATE TABLE `user_wishlist` (
  `wishlist_id` int NOT NULL,
  `user_id` int NOT NULL,
  `game_id` int NOT NULL,
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

--
-- Indexy pro exportované tabulky
--

--
-- Indexy pro tabulku `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`game_id`),
  ADD UNIQUE KEY `rawg_id` (`rawg_id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `publisher_id` (`publisher_id`),
  ADD KEY `idx_games_active_price` (`is_active`,`price_tokens`),
  ADD KEY `idx_games_slug` (`slug`);

--
-- Indexy pro tabulku `game_categories`
--
ALTER TABLE `game_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `unique_user_category` (`user_id`,`name`),
  ADD KEY `idx_user_categories` (`user_id`,`display_order`);

--
-- Indexy pro tabulku `game_genres`
--
ALTER TABLE `game_genres`
  ADD PRIMARY KEY (`game_id`,`genre_id`),
  ADD KEY `genre_id` (`genre_id`);

--
-- Indexy pro tabulku `game_keys`
--
ALTER TABLE `game_keys`
  ADD PRIMARY KEY (`key_id`),
  ADD UNIQUE KEY `key_code` (`key_code`),
  ADD KEY `idx_game_keys_available` (`game_id`,`is_sold`);

--
-- Indexy pro tabulku `game_screenshots`
--
ALTER TABLE `game_screenshots`
  ADD PRIMARY KEY (`screenshot_id`),
  ADD KEY `game_id` (`game_id`);

--
-- Indexy pro tabulku `genres`
--
ALTER TABLE `genres`
  ADD PRIMARY KEY (`genre_id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexy pro tabulku `key_views`
--
ALTER TABLE `key_views`
  ADD PRIMARY KEY (`view_id`),
  ADD KEY `idx_key_views_user` (`user_id`),
  ADD KEY `idx_key_views_key` (`key_id`),
  ADD KEY `idx_key_views_date` (`viewed_at`),
  ADD KEY `idx_key_views_security` (`user_id`,`key_id`,`viewed_at`);

--
-- Indexy pro tabulku `library_categories`
--
ALTER TABLE `library_categories`
  ADD PRIMARY KEY (`library_id`,`category_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `idx_library_categories_lookup` (`library_id`,`category_id`);

--
-- Indexy pro tabulku `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `idx_orders_user_date` (`user_id`,`created_at`);

--
-- Indexy pro tabulku `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD UNIQUE KEY `key_id` (`key_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `game_id` (`game_id`);

--
-- Indexy pro tabulku `price_changes`
--
ALTER TABLE `price_changes`
  ADD PRIMARY KEY (`change_id`),
  ADD KEY `game_id` (`game_id`);

--
-- Indexy pro tabulku `publishers`
--
ALTER TABLE `publishers`
  ADD PRIMARY KEY (`publisher_id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexy pro tabulku `token_transactions`
--
ALTER TABLE `token_transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `reference_order_id` (`reference_order_id`),
  ADD KEY `idx_token_transactions_user` (`user_id`);

--
-- Indexy pro tabulku `update_progress`
--
ALTER TABLE `update_progress`
  ADD PRIMARY KEY (`id`);

--
-- Indexy pro tabulku `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexy pro tabulku `user_library`
--
ALTER TABLE `user_library`
  ADD PRIMARY KEY (`library_id`),
  ADD UNIQUE KEY `key_id` (`key_id`),
  ADD UNIQUE KEY `unique_user_key` (`user_id`,`key_id`),
  ADD KEY `game_id` (`game_id`),
  ADD KEY `idx_user_library` (`user_id`),
  ADD KEY `idx_library_favorites` (`user_id`,`is_favorite`),
  ADD KEY `idx_library_recent` (`user_id`,`last_accessed`),
  ADD KEY `idx_user_library_composite` (`user_id`,`is_favorite`,`last_accessed`);

--
-- Indexy pro tabulku `user_wishlist`
--
ALTER TABLE `user_wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`game_id`),
  ADD KEY `game_id` (`game_id`);

--
-- AUTO_INCREMENT pro tabulky
--

--
-- AUTO_INCREMENT pro tabulku `games`
--
ALTER TABLE `games`
  MODIFY `game_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `game_categories`
--
ALTER TABLE `game_categories`
  MODIFY `category_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `game_keys`
--
ALTER TABLE `game_keys`
  MODIFY `key_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `game_screenshots`
--
ALTER TABLE `game_screenshots`
  MODIFY `screenshot_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `genres`
--
ALTER TABLE `genres`
  MODIFY `genre_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `key_views`
--
ALTER TABLE `key_views`
  MODIFY `view_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `price_changes`
--
ALTER TABLE `price_changes`
  MODIFY `change_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `publishers`
--
ALTER TABLE `publishers`
  MODIFY `publisher_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `token_transactions`
--
ALTER TABLE `token_transactions`
  MODIFY `transaction_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `update_progress`
--
ALTER TABLE `update_progress`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `user_library`
--
ALTER TABLE `user_library`
  MODIFY `library_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pro tabulku `user_wishlist`
--
ALTER TABLE `user_wishlist`
  MODIFY `wishlist_id` int NOT NULL AUTO_INCREMENT;

--
-- Omezení pro exportované tabulky
--

--
-- Omezení pro tabulku `games`
--
ALTER TABLE `games`
  ADD CONSTRAINT `games_ibfk_1` FOREIGN KEY (`publisher_id`) REFERENCES `publishers` (`publisher_id`) ON DELETE SET NULL;

--
-- Omezení pro tabulku `game_categories`
--
ALTER TABLE `game_categories`
  ADD CONSTRAINT `game_categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `game_genres`
--
ALTER TABLE `game_genres`
  ADD CONSTRAINT `game_genres_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `game_genres_ibfk_2` FOREIGN KEY (`genre_id`) REFERENCES `genres` (`genre_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `game_keys`
--
ALTER TABLE `game_keys`
  ADD CONSTRAINT `game_keys_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `game_screenshots`
--
ALTER TABLE `game_screenshots`
  ADD CONSTRAINT `game_screenshots_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `key_views`
--
ALTER TABLE `key_views`
  ADD CONSTRAINT `key_views_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `key_views_ibfk_2` FOREIGN KEY (`key_id`) REFERENCES `game_keys` (`key_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `library_categories`
--
ALTER TABLE `library_categories`
  ADD CONSTRAINT `library_categories_ibfk_1` FOREIGN KEY (`library_id`) REFERENCES `user_library` (`library_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `library_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `game_categories` (`category_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`key_id`) REFERENCES `game_keys` (`key_id`) ON DELETE RESTRICT;

--
-- Omezení pro tabulku `price_changes`
--
ALTER TABLE `price_changes`
  ADD CONSTRAINT `price_changes_ibfk_1` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `token_transactions`
--
ALTER TABLE `token_transactions`
  ADD CONSTRAINT `token_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `token_transactions_ibfk_2` FOREIGN KEY (`reference_order_id`) REFERENCES `orders` (`order_id`) ON DELETE SET NULL;

--
-- Omezení pro tabulku `user_library`
--
ALTER TABLE `user_library`
  ADD CONSTRAINT `user_library_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_library_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_library_ibfk_3` FOREIGN KEY (`key_id`) REFERENCES `game_keys` (`key_id`) ON DELETE CASCADE;

--
-- Omezení pro tabulku `user_wishlist`
--
ALTER TABLE `user_wishlist`
  ADD CONSTRAINT `user_wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_wishlist_ibfk_2` FOREIGN KEY (`game_id`) REFERENCES `games` (`game_id`) ON DELETE CASCADE;