 -- Add email, verification token and verified_at to `customer` table
ALTER TABLE `customer`
  ADD COLUMN `email` varchar(255) DEFAULT NULL AFTER `phone_number`,
  ADD COLUMN `email_verified_at` datetime DEFAULT NULL AFTER `email`,
  ADD COLUMN `email_verification_token` varchar(255) DEFAULT NULL AFTER `email_verified_at`,
  ADD COLUMN `email_verification_sent_at` datetime DEFAULT NULL AFTER `email_verification_token`;

-- Optionally add unique index on email
-- ALTER TABLE `customer` ADD UNIQUE KEY `email` (`email`);
