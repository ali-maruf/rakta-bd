
USE blood_donation_db;

ALTER TABLE blood_requests
    ADD COLUMN IF NOT EXISTS target_campus VARCHAR(100) DEFAULT NULL AFTER status;
