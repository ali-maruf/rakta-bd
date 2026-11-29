USE blood_donation_db;

-- ─────────────────────────────────────────────────────────────
-- QUERY 1: JOIN
-- What it does: Retrieves open blood requests combined with the requester's name/campus.
-- Where in Codebase:
--   * chatbot_api.php: L192 (handles chat requests)
--   * campus.php: L12 (lists campus requests)
-- ─────────────────────────────────────────────────────────────
SELECT
    br.request_id,
    d.full_name       AS requester,
    d.campus,
    br.patient_name,
    br.blood_group,
    br.hospital_name,
    br.urgency,
    br.status
FROM blood_requests br
JOIN donors d ON br.requester_id = d.donor_id
ORDER BY FIELD(br.urgency, 'Critical', 'Urgent', 'Normal');


-- ─────────────────────────────────────────────────────────────
-- QUERY 2: AGGREGATION & GROUP BY
-- What it does: Groups donors by blood group to compute total donors, sum of donations, and average donations.
-- Where in Codebase:
--   * chatbot_api.php: L233 (system metrics summary)
-- ─────────────────────────────────────────────────────────────
SELECT
    blood_group,
    COUNT(*)              AS total_donors,
    SUM(total_donations)  AS total_donations,
    ROUND(AVG(total_donations), 1) AS avg_per_donor
FROM donors
GROUP BY blood_group
ORDER BY total_donors DESC;


-- ─────────────────────────────────────────────────────────────
-- QUERY 3: SUBQUERY
-- What it does: Selects donors with total donations above the global database average.
-- Where in Codebase: Used for admin report queries and top donor lists.
-- ─────────────────────────────────────────────────────────────
SELECT full_name, blood_group, campus, total_donations
FROM donors
WHERE total_donations > (
    SELECT AVG(total_donations) FROM donors
)
ORDER BY total_donations DESC;


-- ─────────────────────────────────────────────────────────────
-- QUERY 4: 3-TABLE JOIN
-- What it does: Links donor profiles with request details through responses.
-- Where in Codebase:
--   * dashboard.php: L29 (lists responses a donor has made)
-- ─────────────────────────────────────────────────────────────
SELECT
    d.full_name       AS donor_name,
    d.blood_group,
    br.patient_name,
    br.hospital_name,
    br.urgency,
    r.message,
    r.status          AS response_status,
    r.responded_at
FROM responses r
JOIN donors d         ON r.donor_id   = d.donor_id
JOIN blood_requests br ON r.request_id = br.request_id
ORDER BY r.responded_at DESC;


-- ─────────────────────────────────────────────────────────────
-- QUERY 5: CASE + DATEDIFF
-- What it does: Computes days since last donation and uses conditional logic for active eligibility.
-- Where in Codebase:
--   * database.sql: L138 (logic wrapped in eligible_donors view)
--   * donors.php: L8 (displays status on directory lists)
-- ─────────────────────────────────────────────────────────────
SELECT
    full_name,
    blood_group,
    campus,
    last_donation_date,
    DATEDIFF(CURDATE(), last_donation_date) AS days_since_last,
    CASE
        WHEN last_donation_date IS NULL                              THEN 'Never Donated — Eligible ✓'
        WHEN DATEDIFF(CURDATE(), last_donation_date) >= 90          THEN 'Eligible ✓'
        ELSE CONCAT('Not yet — wait ', 90 - DATEDIFF(CURDATE(), last_donation_date), ' more days')
    END AS eligibility_status
FROM donors
WHERE is_available = 1
ORDER BY eligibility_status;


-- ─────────────────────────────────────────────────────────────
-- QUERY 6: SET OPERATION — UNION
-- What it does: Merges donor activities (physical donation list + response list) into one timeline.
-- Where in Codebase: Admin reports and user participation tracking.
-- ─────────────────────────────────────────────────────────────
SELECT d.full_name, d.blood_group, d.campus, 'Donated Blood' AS activity
FROM donations dn
JOIN donors d ON dn.donor_id = d.donor_id
UNION
SELECT d.full_name, d.blood_group, d.campus, 'Responded to Request' AS activity
FROM responses r
JOIN donors d ON r.donor_id = d.donor_id
ORDER BY full_name;


-- ─────────────────────────────────────────────────────────────
-- QUERY 7: SET OPERATION — INTERSECT (simulated with IN)
-- What it does: Finds donors who have both logged a donation AND responded to a digital request.
-- Where in Codebase: Verification logic to recognize active community members.
-- ─────────────────────────────────────────────────────────────
SELECT full_name, blood_group, campus, total_donations
FROM donors
WHERE donor_id IN (SELECT donor_id FROM donations)
  AND donor_id IN (SELECT donor_id FROM responses);


-- ─────────────────────────────────────────────────────────────
-- QUERY 8: SET OPERATION — EXCEPT / DIFFERENCE (via LEFT JOIN)
-- What it does: Finds registered donors who have never posted a blood request.
-- Where in Codebase: Inactive account checks for targeted notification alerts.
-- ─────────────────────────────────────────────────────────────
SELECT d.full_name, d.blood_group, d.campus,
       COUNT(br.request_id) AS requests_posted
FROM donors d
LEFT JOIN blood_requests br ON d.donor_id = br.requester_id
GROUP BY d.donor_id, d.full_name, d.blood_group, d.campus
HAVING requests_posted = 0;


-- ─────────────────────────────────────────────────────────────
-- QUERY 9 & 10: VIEW
-- What it does: Queries the eligible_donors view to abstract eligibility calculations.
-- Where in Codebase:
--   * donors.php: L8 (displays donor directory)
--   * campus.php: L21 (campus donor lists)
-- ─────────────────────────────────────────────────────────────
SHOW CREATE VIEW eligible_donors;

SELECT full_name, blood_group, campus, eligibility_status, days_since_donation
FROM eligible_donors
ORDER BY eligibility_status, total_donations DESC;


-- ─────────────────────────────────────────────────────────────
-- QUERY 11, 12, & 13: INDEXING & EXPLAIN
-- What it does: Displays indexes and queries using EXPLAIN to show optimization.
-- Where in Codebase:
--   * database.sql: L64-L68 (defines indexes to optimize filters)
-- ─────────────────────────────────────────────────────────────
SHOW INDEX FROM donors;

EXPLAIN SELECT full_name, phone FROM donors WHERE blood_group = 'O-';

EXPLAIN SELECT * FROM blood_requests WHERE status = 'Open';


-- ─────────────────────────────────────────────────────────────
-- QUERY 14: TRIGGER DEMO
-- What it does: Verifies that inserting a donation auto-increments donations and updates last donation date.
-- Where in Codebase:
--   * database.sql: L90-L98 (trigger definition)
--   * dashboard.php: L19 (runs on logging physical donations)
-- ─────────────────────────────────────────────────────────────
SELECT donor_id, full_name, total_donations, last_donation_date
FROM donors WHERE donor_id = 3;

INSERT INTO donations (donor_id, donation_date, location, notes)
VALUES (3, CURDATE(), 'Dhaka Medical College', 'Trigger demo');

SELECT donor_id, full_name, total_donations, last_donation_date
FROM donors WHERE donor_id = 3;


-- ─────────────────────────────────────────────────────────────
-- QUERY 15: STORED PROCEDURE
-- What it does: Calls stored procedure GetEligibleDonorsByGroup to return filtered list.
-- Where in Codebase:
--   * database.sql: L123-L132 (stored procedure definition)
-- ─────────────────────────────────────────────────────────────
CALL GetEligibleDonorsByGroup('O+');
CALL GetEligibleDonorsByGroup('B-');


-- ─────────────────────────────────────────────────────────────
-- QUERY 16: CHECK CONSTRAINT
-- What it does: Tests units_needed constraint by trying to insert a request for 999 units (which fails).
-- Where in Codebase:
--   * database.sql: L78 (defines check constraint limits)
--   * request.php: L55 (validates submit requests)
-- ─────────────────────────────────────────────────────────────
INSERT INTO blood_requests
    (requester_id, patient_name, blood_group, units_needed,
     hospital_name, location, contact_phone, urgency, needed_by)
VALUES
    (1, 'Test Patient', 'O+', 999,
     'Test Hospital', 'Dhaka', '01711111111', 'Normal', '2026-12-01');
