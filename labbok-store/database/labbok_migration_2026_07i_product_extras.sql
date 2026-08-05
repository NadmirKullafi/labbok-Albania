-- Fusha shtese per faqen e produktit:
--   `benefits_for_skin` : cfare i ben produkti lekures (paragraf i lire)
--   `how_to_use`        : menyra e aplikimit (paragraf i lire)
--
-- Te dyja te padetyrueshme; nese jane bosh, nuk shfaqen fare ne product.php.
USE `labbok`;
SET NAMES utf8mb4;

ALTER TABLE `labbok_products`
  ADD COLUMN `benefits_for_skin` TEXT NULL AFTER `description`,
  ADD COLUMN `how_to_use`        TEXT NULL AFTER `benefits_for_skin`;
