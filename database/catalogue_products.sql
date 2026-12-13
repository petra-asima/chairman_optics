-- =====================================================================
-- SHOP CATALOGUE: the shop's own frames and accessories, plus more
-- products from free Pexels photos, in the categories the shop deals in
--
-- Photos: images/products/shop_*.jpg (the shop's own photos) and
-- images/products/sample_*.jpg (Pexels, see IMAGE_CREDITS.md).
-- Upload the images/products folder too.
--
-- [Confirm every price, stock level and description with the owner.]
-- The prices and stock are examples. Products from the shop's photos
-- have the keyword "shop photo"; products from Pexels have "sample".
-- Products are named by style and colour only: some frames in the shop's
-- photos carry designer names, and the owner should confirm any brand
-- before it is shown (Products and Stock > Brand).
--
-- Run AFTER database/sample_products.sql. Safe to run more than once:
-- existing categories and products (same name) are skipped.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
-- =====================================================================

-- ---------------------------------------------------------------------
-- Categories, to match what the shop deals in (from the shop's flyer):
-- optical frames, sunglasses, reading glasses, safety goggles,
-- photochromic glasses, lens cleaners and wipes (Lens Care), and lens
-- cases and frame ropes (Accessories).
-- ---------------------------------------------------------------------
INSERT INTO co_categories (cat_name)
SELECT n.cat_name FROM (
    SELECT 'Reading Glasses' AS cat_name
    UNION ALL SELECT 'Safety Goggles'
    UNION ALL SELECT 'Photochromic Glasses'
) AS n
WHERE NOT EXISTS (SELECT 1 FROM co_categories c WHERE c.cat_name = n.cat_name);

-- ---------------------------------------------------------------------
-- Products. Columns: category, title, price, description, photo,
-- keywords, colour, made for, stock, reorder level, takes lenses (1 = yes)
-- ---------------------------------------------------------------------
INSERT INTO co_products (product_cat, product_brand, product_title, product_price, product_desc, product_image,
                         product_keywords, product_colour, product_gender, product_stock, reorder_level,
                         is_service, needs_lenses, is_active)
SELECT c.cat_id, NULL, s.title, s.price, s.descr, s.image, s.keywords, s.colour, s.gender, s.stock, s.reorder_level,
       0, s.needs_lenses, 1
FROM (
    SELECT 'Eyeglass Frames' AS cat, 'Black Square Frame with Gold Studs' AS title, 450.00 AS price, 'A glossy black square acetate frame with gold decorative studs at the corners. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_black_square_studded.jpg' AS image, 'shop photo, black square studded, frame, glasses, spectacles' AS keywords, 'Black' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Gradient Acetate Frame, Black to Clear' AS title, 420.00 AS price, 'A square acetate frame that fades from black at the top to clear at the bottom. Shown with a brown gradient round frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_gradient_acetate.jpg' AS image, 'shop photo, gradient acetate, frame, glasses, spectacles' AS keywords, 'Black' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Two-Tone Metal Cat-Eye Frame' AS title, 380.00 AS price, 'A light gold metal cat-eye frame with coloured tips. Shown in burgundy and in blue. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_two_tone_metal_cat_eye.jpg' AS image, 'shop photo, two tone metal cat eye, frame, glasses, spectacles' AS keywords, 'Gold' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Bold Black Square Frame' AS title, 480.00 AS price, 'A thick, bold black square frame for a confident look. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_bold_black_square.jpg' AS image, 'shop photo, bold black square, frame, glasses, spectacles' AS keywords, 'Black' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Grey Aviator Frame' AS title, 420.00 AS price, 'A grey transparent aviator frame with a double bridge and metal arms. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_grey_aviator.jpg' AS image, 'shop photo, grey aviator, frame, glasses, spectacles' AS keywords, 'Grey' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Floral Print Geometric Frame' AS title, 450.00 AS price, 'An eye-catching geometric frame with a colourful floral print. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_floral_geometric.jpg' AS image, 'shop photo, floral geometric, frame, glasses, spectacles' AS keywords, 'Multicolour' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Crystal Cat-Eye Frame, Tortoise' AS title, 420.00 AS price, 'A tortoiseshell cat-eye frame trimmed with sparkling crystals along the top. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_crystal_cat_eye_tortoise.jpg' AS image, 'shop photo, crystal cat eye tortoise, frame, glasses, spectacles' AS keywords, 'Tortoise' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Burgundy Geometric Frame' AS title, 450.00 AS price, 'A glossy burgundy frame with a modern geometric shape. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_burgundy_geometric.jpg' AS image, 'shop photo, burgundy geometric, frame, glasses, spectacles' AS keywords, 'Burgundy' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Red and Black Metal Browline Frame' AS title, 380.00 AS price, 'A metal browline frame with a red top bar and a fine black lower rim. Shown with two other frames. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_red_metal_browline.jpg' AS image, 'shop photo, red metal browline, frame, glasses, spectacles' AS keywords, 'Red' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Pink and Gold Metal Frame' AS title, 380.00 AS price, 'A soft pink and gold metal frame with a gentle cat-eye lift. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_pink_gold_metal.jpg' AS image, 'shop photo, pink gold metal, frame, glasses, spectacles' AS keywords, 'Pink' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Clear and Gold Metal Frame' AS title, 400.00 AS price, 'A clear frame with fine gold metal detail. Shown with a black round frame and a brown gradient frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_clear_gold_metal.jpg' AS image, 'shop photo, clear gold metal, frame, glasses, spectacles' AS keywords, 'Clear' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Grey Transparent Square Frame' AS title, 400.00 AS price, 'A grey see-through square frame with gold rivets. Shown with a black and a brown frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_grey_transparent_square.jpg' AS image, 'shop photo, grey transparent square, frame, glasses, spectacles' AS keywords, 'Grey' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Burgundy Clear Round Frame' AS title, 400.00 AS price, 'A round frame that fades from burgundy to clear. Shown with two black frames. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_burgundy_clear_round.jpg' AS image, 'shop photo, burgundy clear round, frame, glasses, spectacles' AS keywords, 'Burgundy' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Pink and Leopard Rectangle Frame' AS title, 420.00 AS price, 'A pink rectangle frame with leopard-print corners and gold arms. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_pink_leopard_rectangle.jpg' AS image, 'shop photo, pink leopard rectangle, frame, glasses, spectacles' AS keywords, 'Pink' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Rose Gradient Cat-Eye Frame' AS title, 400.00 AS price, 'A cat-eye frame that fades from rose to pink, with gold arms. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_rose_gradient_cat_eye.jpg' AS image, 'shop photo, rose gradient cat eye, frame, glasses, spectacles' AS keywords, 'Rose' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Red Crystal Butterfly Frame' AS title, 420.00 AS price, 'A large butterfly frame in clear and red with a touch of purple. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_red_crystal_butterfly.jpg' AS image, 'shop photo, red crystal butterfly, frame, glasses, spectacles' AS keywords, 'Red' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Gold and Clear Cat-Eye Frame' AS title, 400.00 AS price, 'A cat-eye frame with a soft gold top and a clear lower rim. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_gold_clear_cat_eye.jpg' AS image, 'shop photo, gold clear cat eye, frame, glasses, spectacles' AS keywords, 'Gold' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Pink Metal Square Frame' AS title, 380.00 AS price, 'A pink and gold metal square frame. Shown with a grey transparent cat-eye frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_pink_metal_square.jpg' AS image, 'shop photo, pink metal square, frame, glasses, spectacles' AS keywords, 'Pink' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Gold Metal Square Frame' AS title, 380.00 AS price, 'A gold metal square frame with a brown brow line. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_gold_metal_square.jpg' AS image, 'shop photo, gold metal square, frame, glasses, spectacles' AS keywords, 'Gold' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Red Cat-Eye Frame' AS title, 400.00 AS price, 'A red and clear cat-eye frame with gold detail on the arms. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_red_cat_eye.jpg' AS image, 'shop photo, red cat eye, frame, glasses, spectacles' AS keywords, 'Red' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Grey Crystal Cat-Eye Frame' AS title, 420.00 AS price, 'A grey cat-eye frame with crystal trim. Shown with a gold and brown metal round frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_grey_crystal_cat_eye.jpg' AS image, 'shop photo, grey crystal cat eye, frame, glasses, spectacles' AS keywords, 'Grey' AS colour, 'Women' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Red and Tortoise Square Frame' AS title, 420.00 AS price, 'A bold square frame in red, black and tortoiseshell. Shown with a navy geometric frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_red_tortoise_square.jpg' AS image, 'shop photo, red tortoise square, frame, glasses, spectacles' AS keywords, 'Multicolour' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Clear Square Frame' AS title, 420.00 AS price, 'A chunky clear square frame. Shown with a black round frame. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/shop_clear_square.jpg' AS image, 'shop photo, clear square, frame, glasses, spectacles' AS keywords, 'Clear' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Lens Care' AS cat, 'Lens Cleaner Spray with Microfibre Cloth' AS title, 30.00 AS price, 'A lens cleaning spray with a soft microfibre cloth, in a handy clear pouch. Safe for everyday cleaning of glasses and sunglasses.' AS descr, 'images/products/shop_lens_cleaner_spray.jpg' AS image, 'shop photo, lens cleaner, spray, cloth, wipe, microfibre, lens care' AS keywords, 'Clear' AS colour, NULL AS gender, 30 AS stock, 10 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Accessories' AS cat, 'Hard Glasses Case, Blue' AS title, 40.00 AS price, 'A sturdy hard case with a soft lining that protects your glasses in a bag or pocket.' AS descr, 'images/products/shop_hard_case_blue.jpg' AS image, 'shop photo, case, hard case, glasses case, lens case' AS keywords, 'Blue' AS colour, NULL AS gender, 20 AS stock, 5 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Accessories' AS cat, 'Folding Glasses Case, Blue Pattern' AS title, 35.00 AS price, 'A slim folding case with a geometric pattern. It folds flat when not in use.' AS descr, 'images/products/shop_folding_case_blue.jpg' AS image, 'shop photo, case, folding case, glasses case' AS keywords, 'Blue' AS colour, NULL AS gender, 20 AS stock, 5 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Clear Aviator Metal Frame' AS title, 380.00 AS price, 'A light silver metal aviator frame with clear demo lenses. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/sample_clear_aviator_metal_frame.jpg' AS image, 'sample, aviator, metal, silver, frame, glasses' AS keywords, 'Silver' AS colour, 'Unisex' AS gender, 4 AS stock, 1 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Eyeglass Frames' AS cat, 'Kids Black Frame' AS title, 300.00 AS price, 'A sturdy, comfortable black frame sized for children. Order it as frame only, or with your prescription lenses fitted in our lab.' AS descr, 'images/products/sample_kids_black_frame.jpg' AS image, 'sample, kids, children, child, school, frame, glasses' AS keywords, 'Black' AS colour, 'Kids' AS gender, 5 AS stock, 2 AS reorder_level, 1 AS needs_lenses
    UNION ALL
    SELECT 'Reading Glasses' AS cat, 'Gold Half-Rim Reading Glasses' AS title, 120.00 AS price, 'Light half-rim reading glasses with a gold-tone frame. Ask us which strength suits you.' AS descr, 'images/products/sample_gold_half_rim_readers.jpg' AS image, 'sample, reading glasses, readers, half rim, gold' AS keywords, 'Gold' AS colour, 'Unisex' AS gender, 10 AS stock, 3 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Reading Glasses' AS cat, 'Slim Black Reading Glasses' AS title, 100.00 AS price, 'Slim black reading glasses for books, phones and close work. Ask us which strength suits you.' AS descr, 'images/products/sample_slim_black_readers.jpg' AS image, 'sample, reading glasses, readers, slim, black' AS keywords, 'Black' AS colour, 'Unisex' AS gender, 10 AS stock, 3 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Reading Glasses' AS cat, 'Black Rectangle Reading Glasses' AS title, 100.00 AS price, 'Classic black rectangle reading glasses. Ask us which strength suits you.' AS descr, 'images/products/sample_black_rectangle_readers.jpg' AS image, 'sample, reading glasses, readers, rectangle, black' AS keywords, 'Black' AS colour, 'Unisex' AS gender, 10 AS stock, 3 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Reading Glasses' AS cat, 'Red Round Reading Glasses' AS title, 110.00 AS price, 'Bright red round reading glasses. Ask us which strength suits you.' AS descr, 'images/products/sample_red_round_readers.jpg' AS image, 'sample, reading glasses, readers, round, red' AS keywords, 'Red' AS colour, 'Unisex' AS gender, 8 AS stock, 2 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Safety Goggles' AS cat, 'Clear Safety Glasses' AS title, 70.00 AS price, 'Clear wrap-around safety glasses for workshops, labs and building sites.' AS descr, 'images/products/sample_clear_safety_glasses.jpg' AS image, 'sample, safety glasses, safety goggles, protective, work, clear' AS keywords, 'Clear' AS colour, 'Unisex' AS gender, 15 AS stock, 5 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Safety Goggles' AS cat, 'Wrap-Around Safety Goggles' AS title, 80.00 AS price, 'Clear protective goggles that wrap around the eyes, for work and lab use.' AS descr, 'images/products/sample_wrap_around_safety_goggles.jpg' AS image, 'sample, safety goggles, protective, goggles, lab, work' AS keywords, 'Clear' AS colour, 'Unisex' AS gender, 15 AS stock, 5 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Photochromic Glasses' AS cat, 'Photochromic Aviator Glasses' AS title, 450.00 AS price, 'Aviator glasses with photochromic lenses: clear indoors, they darken in sunlight (as shown) and clear again inside. Prescription photochromic lenses can also be fitted to any frame.' AS descr, 'images/products/sample_photochromic_aviator.jpg' AS image, 'sample, photochromic, transition, reactolite, aviator, glasses that darken' AS keywords, 'Silver' AS colour, 'Unisex' AS gender, 5 AS stock, 2 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Sunglasses' AS cat, 'Purple Gradient Square Sunglasses' AS title, 260.00 AS price, 'Square sunglasses with a fine gold-tone frame and purple gradient lenses.' AS descr, 'images/products/sample_purple_gradient_sunglasses.jpg' AS image, 'sample, sunglasses, square, purple, gradient, shades' AS keywords, 'Purple' AS colour, 'Women' AS gender, 8 AS stock, 2 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Accessories' AS cat, 'Glasses Chain, Gold' AS title, 40.00 AS price, 'A gold-tone chain (frame rope) that keeps your glasses around your neck. Shown with two aviator frames.' AS descr, 'images/products/sample_glasses_chain_gold.jpg' AS image, 'sample, chain, frame rope, glasses chain, cord, strap, accessories' AS keywords, 'Gold' AS colour, 'Unisex' AS gender, 20 AS stock, 5 AS reorder_level, 0 AS needs_lenses
    UNION ALL
    SELECT 'Lens Care' AS cat, 'Multipurpose Contact Lens Solution' AS title, 60.00 AS price, 'Solution for cleaning, rinsing and storing soft contact lenses. Use only as directed by your eye care professional.' AS descr, 'images/products/sample_contact_lens_solution.jpg' AS image, 'sample, contact lens solution, solution, contact lens, lens care' AS keywords, 'Blue' AS colour, NULL AS gender, 20 AS stock, 5 AS reorder_level, 0 AS needs_lenses
) AS s
JOIN co_categories c ON c.cat_name = s.cat
WHERE NOT EXISTS (SELECT 1 FROM co_products p WHERE p.product_title = s.title);

-- ---------------------------------------------------------------------
-- Extra photos (more angles of the same frames)
-- ---------------------------------------------------------------------
INSERT INTO co_product_images (product_id, image_path, sort_order)
SELECT p.product_id, x.image_path, x.sort_order
FROM (
    SELECT 'Clear and Gold Metal Frame' AS title, 'images/products/shop_clear_gold_metal_2.jpg' AS image_path, 1 AS sort_order
    UNION ALL
    SELECT 'Burgundy Clear Round Frame' AS title, 'images/products/shop_burgundy_clear_round_2.jpg' AS image_path, 1 AS sort_order
    UNION ALL
    SELECT 'Lens Cleaner Spray with Microfibre Cloth' AS title, 'images/products/shop_lens_cleaner_spray_2.jpg' AS image_path, 1 AS sort_order
    UNION ALL
    SELECT 'Multipurpose Contact Lens Solution' AS title, 'images/products/sample_contact_lens_solution_2.jpg' AS image_path, 1 AS sort_order
) AS x
JOIN co_products p ON p.product_title = x.title
WHERE NOT EXISTS (SELECT 1 FROM co_product_images i WHERE i.image_path = x.image_path);

-- ---------------------------------------------------------------------
-- Design Your Glasses: link each style to the shop's own frame of that
-- shape (replacing a link to a sample frame, or no link).
-- [Change these on Frame Designer if the owner prefers other frames.]
-- ---------------------------------------------------------------------
UPDATE co_frame_styles s
JOIN co_products p ON p.product_title = CASE s.svg_key
        WHEN 'round'     THEN 'Burgundy Clear Round Frame'
        WHEN 'rectangle' THEN 'Bold Black Square Frame'
        WHEN 'cateye'    THEN 'Gold and Clear Cat-Eye Frame'
        WHEN 'aviator'   THEN 'Grey Aviator Frame'
        WHEN 'browline'  THEN 'Red and Black Metal Browline Frame'
    END
LEFT JOIN co_products current_frame ON current_frame.product_id = s.product_id
SET s.product_id = p.product_id
WHERE s.style_name IN ('Round', 'Rectangle', 'Cat-eye', 'Aviator', 'Browline')
  AND (s.product_id IS NULL OR current_frame.product_keywords LIKE 'sample%');
