-- =====================================================================
-- Remove the frame customiser from an existing database
--
-- Run this ONCE on a database that had update_frame_customiser.sql
-- applied (the school server and your laptop). New installs from
-- chairmanoptics.sql do not need it.
-- It deletes the two frame tables and the design columns on the cart
-- and order lines. Any designs saved on past orders are lost.
-- IF EXISTS needs MariaDB (XAMPP) or MySQL 8.0.29+.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
-- =====================================================================

DROP TABLE IF EXISTS co_frame_options;
DROP TABLE IF EXISTS co_frame_styles;

-- Custom designs still in a cart cannot be bought any more
DELETE FROM co_cart WHERE custom_spec IS NOT NULL;

ALTER TABLE co_cart
    DROP COLUMN IF EXISTS custom_spec,
    DROP COLUMN IF EXISTS custom_price;

ALTER TABLE co_orderdetails
    DROP COLUMN IF EXISTS custom_spec,
    DROP COLUMN IF EXISTS custom_price;
