-- =====================================================================
-- SAMPLE CATALOGUE: demo products with photos, so the shop is not empty
--
-- The photos are in images/products/sample_*.jpg (free Pexels photos,
-- see images/products/IMAGE_CREDITS.md). Upload that folder too.
--
-- THESE ARE SAMPLE PRODUCTS, NOT THE SHOP'S REAL STOCK.
-- The names, prices, colours and stock levels are examples only.
-- [Confirm the real products and prices with the owner.] Edit or hide
-- them on Products and Stock (untick "Show in the shop").
-- Every sample product has the keyword "sample", so they are easy to find.
--
-- Safe to run more than once: a product whose name already exists is
-- skipped. It only adds rows; nothing is changed or deleted, apart from
-- linking Frame Designer styles that are not linked to a frame yet.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
-- =====================================================================

-- The columns, in order, for every product below:
--   category, title, price, description, photo, keywords, colour, made for,
--   stock, reorder level, takes prescription lenses (1 = yes)
INSERT INTO co_products (product_cat, product_brand, product_title, product_price, product_desc, product_image,
                         product_keywords, product_colour, product_gender, product_stock, reorder_level,
                         is_service, needs_lenses, is_active)
SELECT c.cat_id, NULL, s.title, s.price, s.descr, s.image, s.keywords, s.colour, s.gender, s.stock, s.reorder_level,
       0, s.needs_lenses, 1
FROM (
    -- ---------- Eyeglass frames (they take prescription lenses) ----------
    SELECT 'Eyeglass Frames' AS cat, 'Classic Round Frame' AS title, 350.00 AS price,
           'A timeless round frame in light, comfortable acetate. Order it with your prescription lenses, or design your own version in Design Your Glasses.' AS descr,
           'images/products/sample_classic_round_frame.jpg' AS image,
           'sample, round, acetate, frame, glasses, spectacles' AS keywords, 'Black' AS colour, 'Unisex' AS gender,
           6 AS stock, 2 AS reorder_level, 1 AS needs_lenses
    UNION ALL SELECT 'Eyeglass Frames', 'Square Acetate Frame', 380.00,
           'A bold square frame in warm tortoiseshell acetate that suits most face shapes. Order it with your prescription lenses.',
           'images/products/sample_square_acetate_frame.jpg',
           'sample, square, rectangle, tortoiseshell, acetate, frame, glasses', 'Tortoise', 'Unisex', 6, 2, 1
    UNION ALL SELECT 'Eyeglass Frames', 'Slim Metal Frame', 420.00,
           'A fine, lightweight metal frame with adjustable nose pads for all-day comfort. Order it with your prescription lenses.',
           'images/products/sample_slim_metal_frame.jpg',
           'sample, metal, wire, thin, light, frame, glasses', 'Gold', 'Unisex', 5, 2, 1

    -- ---------- Sunglasses (ready-made: guests can buy these too) ----------
    UNION ALL SELECT 'Sunglasses', 'Square Metal Sunglasses, Blue Lens', 280.00,
           'Square sunglasses with a silver metal frame, side shields and blue-tinted lenses.',
           'images/products/sample_square_metal_sunglasses.jpg',
           'sample, sunglasses, square, metal, blue lens, shades', 'Silver', 'Unisex', 8, 2, 0
    UNION ALL SELECT 'Sunglasses', 'Round Mirrored Sunglasses', 250.00,
           'Round sunglasses with a thin gold-tone frame and teal mirrored lenses.',
           'images/products/sample_round_mirrored_sunglasses.jpg',
           'sample, sunglasses, round, mirrored, mirror, shades', 'Gold', 'Unisex', 8, 2, 0
    UNION ALL SELECT 'Sunglasses', 'Rimless Square Sunglasses', 260.00,
           'Rimless square sunglasses with dark lenses and a gold-tone bridge: light and modern.',
           'images/products/sample_rimless_square_sunglasses.jpg',
           'sample, sunglasses, rimless, square, black, shades', 'Black', 'Unisex', 8, 2, 0
    UNION ALL SELECT 'Sunglasses', 'Classic Square Sunglasses', 220.00,
           'Everyday square sunglasses with a sturdy frame. Shown in red and in dark brown.',
           'images/products/sample_classic_square_sunglasses.jpg',
           'sample, sunglasses, square, classic, red, shades', 'Red', 'Unisex', 10, 3, 0
    UNION ALL SELECT 'Sunglasses', 'Cat-Eye Sunglasses', 240.00,
           'Sharp cat-eye sunglasses with a glossy black frame and dark lenses.',
           'images/products/sample_cat_eye_sunglasses.jpg',
           'sample, sunglasses, cat eye, cateye, black, shades', 'Black', 'Women', 8, 2, 0
    UNION ALL SELECT 'Sunglasses', 'Tinted Fashion Sunglasses', 200.00,
           'Light fashion sunglasses with a thin metal frame and soft pink-tinted lenses.',
           'images/products/sample_tinted_fashion_sunglasses.jpg',
           'sample, sunglasses, tinted, pink, fashion, shades', 'Pink', 'Women', 8, 2, 0

    -- ---------- Lens care ----------
    UNION ALL SELECT 'Lens Care', 'Contact Lens Cases', 25.00,
           'A screw-top case for storing contact lenses, with the left (L) and right (R) sides marked. Assorted colours.',
           'images/products/sample_contact_lens_cases.jpg',
           'sample, contact lens case, case, lens care, storage', 'Assorted', NULL, 30, 10, 0
    UNION ALL SELECT 'Lens Care', 'Contact Lens Travel Kit', 40.00,
           'A small travel kit with a contact lens case and soft-tip tweezers for handling lenses hygienically.',
           'images/products/sample_contact_lens_travel_kit.jpg',
           'sample, contact lens, travel kit, tweezers, case, lens care', 'White', NULL, 20, 5, 0
) AS s
JOIN co_categories c ON c.cat_name = s.cat
WHERE NOT EXISTS (SELECT 1 FROM co_products p WHERE p.product_title = s.title);

-- Design Your Glasses: link each style that has no frame yet to a sample
-- frame, so customers can start designing. [Change the links on
-- Frame Designer when the real frames are in the shop.]
UPDATE co_frame_styles s
JOIN co_products p ON p.product_title = CASE s.svg_key
        WHEN 'round'     THEN 'Classic Round Frame'
        WHEN 'rectangle' THEN 'Square Acetate Frame'
        WHEN 'browline'  THEN 'Square Acetate Frame'
        WHEN 'cateye'    THEN 'Square Acetate Frame'
        WHEN 'aviator'   THEN 'Slim Metal Frame'
    END
SET s.product_id = p.product_id
WHERE s.product_id IS NULL
  AND s.style_name IN ('Round', 'Rectangle', 'Cat-eye', 'Aviator', 'Browline');
