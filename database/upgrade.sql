-- For a database that already runs the first version of PawPal.
-- Run it once, before uploading the new API files. Nothing is deleted and it is
-- safe to run again. (MariaDB, as in XAMPP and most web hosts.)
--
-- It stops at the email index if one email was registered twice. Find those with:
--   SELECT email, COUNT(*) FROM tbl_users GROUP BY email HAVING COUNT(*) > 1;

CREATE TABLE IF NOT EXISTS `tbl_tokens` (
  `token_hash` char(64) NOT NULL,
  `user_id` int(11) NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`token_hash`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `tbl_payments` (
  `bill_id` varchar(64) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `amount_cents` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`bill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `tbl_users` ADD UNIQUE INDEX IF NOT EXISTS `email` (`email`);
ALTER TABLE `tbl_pets` ADD INDEX IF NOT EXISTS `user_id` (`user_id`);
ALTER TABLE `tbl_donations` ADD INDEX IF NOT EXISTS `user_id` (`user_id`);
