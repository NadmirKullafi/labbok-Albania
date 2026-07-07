-- ─────────────────────────────────────────────────────────────────────────
-- Migration 2026-07 — operational settings, order channel/customer fields,
-- product collection flags, and EUR→Albanian-Lek price conversion.
--
-- Idempotent where practical (MariaDB IF [NOT] EXISTS). The price conversion
-- is a ONE-SHOT: it is guarded by the `currency_migrated` setting so re-running
-- this file will not double-multiply prices.
-- ─────────────────────────────────────────────────────────────────────────

-- 1. Key/value settings, editable from the admin (shipping, currency, …).
CREATE TABLE IF NOT EXISTS `labbok_settings` (
  `key`        VARCHAR(64)  NOT NULL,
  `value`      TEXT         DEFAULT NULL,
  `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `labbok_settings` (`key`, `value`) VALUES
  ('currency',                'ALL'),   -- Albanian Lek
  ('shipping_flat',           '300'),   -- flat domestic shipping, in Lek
  ('free_shipping_threshold', '5000'),  -- subtotal at/above which shipping is free (0 = never)
  ('store_open',              '1')      -- master storefront switch (reserved)
ON DUPLICATE KEY UPDATE `key` = `key`;   -- keep existing values on re-run

-- 2. Orders: capture walk-in customer name/phone and the purchase channel.
ALTER TABLE `labbok_orders`
  ADD COLUMN IF NOT EXISTS `customer_name`   VARCHAR(160) DEFAULT NULL AFTER `customer_id`,
  ADD COLUMN IF NOT EXISTS `customer_phone`  VARCHAR(40)  DEFAULT NULL AFTER `customer_name`,
  ADD COLUMN IF NOT EXISTS `purchase_method` ENUM('online','walk_in','instagram','contact','phone')
                                             NOT NULL DEFAULT 'online' AFTER `created_by`;

-- New orders default to Lek; historical rows are left untouched.
ALTER TABLE `labbok_orders` ALTER COLUMN `currency` SET DEFAULT 'ALL';

-- 3. Products: collection flags for the storefront sections/filters.
ALTER TABLE `labbok_products`
  ADD COLUMN IF NOT EXISTS `is_bundle`    TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_on_offer`,
  ADD COLUMN IF NOT EXISTS `is_exclusive` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_bundle`,
  ADD COLUMN IF NOT EXISTS `is_new`       TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_exclusive`;

-- Seed sensible defaults from existing data: anything in the "sets-bundles"
-- category is a bundle; products created in the last 30 days are "new".
UPDATE `labbok_products` p
  LEFT JOIN `labbok_categories` c ON c.id = p.category_id
  SET p.is_bundle = 1
  WHERE c.slug = 'sets-bundles';

UPDATE `labbok_products`
  SET is_new = 1
  WHERE created_at >= (NOW() - INTERVAL 30 DAY);

-- 4. EUR → Lek price conversion (one-shot, guarded). ×100, rounded to nearest 10.
--    Runs only if we have not recorded the conversion yet.
UPDATE `labbok_products`
  SET price     = ROUND(price     * 100, -1),
      old_price = ROUND(old_price * 100, -1)
  WHERE (SELECT `value` FROM `labbok_settings` WHERE `key` = 'currency_migrated') IS NULL;

INSERT INTO `labbok_settings` (`key`, `value`) VALUES ('currency_migrated', '2026-07')
ON DUPLICATE KEY UPDATE `key` = `key`;
