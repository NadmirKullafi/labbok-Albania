-- Primary photos became transparent WebP; JPEG cannot carry an alpha channel,
-- so those files changed extension and labbok_product_images.url must follow.
USE `labbok`;
SET NAMES utf8mb4;

UPDATE `labbok_product_images` SET url = 'assets/products/labbok-advance-antiaging-day-cream-50ml-1.webp' WHERE url = 'assets/products/labbok-advance-antiaging-day-cream-50ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-age-defense-mist-prebiotics-anti-aging-100ml-1.webp' WHERE url = 'assets/products/labbok-age-defense-mist-prebiotics-anti-aging-100ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-arnica-cream-face-and-body-100-ml-1.webp' WHERE url = 'assets/products/labbok-arnica-cream-face-and-body-100-ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-botanica-essential-oil-lavender-10ml-1.webp' WHERE url = 'assets/products/labbok-botanica-essential-oil-lavender-10ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-cleansing-foam-with-anti-pollution-filters-150-ml-1.webp' WHERE url = 'assets/products/labbok-cleansing-foam-with-anti-pollution-filters-150-ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-day-cream-hydration-and-glow-50ml-1.webp' WHERE url = 'assets/products/labbok-day-cream-hydration-and-glow-50ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-energy-booster-mist-prebiotics-100ml-1.webp' WHERE url = 'assets/products/labbok-energy-booster-mist-prebiotics-100ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-exfoliating-gel-blueberry-seeds-50ml-1.webp' WHERE url = 'assets/products/labbok-exfoliating-gel-blueberry-seeds-50ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-hydra-booster-combo-1.webp' WHERE url = 'assets/products/labbok-hydra-booster-combo-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-mineral-sunscreen-30-spf-50ml-1.webp' WHERE url = 'assets/products/labbok-mineral-sunscreen-30-spf-50ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-night-cream-enhanced-anti-aging-50ml-1.webp' WHERE url = 'assets/products/labbok-night-cream-enhanced-anti-aging-50ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-oil-free-moisturising-box-1.webp' WHERE url = 'assets/products/labbok-oil-free-moisturising-box-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-restorative-calendula-face-and-body-cream-100ml-1.webp' WHERE url = 'assets/products/labbok-restorative-calendula-face-and-body-cream-100ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-summer-essentials-set-1.webp' WHERE url = 'assets/products/labbok-summer-essentials-set-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-summer-glow-set-1.webp' WHERE url = 'assets/products/labbok-summer-glow-set-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-super-eye-lifting-serum-15ml-1.webp' WHERE url = 'assets/products/labbok-super-eye-lifting-serum-15ml-1.jpg';
UPDATE `labbok_product_images` SET url = 'assets/products/labbok-triple-hyaluronic-acid-serum-15ml-1.webp' WHERE url = 'assets/products/labbok-triple-hyaluronic-acid-serum-15ml-1.jpg';
