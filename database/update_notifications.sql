-- Add notification types and indexes to existing databases.
ALTER TABLE co_notifications
    ADD COLUMN notif_type VARCHAR(30) NOT NULL DEFAULT 'general' AFTER channel,
    ADD INDEX idx_notif_type (notif_type, appointment_id),
    ADD INDEX idx_notif_status (notif_status);
