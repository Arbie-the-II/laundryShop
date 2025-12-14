-- Add email column to `user` table
ALTER TABLE `user` ADD COLUMN `email` varchar(255) DEFAULT NULL AFTER `username`;

-- Optionally, add unique index if you want unique user emails
-- ALTER TABLE `user` ADD UNIQUE KEY `email` (`email`);
 