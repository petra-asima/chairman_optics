-- =====================================================================
-- Product page details: frame measurements and features, and a colour
-- swatch for every product that already has a colour.
--
-- Run this ONCE on an existing database (the school server and your
-- laptop), AFTER update_product_colours.sql. It only ADDS columns and
-- rows. Nothing is dropped or renamed, so no data is lost.
-- New installs: chairmanoptics.sql already has the columns; run only
-- part 2 below after loading the products.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. Frame specifications, shown in the "Specifications & Size" tab.
--    All optional: staff fill them in on Edit product > Frame details.
--    Measurements are in millimetres, as printed inside a frame's arm.
-- ---------------------------------------------------------------------
ALTER TABLE co_products
    ADD COLUMN frame_size     VARCHAR(10)       NULL AFTER needs_lenses,   -- Small, Medium, Large
    ADD COLUMN frame_shape    VARCHAR(20)       NULL AFTER frame_size,     -- e.g. Cat-eye
    ADD COLUMN frame_material VARCHAR(20)       NULL AFTER frame_shape,    -- e.g. Metal
    ADD COLUMN lens_width     SMALLINT UNSIGNED NULL AFTER frame_material,
    ADD COLUMN bridge_width   SMALLINT UNSIGNED NULL AFTER lens_width,
    ADD COLUMN temple_length  SMALLINT UNSIGNED NULL AFTER bridge_width,
    ADD COLUMN frame_width    SMALLINT UNSIGNED NULL AFTER temple_length,
    ADD COLUMN lens_height    SMALLINT UNSIGNED NULL AFTER frame_width,
    ADD COLUMN spring_hinges  TINYINT(1)        NULL AFTER lens_height,    -- 1 yes, 0 no, NULL not known
    ADD COLUMN polarized      TINYINT(1)        NULL AFTER spring_hinges;

-- ---------------------------------------------------------------------
-- 2. A colour swatch for each product that has a colour typed in but no
--    colours added yet, so the dots show on the shop and product pages.
--    The dot colour is guessed from the name; staff can change it on
--    Edit product > Colours. Safe to run again: it skips products that
--    already have colours.
-- ---------------------------------------------------------------------
INSERT INTO co_product_colours (product_id, colour_name, colour_hex, image_path, in_stock, sort_order)
SELECT p.product_id,
       TRIM(p.product_colour),
       CASE
           WHEN LOWER(p.product_colour) LIKE '%rose gold%'   THEN '#B76E79'
           WHEN LOWER(p.product_colour) LIKE '%gunmetal%'    THEN '#53565A'
           WHEN LOWER(p.product_colour) LIKE '%navy%'        THEN '#1F2F5C'
           WHEN LOWER(p.product_colour) LIKE '%burgundy%'    THEN '#7B1E3A'
           WHEN LOWER(p.product_colour) LIKE '%wine%'        THEN '#7B1E3A'
           WHEN LOWER(p.product_colour) LIKE '%maroon%'      THEN '#7B1E3A'
           WHEN LOWER(p.product_colour) LIKE '%tortoise%'    THEN '#8B5A2B'
           WHEN LOWER(p.product_colour) LIKE '%havana%'      THEN '#8B5A2B'
           WHEN LOWER(p.product_colour) LIKE '%multi%'       THEN '#9C6ADE'
           WHEN LOWER(p.product_colour) LIKE '%black%'       THEN '#1B1B1B'
           WHEN LOWER(p.product_colour) LIKE '%white%'       THEN '#F5F5F5'
           WHEN LOWER(p.product_colour) LIKE '%clear%'       THEN '#E8EEF2'
           WHEN LOWER(p.product_colour) LIKE '%transparent%' THEN '#E8EEF2'
           WHEN LOWER(p.product_colour) LIKE '%crystal%'     THEN '#E8EEF2'
           WHEN LOWER(p.product_colour) LIKE '%red%'         THEN '#E53935'
           WHEN LOWER(p.product_colour) LIKE '%blue%'        THEN '#2F6FE0'
           WHEN LOWER(p.product_colour) LIKE '%teal%'        THEN '#00897B'
           WHEN LOWER(p.product_colour) LIKE '%green%'       THEN '#2E7D32'
           WHEN LOWER(p.product_colour) LIKE '%gold%'        THEN '#C9A227'
           WHEN LOWER(p.product_colour) LIKE '%silver%'      THEN '#BFC3C7'
           WHEN LOWER(p.product_colour) LIKE '%grey%'        THEN '#9E9E9E'
           WHEN LOWER(p.product_colour) LIKE '%gray%'        THEN '#9E9E9E'
           WHEN LOWER(p.product_colour) LIKE '%brown%'       THEN '#7B4A2A'
           WHEN LOWER(p.product_colour) LIKE '%pink%'        THEN '#E84393'
           WHEN LOWER(p.product_colour) LIKE '%purple%'      THEN '#7E57C2'
           WHEN LOWER(p.product_colour) LIKE '%yellow%'      THEN '#F4C430'
           WHEN LOWER(p.product_colour) LIKE '%orange%'      THEN '#F57C00'
           WHEN LOWER(p.product_colour) LIKE '%beige%'       THEN '#D9C2A3'
           WHEN LOWER(p.product_colour) LIKE '%nude%'        THEN '#D9C2A3'
           ELSE '#9E9E9E'
       END,
       NULL, 1, 1
FROM co_products p
WHERE p.is_service = 0
  AND p.product_colour IS NOT NULL
  AND CHAR_LENGTH(TRIM(p.product_colour)) >= 2
  AND NOT EXISTS (SELECT 1 FROM co_product_colours pc WHERE pc.product_id = p.product_id);
