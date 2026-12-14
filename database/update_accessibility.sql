-- Add accessibility support fields to patients and appointments.
ALTER TABLE co_patients
    ADD COLUMN access_needs VARCHAR(255) NULL AFTER occupation;

ALTER TABLE co_appointments
    ADD COLUMN access_needs VARCHAR(255) NULL AFTER reason;
