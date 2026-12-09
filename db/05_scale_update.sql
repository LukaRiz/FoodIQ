INSERT INTO `recipe` (`id`, `name`, `category_id`, `meal_period_id`, `author_id`, `published`)
VALUES (1, 'Scale intake', 2, 2, 1, 0)
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `category_id` = VALUES(`category_id`),
  `meal_period_id` = VALUES(`meal_period_id`),
  `author_id` = VALUES(`author_id`),
  `published` = VALUES(`published`);

CREATE TABLE scale_event (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  device_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('ready','weight','finish') NOT NULL,
  weight DECIMAL(10,3) NULL,
  ts BIGINT UNSIGNED NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_device_event (device_id, event_type, ts),
  KEY idx_device_created (device_id, created_at),
  FOREIGN KEY (device_id) REFERENCES device(id) ON DELETE CASCADE
);