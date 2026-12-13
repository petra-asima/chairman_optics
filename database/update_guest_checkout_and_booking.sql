-- =====================================================================
-- Guest checkout, and how booking confirmations are sent
--
-- Run this ONCE on an existing database (the school server and your
-- laptop). It only ADDS columns and one new choice to a list, so no data
-- is lost. New installs from chairmanoptics.sql already have all of this.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
-- =====================================================================

-- Guests can buy ready-made items (sunglasses, lens cleaner ...) without
-- an account. Their contact details are kept on the order, so staff can
-- reach them and they can track it with the invoice number and phone.
ALTER TABLE co_orders
    ADD COLUMN guest_name  VARCHAR(100) NULL AFTER patient_id,
    ADD COLUMN guest_email VARCHAR(100) NULL AFTER guest_name,
    ADD COLUMN guest_phone VARCHAR(20)  NULL AFTER guest_email;

-- How the customer wants their booking confirmation and reminder:
-- by email, by WhatsApp, or both (1 = yes)
ALTER TABLE co_appointments
    ADD COLUMN notify_email    TINYINT(1) NOT NULL DEFAULT 1 AFTER meeting_link,
    ADD COLUMN notify_whatsapp TINYINT(1) NOT NULL DEFAULT 1 AFTER notify_email;

-- WhatsApp messages are recorded as their own kind of message
ALTER TABLE co_notifications
    MODIFY COLUMN channel ENUM('SMS', 'Email', 'WhatsApp') NOT NULL;
