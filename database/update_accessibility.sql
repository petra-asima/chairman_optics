-- Run this ONCE on a database created before the accessibility module
-- (the school server and your laptop). It adds the "support I need at my
-- visit" column to patient folders and appointments.
-- New installs from chairmanoptics.sql already have these columns.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.
ALTER TABLE co_patients
    ADD COLUMN access_needs VARCHAR(255) NULL AFTER occupation;

ALTER TABLE co_appointments
    ADD COLUMN access_needs VARCHAR(255) NULL AFTER reason;
