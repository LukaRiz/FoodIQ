-- ============================================================================
-- FoodIQ Guidelines System - Database Schema
-- Created: 2025-12-23
-- Purpose: Support menu guideline validation for food groups and frequencies
-- ============================================================================

-- Table 1: Food Groups (Main categories like Vegetables, Fish, Meat, etc.)
CREATE TABLE `food_group` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `slug` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `description` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci,

  -- Limits for KOSILO (lunches) - monthly
  `min_kosilo` INT UNSIGNED NULL COMMENT 'Minimum occurrences in lunches per month',
  `max_kosilo` INT UNSIGNED NULL COMMENT 'Maximum occurrences in lunches per month',

  -- Limits for OSTALO (other meals: Zajtrk, Malica, Pop. malica) - monthly
  `min_ostalo` INT UNSIGNED NULL COMMENT 'Minimum occurrences in other meals per month',
  `max_ostalo` INT UNSIGNED NULL COMMENT 'Maximum occurrences in other meals per month',
  `min_ostalo_percent` DECIMAL(5,2) NULL COMMENT 'Minimum percentage of other meals (e.g., 50.00 for half)',

  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci
COMMENT='Food groups for guideline frequency tracking';


-- Table 2: Food Subgroups (Subcategories like White Meat, Red Meat)
CREATE TABLE `food_subgroup` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci NOT NULL,
  `slug` VARCHAR(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `group_id` INT UNSIGNED NOT NULL COMMENT 'Parent food group',
  `description` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_slovenian_ci,

  -- Limits for KOSILO (lunches) - monthly
  `min_kosilo` INT UNSIGNED NULL,
  `max_kosilo` INT UNSIGNED NULL,

  -- Limits for OSTALO (other meals) - monthly
  `min_ostalo` INT UNSIGNED NULL,
  `max_ostalo` INT UNSIGNED NULL,

  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY `slug` (`slug`),
  FOREIGN KEY (`group_id`) REFERENCES `food_group`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci
COMMENT='Food subgroups for more detailed guideline tracking';


-- Table 3: Recipe to Food Group Mapping (Many-to-Many)
CREATE TABLE `recipe_food_group` (
  `recipe_id` BIGINT UNSIGNED NOT NULL,
  `food_group_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`recipe_id`, `food_group_id`),
  FOREIGN KEY (`recipe_id`) REFERENCES `recipe`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`food_group_id`) REFERENCES `food_group`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci
COMMENT='Maps recipes to their food groups for guideline validation';


-- Table 4: Recipe to Food Subgroup Mapping (Many-to-Many)
CREATE TABLE `recipe_food_subgroup` (
  `recipe_id` BIGINT UNSIGNED NOT NULL,
  `food_subgroup_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  PRIMARY KEY (`recipe_id`, `food_subgroup_id`),
  FOREIGN KEY (`recipe_id`) REFERENCES `recipe`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`food_subgroup_id`) REFERENCES `food_subgroup`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci
COMMENT='Maps recipes to their food subgroups for detailed guideline validation';


-- ============================================================================
-- SEED DATA: Food Groups (from pogoji.php FREQUENCY_LIMITS_KOSILO and FREQUENCY_LIMITS_OSTALO)
-- ============================================================================

INSERT INTO `food_group` (`name`, `slug`, `description`, `min_kosilo`, `max_kosilo`, `min_ostalo`, `max_ostalo`, `min_ostalo_percent`) VALUES
('Zelenjava', 'zelenjava', 'Vsa zelenjava vključno s stročnicami in krompirjem', 16, NULL, NULL, NULL, 50.00),
('Stročnice', 'strocnice', 'Fižol, leča, grah, čičerika, soja', 6, NULL, 2, NULL, NULL),
('Krompir', 'krompir', 'Krompir v vseh oblikah', NULL, 8, NULL, NULL, NULL),
('Sadje', 'sadje', 'Sveže, sušeno ali kuhano sadje', NULL, NULL, NULL, NULL, NULL),
('Škrobna živila', 'skrobna_zivila', 'Testenine, riž, ajdova kaša, polenta', NULL, NULL, NULL, NULL, NULL),
('Polnozrnati izdelki', 'polnozrnati_izdelki', 'Polnozrnati kruh, testenine, riž', NULL, NULL, NULL, NULL, 33.33),
('Mlečni izdelki', 'mlecni_izdelki', 'Mleko, jogurt, sir, skuta', NULL, NULL, 16, NULL, NULL),
('Ribe in izdelki iz rib', 'ribe', 'Sveže ali zamrznjene ribe, ribje palčke', 2, 4, 2, 4, NULL),
('Meso in mesni izdelki', 'meso', 'Vse vrste mesa in mesnih izdelkov', NULL, NULL, NULL, NULL, NULL),
('Olja in masti', 'olja_masti', 'Rastlinska olja, maslo, margarina', NULL, NULL, NULL, NULL, NULL),
('Oreščki in semena', 'orescki_semena', 'Orehi, lešniki, mandlji, bučna semena', NULL, NULL, NULL, NULL, NULL),
('Sladkarije', 'sladkarije', 'Čokolada, piškoti, sladoled, sladke pijače', NULL, NULL, NULL, NULL, NULL);


-- ============================================================================
-- SEED DATA: Food Subgroups (from pogoji.php FOOD_SUBGROUPS)
-- ============================================================================

INSERT INTO `food_subgroup` (`name`, `slug`, `group_id`, `description`, `min_kosilo`, `max_kosilo`, `min_ostalo`, `max_ostalo`) VALUES
-- Subgroups of Meso in mesni izdelki (id=9)
('Belo meso', 'belo_meso', 9, 'Piščanec, puran, zajec', 4, 4, 2, 6),
('Rdeče meso', 'rdece_meso', 9, 'Goveje, svinjsko, ovčje meso', 3, NULL, 2, 6);


-- ============================================================================
-- INDEXES for performance optimization
-- ============================================================================

CREATE INDEX `idx_recipe_food_group_lookup` ON `recipe_food_group` (`food_group_id`, `recipe_id`);
CREATE INDEX `idx_recipe_food_subgroup_lookup` ON `recipe_food_subgroup` (`food_subgroup_id`, `recipe_id`);


-- ============================================================================
-- NOTES FOR DEVELOPERS:
-- ============================================================================
-- 1. One recipe can belong to MULTIPLE food groups (e.g., "Minestrone" = vegetables + legumes)
-- 2. When counting occurrences, count MEALS not INGREDIENTS
--    Example: If kosilo has both "zelena solata" and "pire krompir",
--    that's still only 1 occurrence of "zelenjava" group
-- 3. NULL in min/max columns means NO LIMIT for that constraint
-- 4. Percentage limits (min_ostalo_percent) are used when guidelines specify
--    "at least half of meals" or "at least one-third of meals"
-- 5. Kosilo limits are SEPARATE from Ostalo limits
--    "Ostalo" includes: Zajtrk, Malica, Popoldanska malica (but NOT Kosilo)
-- ============================================================================
