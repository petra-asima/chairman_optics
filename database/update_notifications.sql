-- Run this ONCE on a database that was created before the Notifications
-- module (the school server and your laptop). New installs from
-- chairmanoptics.sql already have these columns.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
ALTER TABLE co_notifications
    ADD COLUMN notif_type VARCHAR(30) NOT NULL DEFAULT 'general' AFTER channel,
    ADD INDEX idx_notif_type (notif_type, appointment_id),
    ADD INDEX idx_notif_status (notif_status);
