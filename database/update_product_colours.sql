-- =====================================================================
-- Product colours: a customer picks the colour on the product page
--
-- Run this ONCE on an existing database (the school server and your
-- laptop). It only ADDS: one new table and two new columns. Nothing is
-- dropped or renamed, so no data is lost.
-- New installs from chairmanoptics.sql already have all of this.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
-- =====================================================================

-- ---------------------------------------------------------------------
-- co_product_colours: the colours a product comes in. A product with no
-- rows here has one colour (co_products.product_colour). Stock is still
-- counted per product; in_stock only switches a colour off ("sold out").
-- Staff add colours on Products and Stock > Edit product > Colours.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS co_product_colours (
    colour_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT          NOT NULL,
    colour_name VARCHAR(50)  NOT NULL,                 -- e.g. Tortoise brown
    colour_hex  CHAR(7)      NOT NULL,                 -- the swatch, e.g. #6B3E1F
    image_path  VARCHAR(255) NULL,                     -- a photo in this colour (optional)
    in_stock    TINYINT(1)   NOT NULL DEFAULT 1,       -- 0 = shown as sold out
    sort_order  INT          NOT NULL DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id) ON DELETE CASCADE,
    UNIQUE KEY one_name_per_product (product_id, colour_name),
    INDEX idx_colours_product (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The colour chosen travels with the cart line...
ALTER TABLE co_cart
    ADD COLUMN colour_id INT NULL AFTER prescription_id,
    ADD FOREIGN KEY (colour_id) REFERENCES co_product_colours(colour_id) ON DELETE SET NULL;

-- ...and is copied onto the order line as text, so a later rename or
-- delete of the colour never changes a past order or its invoice.
ALTER TABLE co_orderdetails
    ADD COLUMN colour_name VARCHAR(50) NULL AFTER prescription_id;
