-- ============================================================================
-- Migration: automated chemical codes, volume/weight unit type, issued-by / issued-to
-- ============================================================================
-- For databases created from the PREVIOUS chemical_inventory.sql (fresh installs of the new file do not need this).
-- Run ONCE (MySQL 8 has no "ADD COLUMN IF NOT EXISTS"):   mysql -u root < database/migrations/2026-10-chemical-codes-and-issue-fields.sql
-- Back up first.  Safe to run on a database that already holds receipts and usage.
--
-- 1. measurement_units.unit_type            Volume (L, mL)  /  Weight (kg, g, mg)
-- 2. chemicals.abbreviation                 from the list in STEP 0 below; chemicals not listed get the first 3 letters/digits of the name
-- 3. receipts.chemical_code                 every existing receipt gets NARA/ACL/<abbr>/NN in received-date order
--
--    !! Codes are permanent once created, so CHOOSE THE ABBREVIATIONS FIRST: edit the list in STEP 0 (one row per existing
--    !! chemical name).  The last query of this script lists abbreviations shared by several chemicals - they share one counter,
--    !! so codes stay unique, but separate abbreviations are easier to read.
-- 4. chemical_code_sequences                counters continue after the backfilled numbers
-- 5. usage_transactions                     used_by_user_id -> issued_by_user_id, new issued_to / issued_to_user_id
-- 6. v_receipt_balance                      exposes chemical_code
-- ============================================================================
USE `chemical_inventory`;

-- must match Config/config.php  coding.institution / coding.default_section
SET @inst    = 'NARA';
SET @section = 'ACL';

-- 1. volume / weight ----------------------------------------------------------
ALTER TABLE measurement_units
    ADD COLUMN unit_type ENUM('Volume', 'Weight') NOT NULL DEFAULT 'Volume' AFTER abbreviation;
UPDATE measurement_units SET unit_type = 'Weight' WHERE abbreviation IN ('kg', 'g', 'mg');

-- STEP 0: your abbreviations (2-6 letters/digits).  Chemical name exactly as it is in the database -> abbreviation.
--         The rows below are EXAMPLES: replace them with your own chemicals (unmatched names are simply ignored).
CREATE TEMPORARY TABLE abbr_override (
    chemical_name VARCHAR(150) NOT NULL PRIMARY KEY,
    abbreviation  VARCHAR(10)  NOT NULL
);
INSERT INTO abbr_override (chemical_name, abbreviation) VALUES
    ('Acetone',                  'ACT'),
    ('Ethanol (Absolute)',       'ETH'),
    ('Hydrochloric Acid',        'HCL'),
    ('Sulfuric Acid',            'SUL'),
    ('Nitric Acid',              'NIT'),
    ('Sodium Chloride',          'NACL'),
    ('Sodium Hydroxide Pellets', 'NAOH'),
    ('Phenolphthalein Solution', 'PHT');

-- 2. abbreviation --------------------------------------------------------------
ALTER TABLE chemicals
    ADD COLUMN abbreviation VARCHAR(10) NULL AFTER chemical_name,
    ADD INDEX idx_chem_abbreviation (abbreviation);
UPDATE chemicals c JOIN abbr_override o ON o.chemical_name = c.chemical_name
   SET c.abbreviation = UPPER(o.abbreviation);
UPDATE chemicals
   SET abbreviation = UPPER(LEFT(REGEXP_REPLACE(chemical_name, '[^A-Za-z0-9]', ''), 3))
 WHERE abbreviation IS NULL;
UPDATE chemicals SET abbreviation = 'CHM' WHERE abbreviation IS NULL OR CHAR_LENGTH(abbreviation) < 2;

-- 3. chemical code on every receipt ---------------------------------------------
ALTER TABLE receipts
    ADD COLUMN chemical_code VARCHAR(40) NULL AFTER receipt_id,
    ADD UNIQUE KEY uq_receipt_chemical_code (chemical_code);

UPDATE receipts r
  JOIN (SELECT x.receipt_id,
               CONCAT(@inst, '/', @section, '/', x.abbreviation, '/',
                      LPAD(ROW_NUMBER() OVER (PARTITION BY x.abbreviation ORDER BY x.received_date, x.receipt_id), 2, '0')) AS code
          FROM (SELECT r2.receipt_id, r2.received_date, c.abbreviation
                  FROM receipts r2 JOIN chemicals c ON c.chemical_id = r2.chemical_id) x) y
    ON y.receipt_id = r.receipt_id
   SET r.chemical_code = y.code;

-- 4. sequence counters ------------------------------------------------------------
CREATE TABLE chemical_code_sequences (
    institution VARCHAR(10) NOT NULL,
    section VARCHAR(10) NOT NULL,
    abbreviation VARCHAR(10) NOT NULL,
    last_seq INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (institution, section, abbreviation)
);
INSERT INTO chemical_code_sequences (institution, section, abbreviation, last_seq)
SELECT @inst, @section, c.abbreviation, COUNT(*)
  FROM receipts r JOIN chemicals c ON c.chemical_id = r.chemical_id
 GROUP BY c.abbreviation;

-- 5. issued by / issued to -----------------------------------------------------------
ALTER TABLE usage_transactions
    CHANGE used_by_user_id issued_by_user_id BIGINT NOT NULL,
    ADD COLUMN issued_to VARCHAR(150) NULL AFTER issued_by_user_id,
    ADD COLUMN issued_to_user_id BIGINT NULL AFTER issued_to;

-- 6. view -----------------------------------------------------------------------------
CREATE OR REPLACE VIEW v_receipt_balance AS
SELECT r.receipt_id,
       r.chemical_code,
       r.chemical_id,
       r.lot_batch_no,
       r.received_date,
       r.expiry_date,
       r.unit_id,
       r.total_received_quantity,
       COALESCE(SUM(u.quantity_used), 0)                              AS total_used,
       r.total_received_quantity - COALESCE(SUM(u.quantity_used), 0)  AS balance
FROM receipts r
LEFT JOIN usage_transactions u ON u.receipt_id = r.receipt_id
GROUP BY r.receipt_id;

-- REVIEW: abbreviations shared by more than one chemical (they share one counter, codes stay unique)
SELECT abbreviation, COUNT(*) AS chemicals, GROUP_CONCAT(chemical_name ORDER BY chemical_name SEPARATOR ', ') AS used_by
  FROM chemicals GROUP BY abbreviation HAVING COUNT(*) > 1;
