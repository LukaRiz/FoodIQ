INSERT INTO `allergen` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Žita (gluten)', 'gluten', 'Prisoten v žitih kot so pšenica, ječmen in rž.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(2, 'Mleko (vključuje laktozo)', 'mleko', 'Vsebuje laktozo, ki je pogost alergen. Mlečni sladkor, lahko povzroči intoleranco.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(3, 'Jajca', 'jajca', 'Lahko povzročijo alergijske reakcije, predvsem pri otrocih.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(4, 'Oreški (drevesni)', 'oreski', 'Lahko povzročijo hude alergijske reakcije.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(5, 'Arašidi', 'arasidi', 'Eden najpogostejših in najnevarnejših alergenov.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(6, 'Soja', 'soja', 'Pogosto prisotna v predelanih živilih.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(7, 'Ribe', 'ribe', 'Vsebujejo beljakovine, ki so lahko alergene.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(8, 'Raki (rakovice, kozice ipd.)', 'raki', '', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(9, 'Mehkužci (školjke)', 'mehkujci', 'Pogost alergen med morskimi sadeži.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(10, 'Zelena', 'zelena', '', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(11, 'Volčji bob', 'volcji_bob', '', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(12, 'Sezam', 'sezam', '', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(13, 'Gorčica', 'gorcica', 'Prisotna v številnih začimbah in omakah.', '2025-09-06 17:15:46', '2025-09-06 17:15:46'),
(14, 'Sulfiti', 'sulfiti', '', '2025-09-06 17:15:46', '2025-09-06 17:15:46');

INSERT INTO `category` (`id`, `name`) VALUES
(1, 'Predjed'),
(2, 'Glavna Jed'),
(3, 'Priloga'),
(4, 'Solata'),
(5, 'Sladica');

INSERT INTO `meal_period` (`id`, `name`) VALUES
(1, 'Malica'),
(2, 'Kosilo'),
(3, 'Popoldanska malica');

INSERT INTO `menu_option` (`id`, `name`) VALUES
(1, 'Topli Meni'),
(2, 'Hladni Meni'),
(3, 'Vegi Meni'),
(4, 'Mesni Meni');

INSERT INTO `role` (`id`, `name`) VALUES
(1, 'Admin'),
(2, 'Moderator'),
(3, 'Manager'),
(4, 'User');

INSERT INTO `organization` (`id`, `name`, `address`, `contact_email`, `postal_code`, `contact_number`) VALUES
('6d038898cf93eebe3749f2c36ab28f8f', 'test', 'test', 'test', '1000', '+386 1 242 56 78');

INSERT INTO `cantina` (`id`, `organization_id`, `name`) VALUES
(1, '6d038898cf93eebe3749f2c36ab28f8f', 'Privzeto');

-- Janez Novak password -> janez
-- Test Test password -> test12
INSERT INTO `user` (`id`, `name`, `surname`, `phone`, `email`, `password`, `profile_image`, `organization_id`, `active`, `role_id`, `created_at`, `updated_at`) VALUES
(1, 'Janez', 'Novak', '+38631884120', 'jn@test.si', '$2y$10$2OXPyvPiGCJfr1Flj8ePVOnaIMLhw2fnCAXeOo2nUe53y5Q2/dKuy', 'pfp2.png', '6d038898cf93eebe3749f2c36ab28f8f', 1, 3, '2025-06-07 14:08:30', '2025-09-06 23:01:14'),
(2, 'Test', 'Test', '123123123', 't@test.si', '$2y$10$/Q5FwLtvqaQrYqp.TzCfLOtKXhp0G69PQLgS.Q7iUScpXotF42mWG', 'pfp6.png', '6d038898cf93eebe3749f2c36ab28f8f', 1, 1, '2025-09-03 21:06:21', '2025-09-03 21:06:21');

INSERT INTO `recipe` (`id`, `name`, `category_id`, `meal_period_id`, `author_id`, `published`) VALUES
(1, 'Scale intake', 2, 2, 1, 0);
