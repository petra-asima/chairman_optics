-- Remove the legacy customiser schema and saved designs.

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
