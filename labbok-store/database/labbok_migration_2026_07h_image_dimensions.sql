-- Pixel dimensions for product images.
--
-- The homepage carousel prefers the brand's styled gallery photography over the
-- transparent cutout, but part of that gallery was imported at 240px, so five of the
-- twelve featured products were being upscaled from 240px to card size. Storing the
-- dimensions lets the query pick a styled shot only when it is genuinely sharp enough
-- and fall back to the high-resolution primary otherwise.
--
-- Populate with: python scripts/backfill_image_dimensions.py
USE `labbok`;
SET NAMES utf8mb4;

ALTER TABLE `labbok_product_images`
  ADD COLUMN `width`  INT NULL AFTER `url`,
  ADD COLUMN `height` INT NULL AFTER `width`;
