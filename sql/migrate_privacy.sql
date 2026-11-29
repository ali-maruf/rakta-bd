
USE blood_donation_db;

ALTER TABLE donors ADD COLUMN IF NOT EXISTS is_private TINYINT(1) DEFAULT 0 AFTER is_available;

CREATE OR REPLACE VIEW eligible_donors AS
SELECT
    donor_id, student_id, full_name, blood_group, phone, email,
    department, campus, last_donation_date, total_donations,
    CASE
        WHEN last_donation_date IS NULL THEN 'Never Donated'
        WHEN DATEDIFF(CURDATE(), last_donation_date) >= 90 THEN 'Eligible'
        ELSE 'Not Eligible'
    END AS eligibility_status,
    CASE
        WHEN last_donation_date IS NULL THEN NULL
        ELSE DATEDIFF(CURDATE(), last_donation_date)
    END AS days_since_donation
FROM donors
WHERE is_available = 1 AND is_private = 0;
