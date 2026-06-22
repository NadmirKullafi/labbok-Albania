-- ─────────────────────────────────────────────────────────────
--  LABBOK — MySQL/MariaDB schema (import this first in phpMyAdmin)
--  All tables are prefixed with `labbok_`.
-- ─────────────────────────────────────────────────────────────
CREATE DATABASE IF NOT EXISTS `labbok` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `labbok`;

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- Users (customers + staff). Roles enforced in PHP (see includes/auth.php).
CREATE TABLE IF NOT EXISTS `labbok_users` (
  `id`                 CHAR(36)     NOT NULL,
  `email`              VARCHAR(255) NOT NULL,
  `password_hash`      VARCHAR(255) NOT NULL,
  `full_name`          VARCHAR(255) DEFAULT NULL,
  `phone`              VARCHAR(40)  DEFAULT NULL,
  `role`               ENUM('customer','sales','admin','superadmin') NOT NULL DEFAULT 'customer',
  `two_factor_secret`  VARCHAR(64)  DEFAULT NULL,
  `two_factor_enabled` TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_categories` (
  `id`          CHAR(36)     NOT NULL,
  `name`        VARCHAR(160) NOT NULL,
  `slug`        VARCHAR(160) NOT NULL,
  `description` TEXT         DEFAULT NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_products` (
  `id`           CHAR(36)      NOT NULL,
  `legacy_id`    INT           DEFAULT NULL,
  `category_id`  CHAR(36)      DEFAULT NULL,
  `name`         VARCHAR(255)  NOT NULL,
  `slug`         VARCHAR(255)  NOT NULL,
  `description`  TEXT          DEFAULT NULL,
  `ingredients`  TEXT          DEFAULT NULL,
  `size`         VARCHAR(80)   DEFAULT NULL,
  `price`        DECIMAL(10,2) NOT NULL DEFAULT 0,
  `old_price`    DECIMAL(10,2) DEFAULT NULL,
  `is_on_offer`  TINYINT(1)    NOT NULL DEFAULT 0,
  `offer_label`  VARCHAR(120)  DEFAULT NULL,
  `stock_qty`    INT           NOT NULL DEFAULT 0,
  `is_published` TINYINT(1)    NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  UNIQUE KEY `uq_products_legacy` (`legacy_id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `labbok_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_product_images` (
  `id`         CHAR(36)     NOT NULL,
  `product_id` CHAR(36)     NOT NULL,
  `url`        TEXT         NOT NULL,
  `alt`        VARCHAR(255) DEFAULT NULL,
  `is_primary` TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order` INT          NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_images_product` (`product_id`),
  CONSTRAINT `fk_images_product` FOREIGN KEY (`product_id`) REFERENCES `labbok_products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_orders` (
  `id`               CHAR(36)      NOT NULL,
  `order_number`     VARCHAR(40)   NOT NULL,
  `customer_id`      CHAR(36)      DEFAULT NULL,
  `created_by`       CHAR(36)      DEFAULT NULL,
  `status`           ENUM('pending','paid','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `subtotal`         DECIMAL(10,2) NOT NULL DEFAULT 0,
  `shipping`         DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total`            DECIMAL(10,2) NOT NULL DEFAULT 0,
  `currency`         VARCHAR(3)    NOT NULL DEFAULT 'ALL',
  `shipping_address` JSON          DEFAULT NULL,
  `created_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_customer` (`customer_id`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `labbok_users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_orders_creator`  FOREIGN KEY (`created_by`)  REFERENCES `labbok_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_order_items` (
  `id`                  CHAR(36)      NOT NULL,
  `order_id`            CHAR(36)      NOT NULL,
  `product_id`          CHAR(36)      DEFAULT NULL,
  `name_snapshot`       VARCHAR(255)  NOT NULL,
  `unit_price_snapshot` DECIMAL(10,2) NOT NULL,
  `qty`                 INT           NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_items_order` (`order_id`),
  CONSTRAINT `fk_items_order`   FOREIGN KEY (`order_id`)   REFERENCES `labbok_orders` (`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_items_product` FOREIGN KEY (`product_id`) REFERENCES `labbok_products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_order_tracking` (
  `id`              CHAR(36)     NOT NULL,
  `order_id`        CHAR(36)     NOT NULL,
  `status`          ENUM('pending','paid','processing','shipped','delivered','cancelled') NOT NULL,
  `carrier`         VARCHAR(120) DEFAULT NULL,
  `tracking_number` VARCHAR(120) DEFAULT NULL,
  `note`            TEXT         DEFAULT NULL,
  `updated_by`      CHAR(36)     DEFAULT NULL,
  `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_order` (`order_id`),
  CONSTRAINT `fk_tracking_order` FOREIGN KEY (`order_id`)   REFERENCES `labbok_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tracking_user`  FOREIGN KEY (`updated_by`) REFERENCES `labbok_users` (`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_audit_log` (
  `id`          CHAR(36)    NOT NULL,
  `actor_id`    CHAR(36)    DEFAULT NULL,
  `actor_role`  ENUM('customer','sales','admin','superadmin') DEFAULT NULL,
  `action`      VARCHAR(40) NOT NULL,
  `entity_type` VARCHAR(60) NOT NULL,
  `entity_id`   CHAR(36)    DEFAULT NULL,
  `changes`     JSON        DEFAULT NULL,
  `ip`          VARCHAR(45) DEFAULT NULL,
  `created_at`  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  KEY `idx_audit_role` (`actor_role`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`actor_id`) REFERENCES `labbok_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_login_activity` (
  `id`         CHAR(36)     NOT NULL,
  `user_id`    CHAR(36)     DEFAULT NULL,
  `email`      VARCHAR(255) DEFAULT NULL,
  `event`      ENUM('login','logout','failed','2fa_challenge') NOT NULL,
  `ip`         VARCHAR(45)  DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_user` (`user_id`),
  CONSTRAINT `fk_login_user` FOREIGN KEY (`user_id`) REFERENCES `labbok_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_messages` (
  `id`         CHAR(36)     NOT NULL,
  `name`       VARCHAR(160) NOT NULL,
  `email`      VARCHAR(255) NOT NULL,
  `subject`    VARCHAR(200) DEFAULT NULL,
  `body`       TEXT         NOT NULL,
  `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
