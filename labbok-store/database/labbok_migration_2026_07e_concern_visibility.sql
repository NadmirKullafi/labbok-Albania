-- Homepage concern tiles are now shown/hidden by DATA, not by a hand-managed flag:
-- index.php only tiles a concern that has at least one published product.
--
-- 2026_07d hid the two empty concerns with is_active = 0, which had a dead end: the admin
-- concerns picker (admin/product-edit.php) only lists ACTIVE concerns, so a hidden concern
-- could never be given products, so it could never come back. Re-activate everything and
-- let the homepage query decide what to render.
USE `labbok`;
SET NAMES utf8mb4;

UPDATE `labbok_concerns` SET `is_active` = 1;
