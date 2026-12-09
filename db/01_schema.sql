CREATE TABLE `allergen` (
  `id` smallint UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `audit_log` (
  `id` bigint UNSIGNED NOT NULL,
  `table_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `operation` enum('INSERT','UPDATE','DELETE') CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `record_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `changed_data` json DEFAULT NULL,
  `executed_by` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL DEFAULT 'unknown',
  `executed_at` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `cantina` (
  `id` int UNSIGNED NOT NULL,
  `organization_id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `category` (
  `id` smallint UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `device` (
  `id` bigint UNSIGNED NOT NULL,
  `device_id` varchar(64) COLLATE utf8mb4_slovenian_ci NOT NULL,
  `mac_address` varchar(64) COLLATE utf8mb4_slovenian_ci NOT NULL,
  `cantina_id` int UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `food_allergen_overrides` (
  `id` int UNSIGNED NOT NULL,
  `recipe_id` bigint UNSIGNED NOT NULL,
  `allergen_id` smallint UNSIGNED NOT NULL,
  `override_type` enum('added','removed') COLLATE utf8mb4_slovenian_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `created_by` int UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `ingredient` (
  `id` int UNSIGNED NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `ingredient_allergen` (
  `ingredient_id` int UNSIGNED NOT NULL,
  `allergen_id` smallint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `ingredient_nutrition` (
  `ingredient_id` int UNSIGNED NOT NULL,
  `calories_kcal` decimal(10,2) NOT NULL,
  `protein_g` decimal(10,2) NOT NULL,
  `carbs_g` decimal(10,2) NOT NULL,
  `sugar_g` decimal(10,2) NOT NULL,
  `fat_g` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `meal_period` (
  `id` smallint UNSIGNED NOT NULL,
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `menu` (
  `id` bigint UNSIGNED NOT NULL,
  `cantina_id` int UNSIGNED NOT NULL,
  `menu_date` date NOT NULL,
  `meal_period_id` smallint UNSIGNED NOT NULL,
  `menu_option_id` smallint UNSIGNED NOT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `menu_option` (
  `id` smallint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `menu_recipe` (
  `menu_id` bigint UNSIGNED NOT NULL,
  `recipe_id` bigint UNSIGNED NOT NULL,
  `cooked_portions` decimal(10,2) UNSIGNED NOT NULL DEFAULT '0.00',
  `unserved_portions` decimal(10,2) UNSIGNED NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `organization` (
  `id` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL,
  `contact_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL,
  `postal_code` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL,
  `contact_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `password_reset` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL,
  `ua` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `presence` (
  `menu_id` bigint UNSIGNED NOT NULL,
  `registered` int UNSIGNED NOT NULL DEFAULT '0',
  `scanned` int UNSIGNED NOT NULL DEFAULT '0',
  `notes` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `recipe` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `category_id` smallint UNSIGNED NOT NULL,
  `meal_period_id` smallint UNSIGNED NOT NULL,
  `servings` int UNSIGNED NOT NULL DEFAULT '1',
  `author_id` bigint UNSIGNED NOT NULL,
  `preparation_time` smallint UNSIGNED NOT NULL DEFAULT '0',
  `cooking_time` smallint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `published` tinyint(1) NOT NULL DEFAULT '1',
  `anonymous` tinyint(1) NOT NULL DEFAULT '0',
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `recipe_ingredient` (
  `recipe_id` bigint UNSIGNED NOT NULL,
  `ingredient_id` int UNSIGNED NOT NULL,
  `quantity` decimal(10,2) UNSIGNED NOT NULL,
  `unit` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `recipe_likes` (
  `user_id` bigint UNSIGNED NOT NULL,
  `recipe_id` bigint UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `recipe_step` (
  `recipe_id` bigint UNSIGNED NOT NULL,
  `step_number` smallint UNSIGNED NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `role` (
  `id` smallint UNSIGNED NOT NULL,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `scale_event` (
  `id` bigint UNSIGNED NOT NULL,
  `device_id` bigint UNSIGNED NOT NULL,
  `event_type` enum('ready','weight','finish') COLLATE utf8mb4_slovenian_ci NOT NULL,
  `weight` decimal(10,3) DEFAULT NULL,
  `ts` bigint UNSIGNED DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `user` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `surname` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `activation_code` VARCHAR(6) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL,
  `email_verified_at` DATETIME NULL DEFAULT NULL,
  `profile_image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci DEFAULT NULL,
  `organization_id` char(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `role_id` smallint UNSIGNED NOT NULL DEFAULT '4',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `user_events` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `event_type` enum('login','update') CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `event_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

CREATE TABLE `work_time` (
  `id` bigint UNSIGNED NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime DEFAULT NULL,
  `total_hours` decimal(5,2) UNSIGNED DEFAULT NULL,
  `work_summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

DELIMITER $$
CREATE TRIGGER `before_user_update`
BEFORE UPDATE ON `user`
FOR EACH ROW
BEGIN
  DECLARE diff JSON;
  SET diff = JSON_OBJECT();
  IF NOT (OLD.name         <=> NEW.name)         THEN SET diff = JSON_SET(diff, '$.name',          NEW.name); END IF;
  IF NOT (OLD.surname      <=> NEW.surname)      THEN SET diff = JSON_SET(diff, '$.surname',       NEW.surname); END IF;
  IF NOT (OLD.email        <=> NEW.email)        THEN SET diff = JSON_SET(diff, '$.email',         NEW.email); END IF;
  IF NOT (OLD.phone        <=> NEW.phone)        THEN SET diff = JSON_SET(diff, '$.phone',         NEW.phone); END IF;
  IF NOT (OLD.profile_image<=> NEW.profile_image)THEN SET diff = JSON_SET(diff, '$.profile_image', NEW.profile_image); END IF;
  IF NOT (OLD.active       <=> NEW.active)       THEN SET diff = JSON_SET(diff, '$.active',        NEW.active); END IF;
  IF NOT (OLD.role_id      <=> NEW.role_id)      THEN SET diff = JSON_SET(diff, '$.role',          NEW.role_id); END IF;
  IF JSON_LENGTH(diff) > 0 THEN
    INSERT INTO `user_events` (`user_id`, `event_type`, `details`)
    VALUES (OLD.id, 'update', JSON_OBJECT('updated_fields', diff));
  END IF;
END$$
DELIMITER ;

ALTER TABLE `allergen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_allergen_name` (`name`),
  ADD UNIQUE KEY `uq_allergen_slug` (`slug`);
ALTER TABLE `allergen` ADD FULLTEXT KEY `ftx_allergen_search` (`name`,`description`);

ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_object` (`table_name`,`record_id`),
  ADD KEY `idx_audit_executed_at` (`executed_at`);

ALTER TABLE `cantina`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cantina_org_name` (`organization_id`,`name`),
  ADD KEY `idx_cantina_org` (`organization_id`);

ALTER TABLE `category`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_category_name` (`name`);

ALTER TABLE `device`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `device_id` (`device_id`),
  ADD UNIQUE KEY `mac_address` (`mac_address`),
  ADD KEY `fk_device_cantina` (`cantina_id`);

ALTER TABLE `food_allergen_overrides`
  ADD PRIMARY KEY (`id`),
  ADD KEY `recipe_id` (`recipe_id`),
  ADD KEY `allergen_id` (`allergen_id`);

ALTER TABLE `ingredient`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ingredient_name` (`name`);

ALTER TABLE `ingredient_allergen`
  ADD PRIMARY KEY (`ingredient_id`,`allergen_id`),
  ADD KEY `idx_ingredientallergen_allergen` (`allergen_id`);

ALTER TABLE `ingredient_nutrition`
  ADD PRIMARY KEY (`ingredient_id`);

ALTER TABLE `meal_period`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_meal_period_name` (`name`);

ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_menu` (`cantina_id`,`menu_date`,`meal_period_id`,`menu_option_id`),
  ADD KEY `idx_menu_cantina` (`cantina_id`),
  ADD KEY `idx_menu_meal_period` (`meal_period_id`),
  ADD KEY `idx_menu_option` (`menu_option_id`);

ALTER TABLE `menu_option`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_menu_option_name` (`name`);

ALTER TABLE `menu_recipe`
  ADD PRIMARY KEY (`menu_id`,`recipe_id`),
  ADD KEY `idx_menu_recipe_recipe` (`recipe_id`);

ALTER TABLE `organization`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_org_name` (`name`),
  ADD KEY `idx_org_postal_code` (`postal_code`);

ALTER TABLE `password_reset`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_passwordreset_token` (`token_hash`),
  ADD KEY `idx_passwordreset_user_active` (`user_id`,`used_at`,`expires_at`),
  ADD KEY `idx_passwordreset_expires` (`expires_at`);

ALTER TABLE `presence`
  ADD PRIMARY KEY (`menu_id`);

ALTER TABLE `recipe`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_recipe_author` (`author_id`),
  ADD KEY `idx_recipe_pub_deleted_created` (`published`,`deleted_at`,`created_at`),
  ADD KEY `idx_recipe_category` (`category_id`),
  ADD KEY `idx_recipe_meal_period` (`meal_period_id`);

ALTER TABLE `recipe_ingredient`
  ADD PRIMARY KEY (`recipe_id`,`ingredient_id`),
  ADD KEY `idx_recipeingredient_ingredient` (`ingredient_id`);

ALTER TABLE `recipe_likes`
  ADD PRIMARY KEY (`user_id`,`recipe_id`),
  ADD KEY `idx_recipelikes_recipe` (`recipe_id`);

ALTER TABLE `recipe_step`
  ADD PRIMARY KEY (`recipe_id`,`step_number`);

ALTER TABLE `role`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_role_name` (`name`);

ALTER TABLE `scale_event`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_device_event` (`device_id`,`event_type`,`ts`),
  ADD KEY `idx_device_created` (`device_id`,`created_at`);

ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_email` (`email`),
  ADD INDEX `idx_user_activation_code` (`activation_code`),
  ADD KEY `idx_user_org` (`organization_id`),
  ADD KEY `idx_user_role` (`role_id`);

ALTER TABLE `user_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_events_user_ts` (`user_id`,`event_at`);

ALTER TABLE `work_time`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_work_time_user_start` (`user_id`,`start_time`);

ALTER TABLE `allergen`
  MODIFY `id` smallint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `audit_log`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `cantina`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `category`
  MODIFY `id` smallint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `device`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `food_allergen_overrides`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `ingredient`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `meal_period`
  MODIFY `id` smallint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `menu`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `menu_option`
  MODIFY `id` smallint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `password_reset`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `recipe`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `role`
  MODIFY `id` smallint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `scale_event`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `user`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `user_events`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `work_time`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `cantina`
  ADD CONSTRAINT `fk_cantina_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `device`
  ADD CONSTRAINT `fk_device_cantina` FOREIGN KEY (`cantina_id`) REFERENCES `cantina` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `food_allergen_overrides`
  ADD CONSTRAINT `food_allergen_overrides_ibfk_1` FOREIGN KEY (`recipe_id`) REFERENCES `recipe` (`id`),
  ADD CONSTRAINT `food_allergen_overrides_ibfk_2` FOREIGN KEY (`allergen_id`) REFERENCES `allergen` (`id`);

ALTER TABLE `ingredient_allergen`
  ADD CONSTRAINT `fk_ingredientallergen_allergen` FOREIGN KEY (`allergen_id`) REFERENCES `allergen` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ingredientallergen_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredient` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `ingredient_nutrition`
  ADD CONSTRAINT `fk_ingredientnutrition_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredient` (`id`) ON UPDATE CASCADE;

ALTER TABLE `menu`
  ADD CONSTRAINT `fk_menu_cantina` FOREIGN KEY (`cantina_id`) REFERENCES `cantina` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_menu_meal_period` FOREIGN KEY (`meal_period_id`) REFERENCES `meal_period` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_menu_menu_option` FOREIGN KEY (`menu_option_id`) REFERENCES `menu_option` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `menu_recipe`
  ADD CONSTRAINT `fk_menu_recipe_menu` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_menu_recipe_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipe` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `password_reset`
  ADD CONSTRAINT `fk_passwordreset_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `presence`
  ADD CONSTRAINT `fk_presence_menu` FOREIGN KEY (`menu_id`) REFERENCES `menu` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `recipe`
  ADD CONSTRAINT `fk_recipe_author` FOREIGN KEY (`author_id`) REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_recipe_category` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_recipe_meal_period` FOREIGN KEY (`meal_period_id`) REFERENCES `meal_period` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `recipe_ingredient`
  ADD CONSTRAINT `fk_recipeingredient_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredient` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_recipeingredient_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `recipe_likes`
  ADD CONSTRAINT `fk_recipelikes_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_recipelikes_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `recipe_step`
  ADD CONSTRAINT `fk_recipestep_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `scale_event`
  ADD CONSTRAINT `scale_event_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `device` (`id`) ON DELETE CASCADE;

ALTER TABLE `user`
  ADD CONSTRAINT `fk_user_org` FOREIGN KEY (`organization_id`) REFERENCES `organization` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `user_events`
  ADD CONSTRAINT `fk_user_events_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `work_time`
  ADD CONSTRAINT `fk_work_time_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;