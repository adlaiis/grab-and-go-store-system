-- Batch 1: lets products with sales history be archived instead of deleted.
-- Run once on an existing database (phpMyAdmin -> your database -> SQL tab -> paste -> Go).
-- New installs that import database.sql already have this column.
ALTER TABLE `products` ADD COLUMN `is_archived` TINYINT(1) NOT NULL DEFAULT 0;
