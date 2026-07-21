-- ─────────────────────────────────────────────────────────────────────────
-- Migration 2026-07b — physical store locations for the "Na gjeni" section.
--
-- Idempotent: CREATE TABLE IF NOT EXISTS + INSERT ... SELECT guarded on an
-- empty table, so re-running never duplicates the seed row.
-- Import AFTER labbok_migration_2026_07.sql.
-- ─────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `labbok_locations` (
  `id`         CHAR(36)     NOT NULL,
  `name`       VARCHAR(120) NOT NULL,
  `address`    VARCHAR(255) NOT NULL,
  `city`       VARCHAR(80)  NOT NULL DEFAULT '',
  `hours`      VARCHAR(160) NOT NULL DEFAULT '',
  `phone`      VARCHAR(40)           DEFAULT NULL,
  `maps_url`   VARCHAR(500)          DEFAULT NULL,
  `photo`      VARCHAR(255)          DEFAULT NULL,
  `type`       ENUM('store','pharmacy') NOT NULL DEFAULT 'store',
  `sort_order` INT          NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_locations_active` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed the existing Tiranë store, matching the CONTACT_* constants in config.php.
INSERT INTO `labbok_locations`
  (`id`, `name`, `address`, `city`, `hours`, `phone`, `maps_url`, `photo`, `type`, `sort_order`, `is_active`)
SELECT UUID(),
       'LABBOK Tiranë',
       'Liqeni i Thatë',
       'Tiranë',
       'Hën–Sht 09:00–20:00',
       '+355 69 2750 364',
       'https://maps.google.com/?q=Liqeni%20i%20That%C3%AB%2C%20Tiran%C3%AB%2C%20Shqip%C3%ABri',
       'assets/stock/na-gjeni.jpg',
       'store', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM `labbok_locations`);
