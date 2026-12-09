CREATE TABLE IF NOT EXISTS `recipe_meal_period` (
  `recipe_id` bigint UNSIGNED NOT NULL,
  `meal_period_id` smallint UNSIGNED NOT NULL,
  PRIMARY KEY (`recipe_id`, `meal_period_id`),
  KEY `idx_rmp_meal_period` (`meal_period_id`),
  CONSTRAINT `fk_rmp_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rmp_meal_period` FOREIGN KEY (`meal_period_id`) REFERENCES `meal_period` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_slovenian_ci;

INSERT IGNORE INTO `recipe_meal_period` (`recipe_id`, `meal_period_id`)
SELECT `id`, `meal_period_id`
FROM `recipe`
WHERE `meal_period_id` IS NOT NULL;