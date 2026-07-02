-- ─────────────────────────────────────────────────────────────
--  LABBOK — skin-concern tags ("Shop by Concern")
--  Run after labbok_schema.sql + labbok_seed_catalog.sql.
-- ─────────────────────────────────────────────────────────────
USE `labbok`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_concerns` (
  `id`          CHAR(36)     NOT NULL,
  `name`        VARCHAR(120) NOT NULL,
  `slug`        VARCHAR(120) NOT NULL,
  `image`       VARCHAR(255) NOT NULL,
  `sort_order`  INT          NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_concerns_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `labbok_product_concerns` (
  `product_id` CHAR(36) NOT NULL,
  `concern_id` CHAR(36) NOT NULL,
  PRIMARY KEY (`product_id`, `concern_id`),
  CONSTRAINT `fk_pc_product` FOREIGN KEY (`product_id`) REFERENCES `labbok_products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pc_concern` FOREIGN KEY (`concern_id`) REFERENCES `labbok_concerns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `labbok_concerns` (`id`, `name`, `slug`, `image`, `sort_order`) VALUES
  (UUID(), 'Hidratim',           'hidratim',  'assets/stock/concern-hidratim.jpg', 1),
  (UUID(), 'Anti-Age',           'anti-age',  'assets/stock/concern-antiage.jpg',  2),
  (UUID(), 'Shkëlqim',           'shkelqim',  'assets/stock/concern-shkelqim.jpg', 3),
  (UUID(), 'Qetësues',           'qetesues',  'assets/stock/concern-qetesues.jpg', 4),
  (UUID(), 'Mbushje',            'mbushje',   'assets/stock/concern-pastrim.jpg',  5),
  (UUID(), 'Fortësim',           'fortesim',  'assets/stock/concern-fortesim.jpg', 6),
  (UUID(), 'Lëkurë e ndjeshme',  'ndjeshme',  'assets/stock/concern-ndjeshme.jpg', 7),
  (UUID(), 'Ton i njëtrajtshëm', 'ton',       'assets/stock/concern-ton.jpg',      8);

-- Anti-Age (10 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'anti-age'
WHERE p.slug IN (
  'labbok-advance-antiaging-day-cream-50ml',
  'labbok-night-cream-enhanced-anti-aging-50ml',
  'labbok-age-defense-mist-prebiotics-anti-aging-100ml',
  'labbok-nourishing-drops-30ml',
  'labbok-super-eye-lifting-serum-15ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'premium-anti-aging-bundle',
  'labbok-advanced-antiaging-combo'
);

-- Qetësues — Damage + Blemishes/Acne merged (13 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'qetesues'
WHERE p.slug IN (
  'labbok-cleansing-foam-with-anti-pollution-filters-150-ml',
  'labbok-prebiotic-micellar-water-250ml',
  'labbok-24h-il-free-moisturizing-cream-50ml',
  'labbok-serum-all-vitamins-with-prebiotics-30ml',
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbok-green-face-mask-50ml',
  'labbok-ultimate-cleansing-bundle',
  'hydration-prebiotics-supreme-bundle',
  'labbok-hydra-booster-combo',
  'hydration-radiance-set',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Hidratim (15 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'hidratim'
WHERE p.slug IN (
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbok-3-in-1-milk-cleansing-150-ml',
  'labbok-restorative-calendula-face-and-body-cream-100ml',
  'labbok-triple-hyaluronic-acid-serum-15ml',
  'labbok-day-cream-hydration-and-glow-50ml',
  'labbok-24h-il-free-moisturizing-cream-50ml',
  'labbok-eye-patches',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-hydra-booster-combo',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set'
);

-- Shkëlqim — Skin Quality (15 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'shkelqim'
WHERE p.slug IN (
  'labbok-3-in-1-milk-cleansing-150-ml',
  'labbok-prebiotic-micellar-water-250ml',
  'labbok-serum-all-vitamins-with-prebiotics-30ml',
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-mineral-sunscreen-30-spf-50ml',
  'labbok-green-face-mask-50ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-lightening-cream-tinted-sunscreen-spf-30',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Lëkurë e ndjeshme — Sensitivity (12 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'ndjeshme'
WHERE p.slug IN (
  'labbok-prebiotic-micellar-water-250ml',
  'labbok-restorative-calendula-face-and-body-cream-100ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-mineral-sunscreen-30-spf-50ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-lightening-cream-tinted-sunscreen-spf-30',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Fortësim — Firming (11 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'fortesim'
WHERE p.slug IN (
  'labbok-super-eye-lifting-serum-15ml',
  'labbok-advance-antiaging-day-cream-50ml',
  'labbok-night-cream-enhanced-anti-aging-50ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-age-defense-mist-prebiotics-anti-aging-100ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'premium-anti-aging-bundle',
  'labbok-advanced-antiaging-combo'
);

-- Mbushje — Plumpness (19 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'mbushje'
WHERE p.slug IN (
  'labbok-3-in-1-milk-cleansing-150-ml',
  'labbok-cleansing-foam-with-anti-pollution-filters-150-ml',
  'labbok-triple-hyaluronic-acid-serum-15ml',
  'labbokiss-lip-balm-sweet-berries-15ml',
  'labbokiss-lip-balm-vanilla-caramel-15ml',
  'labbok-energy-booster-mist-prebiotics-100ml',
  'labbok-eventone-peptides-lightening-serum',
  'labbok-mineral-sunscreen-30-spf-50ml',
  'labbok-eye-cream-dark-circles-puffiness-20ml',
  'labbok-super-eye-lifting-serum-15ml',
  'hydration-radiance-set',
  'labbok-eye-care-combo',
  'labbok-ultimate-cleansing-bundle',
  'hydration-prebiotics-supreme-bundle',
  'labbok-hydra-booster-combo',
  'labbok-lightening-cream-tinted-sunscreen-spf-30',
  'labbok-summer-essentials-set',
  'labbok-summer-glow-set',
  'tinted-mineral-sunscreen-spf-30-cleansing-foam-with-uv-filters'
);

-- Ton i njëtrajtshëm — Pigmentation (4 products)
INSERT IGNORE INTO `labbok_product_concerns` (`product_id`, `concern_id`)
SELECT p.id, c.id FROM `labbok_products` p JOIN `labbok_concerns` c ON c.slug = 'ton'
WHERE p.slug IN (
  'labbok-eventone-peptides-lightening-serum',
  'labbok-skin-lightening-cream-30ml',
  'skin-lightening-combo-box',
  'labbok-lightening-cream-tinted-sunscreen-spf-30'
);
