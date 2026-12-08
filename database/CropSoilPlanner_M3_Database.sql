-- =====================================================================
-- Crop Soil Planner | DBSYS32 Final Project | Milestone 3: Database + Tests
-- System : Crop Rotation & Fertilizer Record Management System
-- Target : MySQL 8.0.16+ (CHECK constraints are enforced from 8.0.16;
--          window functions need 8.0). Also written to work on the
--          MariaDB 10.5+ that ships with XAMPP.
-- Run    : run this file on an empty server (phpMyAdmin > Import, MySQL
--          Workbench, or: mysql -u root -p < CropSoilPlanner_M3_Database.sql)
--          Everything (objects and tests) is in this one file.
--
-- Contents
--   1. Database and tables (PK, FK, NOT NULL, UNIQUE, CHECK, DEFAULT)
--   2. Sample data (at least 10 rows per main table)
--   3. Test helper + constraint tests
--   4. Functions   (+ tests, used inside SELECT)
--   5. Triggers    (+ tests, BEFORE and AFTER)
--   6. Stored procedures (+ tests, one uses IN and OUT parameters)
--
-- Business rule numbers refer to the Milestone 1 proposal:
--   R1  unique field name             R6  fertilizer needs field + season
--   R2  crop needs name/type/family   R7  fertilizer quantity > 0, no blanks
--   R3  history needs field + season  R8  recommendations use history + rules
--   R4  one crop per field per season R9  each recommendation is explained
--   R5  no same-family crop in the previous season
--   R10 authentication / logout is handled in the PHP layer (sessions);
--       the database side is users.email UNIQUE and password_hash NOT NULL.
--
-- Note: the recommendation RESULTS and explanations are stored in MongoDB
-- by the application (Milestone 2, Section 4). sp_recommend_crops produces
-- them from MySQL data; PHP saves the snapshot in MongoDB.
-- Note: table activity_log is an addition to the 9 tables of Milestone 2.
-- It is written by the AFTER triggers (audit trail for Rule 10).
-- =====================================================================

-- =====================================================================
-- 1. DATABASE AND TABLES
-- =====================================================================
DROP DATABASE IF EXISTS cropsoil_planner;
CREATE DATABASE cropsoil_planner
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE cropsoil_planner;

-- users: farm manager account (R10 data side)
CREATE TABLE users (
    user_id        INT          NOT NULL AUTO_INCREMENT,
    full_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL,
    contact_number VARCHAR(20)  NULL,
    password_hash  VARCHAR(255) NOT NULL,
    CONSTRAINT pk_users PRIMARY KEY (user_id),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT chk_users_name CHECK (TRIM(full_name) <> ''),
    CONSTRAINT chk_users_email CHECK (email LIKE '%_@_%.__%')
) ENGINE = InnoDB;

-- fields: farm fields managed by a user (R1)
CREATE TABLE fields (
    field_id      INT          NOT NULL AUTO_INCREMENT,
    user_id       INT          NOT NULL,
    field_name    VARCHAR(100) NOT NULL,
    area_hectares DECIMAL(8,2) NOT NULL,
    location      VARCHAR(150) NULL,
    CONSTRAINT pk_fields PRIMARY KEY (field_id),
    CONSTRAINT uq_fields_name UNIQUE (field_name),
    CONSTRAINT fk_fields_user FOREIGN KEY (user_id) REFERENCES users (user_id),
    CONSTRAINT chk_fields_name CHECK (TRIM(field_name) <> ''),
    CONSTRAINT chk_fields_area CHECK (area_hectares > 0)
) ENGINE = InnoDB;

-- plant_families: lookup
CREATE TABLE plant_families (
    family_id   INT         NOT NULL AUTO_INCREMENT,
    family_name VARCHAR(80) NOT NULL,
    CONSTRAINT pk_plant_families PRIMARY KEY (family_id),
    CONSTRAINT uq_family_name UNIQUE (family_name),
    CONSTRAINT chk_family_name CHECK (TRIM(family_name) <> '')
) ENGINE = InnoDB;

-- crops: catalogue, every crop has name, type and family (R2)
CREATE TABLE crops (
    crop_id   INT          NOT NULL AUTO_INCREMENT,
    crop_name VARCHAR(100) NOT NULL,
    crop_type VARCHAR(50)  NOT NULL,
    family_id INT          NOT NULL,
    CONSTRAINT pk_crops PRIMARY KEY (crop_id),
    CONSTRAINT uq_crop_name UNIQUE (crop_name),
    CONSTRAINT fk_crops_family FOREIGN KEY (family_id) REFERENCES plant_families (family_id),
    CONSTRAINT chk_crop_name CHECK (TRIM(crop_name) <> ''),
    CONSTRAINT chk_crop_type CHECK (TRIM(crop_type) <> '')
) ENGINE = InnoDB;

-- seasons: planting seasons
CREATE TABLE seasons (
    season_id   INT         NOT NULL AUTO_INCREMENT,
    season_name VARCHAR(80) NOT NULL,
    start_date  DATE        NOT NULL,
    end_date    DATE        NOT NULL,
    CONSTRAINT pk_seasons PRIMARY KEY (season_id),
    CONSTRAINT uq_season_name UNIQUE (season_name),
    CONSTRAINT chk_season_dates CHECK (end_date > start_date)
) ENGINE = InnoDB;

-- crop_history: which crop in which field in which season (R3, R4)
CREATE TABLE crop_history (
    history_id    INT  NOT NULL AUTO_INCREMENT,
    field_id      INT  NOT NULL,
    season_id     INT  NOT NULL,
    crop_id       INT  NOT NULL,
    planting_date DATE NULL,
    harvest_date  DATE NULL,
    CONSTRAINT pk_crop_history PRIMARY KEY (history_id),
    CONSTRAINT uq_history_field_season UNIQUE (field_id, season_id),          -- R4
    CONSTRAINT fk_history_field  FOREIGN KEY (field_id)  REFERENCES fields (field_id),   -- R3
    CONSTRAINT fk_history_season FOREIGN KEY (season_id) REFERENCES seasons (season_id), -- R3
    CONSTRAINT fk_history_crop   FOREIGN KEY (crop_id)   REFERENCES crops (crop_id),
    CONSTRAINT chk_history_dates CHECK (harvest_date IS NULL OR planting_date IS NULL
                                        OR harvest_date >= planting_date)
) ENGINE = InnoDB;

-- fertilizers: catalogue
CREATE TABLE fertilizers (
    fertilizer_id   INT          NOT NULL AUTO_INCREMENT,
    fertilizer_name VARCHAR(100) NOT NULL,
    fertilizer_type VARCHAR(50)  NOT NULL,
    CONSTRAINT pk_fertilizers PRIMARY KEY (fertilizer_id),
    CONSTRAINT uq_fertilizer_name UNIQUE (fertilizer_name),
    CONSTRAINT chk_fert_name CHECK (TRIM(fertilizer_name) <> ''),
    CONSTRAINT chk_fert_type CHECK (TRIM(fertilizer_type) <> '')           -- R7
) ENGINE = InnoDB;

-- fertilizer_records: fertilizer applied to a field in a season (R6, R7)
CREATE TABLE fertilizer_records (
    record_id        INT           NOT NULL AUTO_INCREMENT,
    field_id         INT           NOT NULL,
    season_id        INT           NOT NULL,
    fertilizer_id    INT           NOT NULL,
    quantity_kg      DECIMAL(10,2) NOT NULL,
    application_date DATE          NOT NULL,
    CONSTRAINT pk_fertilizer_records PRIMARY KEY (record_id),
    CONSTRAINT uq_fert_application UNIQUE (field_id, season_id, fertilizer_id, application_date),
    CONSTRAINT fk_fertrec_field  FOREIGN KEY (field_id)      REFERENCES fields (field_id),      -- R6
    CONSTRAINT fk_fertrec_season FOREIGN KEY (season_id)     REFERENCES seasons (season_id),    -- R6
    CONSTRAINT fk_fertrec_fert   FOREIGN KEY (fertilizer_id) REFERENCES fertilizers (fertilizer_id),
    CONSTRAINT chk_fertrec_qty CHECK (quantity_kg > 0)                      -- R7
) ENGINE = InnoDB;

-- rotation_rules: used by the recommender (R5, R8)
-- min_seasons_gap = number of seasons that must pass before the family may
-- return (1 = not in the immediately previous season). family_id NULL = all families.
CREATE TABLE rotation_rules (
    rule_id          INT          NOT NULL AUTO_INCREMENT,
    rule_name        VARCHAR(100) NOT NULL,
    rule_description VARCHAR(255) NOT NULL,
    min_seasons_gap  TINYINT UNSIGNED NOT NULL,
    family_id        INT          NULL,
    is_active        BOOLEAN      NOT NULL DEFAULT TRUE,
    CONSTRAINT pk_rotation_rules PRIMARY KEY (rule_id),
    CONSTRAINT uq_rule_name UNIQUE (rule_name),
    CONSTRAINT fk_rules_family FOREIGN KEY (family_id) REFERENCES plant_families (family_id),
    CONSTRAINT chk_rule_gap CHECK (min_seasons_gap >= 1)
) ENGINE = InnoDB;

-- activity_log: filled by the AFTER triggers (audit trail)
CREATE TABLE activity_log (
    log_id      INT          NOT NULL AUTO_INCREMENT,
    table_name  VARCHAR(50)  NOT NULL,
    action_type VARCHAR(10)  NOT NULL,
    record_id   INT          NOT NULL,
    details     VARCHAR(255) NULL,
    logged_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_activity_log PRIMARY KEY (log_id)
) ENGINE = InnoDB;


-- =====================================================================
-- 2. SAMPLE DATA (loaded before the triggers exist, so the activity log starts empty)
-- =====================================================================
INSERT INTO users (user_id, full_name, email, contact_number, password_hash) VALUES
(1,  'Maria Santos',     'maria.santos@cropsoil.ph',    '09171234501', SHA2('Sample#Pass1', 256)),
(2,  'Juan Dela Cruz',   'juan.delacruz@cropsoil.ph',   '09171234502', SHA2('Sample#Pass2', 256)),
(3,  'Ana Reyes',        'ana.reyes@cropsoil.ph',       '09171234503', SHA2('Sample#Pass3', 256)),
(4,  'Pedro Garcia',     'pedro.garcia@cropsoil.ph',    '09171234504', SHA2('Sample#Pass4', 256)),
(5,  'Liza Mendoza',     'liza.mendoza@cropsoil.ph',    '09171234505', SHA2('Sample#Pass5', 256)),
(6,  'Carlos Ramos',     'carlos.ramos@cropsoil.ph',    '09171234506', SHA2('Sample#Pass6', 256)),
(7,  'Elena Bautista',   'elena.bautista@cropsoil.ph',  '09171234507', SHA2('Sample#Pass7', 256)),
(8,  'Ramon Villanueva', 'ramon.villanueva@cropsoil.ph','09171234508', SHA2('Sample#Pass8', 256)),
(9,  'Grace Aquino',     'grace.aquino@cropsoil.ph',    '09171234509', SHA2('Sample#Pass9', 256)),
(10, 'Mark Torres',      'mark.torres@cropsoil.ph',     '09171234510', SHA2('Sample#Pass10', 256));

INSERT INTO fields (field_id, user_id, field_name, area_hectares, location) VALUES
(1,  1, 'North Plot A',      2.50, 'Brgy. Pajac, Lapu-Lapu City'),
(2,  1, 'South Plot B',      1.80, 'Brgy. Pusok, Lapu-Lapu City'),
(3,  1, 'East Plot C',       3.20, 'Brgy. Maribago, Lapu-Lapu City'),
(4,  2, 'West Plot D',       1.25, 'Brgy. Basak, Lapu-Lapu City'),
(5,  2, 'Upper Terrace 1',   0.90, 'Brgy. Marigondon, Lapu-Lapu City'),
(6,  3, 'Lower Terrace 2',   2.00, 'Brgy. Subabasbas, Lapu-Lapu City'),
(7,  3, 'Riverside Plot',    1.50, 'Brgy. Calawisan, Lapu-Lapu City'),
(8,  4, 'Hillside Plot',     4.00, 'Brgy. Canjulao, Lapu-Lapu City'),
(9,  5, 'Greenhouse Plot',   0.75, 'Brgy. Gun-ob, Lapu-Lapu City'),
(10, 6, 'Orchard Edge Plot', 1.10, 'Brgy. Babag, Lapu-Lapu City');

INSERT INTO plant_families (family_id, family_name) VALUES
(1,  'Solanaceae'),
(2,  'Poaceae'),
(3,  'Fabaceae'),
(4,  'Brassicaceae'),
(5,  'Cucurbitaceae'),
(6,  'Amaryllidaceae'),
(7,  'Apiaceae'),
(8,  'Malvaceae'),
(9,  'Convolvulaceae'),
(10, 'Asteraceae');

INSERT INTO crops (crop_id, crop_name, crop_type, family_id) VALUES
(1,  'Tomato',       'Vegetable', 1),
(2,  'Eggplant',     'Vegetable', 1),
(3,  'Chili Pepper', 'Vegetable', 1),
(4,  'Corn',         'Cereal',    2),
(5,  'Rice',         'Cereal',    2),
(6,  'Mung Bean',    'Legume',    3),
(7,  'Peanut',       'Legume',    3),
(8,  'Cabbage',      'Vegetable', 4),
(9,  'Pechay',       'Vegetable', 4),
(10, 'Squash',       'Vegetable', 5),
(11, 'Cucumber',     'Vegetable', 5),
(12, 'Onion',        'Vegetable', 6),
(13, 'Carrot',       'Vegetable', 7),
(14, 'Okra',         'Vegetable', 8),
(15, 'Sweet Potato', 'Root Crop', 9),
(16, 'Lettuce',      'Vegetable', 10);

INSERT INTO seasons (season_id, season_name, start_date, end_date) VALUES
(1,  'Wet 2022',    '2022-06-01', '2022-11-30'),
(2,  'Dry 2022-23', '2022-12-01', '2023-05-31'),
(3,  'Wet 2023',    '2023-06-01', '2023-11-30'),
(4,  'Dry 2023-24', '2023-12-01', '2024-05-31'),
(5,  'Wet 2024',    '2024-06-01', '2024-11-30'),
(6,  'Dry 2024-25', '2024-12-01', '2025-05-31'),
(7,  'Wet 2025',    '2025-06-01', '2025-11-30'),
(8,  'Dry 2025-26', '2025-12-01', '2026-05-31'),
(9,  'Wet 2026',    '2026-06-01', '2026-11-30'),
(10, 'Dry 2026-27', '2026-12-01', '2027-05-31');

INSERT INTO crop_history (history_id, field_id, season_id, crop_id, planting_date, harvest_date) VALUES
(1,  1,  7, 8,  '2025-06-10', '2025-09-05'),
(2,  1,  8, 4,  '2025-12-05', '2026-04-10'),
(3,  1,  9, 1,  '2026-06-10', '2026-09-20'),
(4,  2,  7, 1,  '2025-06-15', '2025-09-25'),
(5,  2,  8, 6,  '2025-12-10', '2026-02-20'),
(6,  2,  9, 4,  '2026-06-12', '2026-10-05'),
(7,  3,  8, 5,  '2025-12-08', '2026-04-15'),
(8,  3,  9, 7,  '2026-06-20', '2026-10-10'),
(9,  4,  9, 8,  '2026-06-18', '2026-09-01'),
(10, 5,  9, 10, '2026-06-25', '2026-09-30'),
(11, 6,  8, 13, '2025-12-12', '2026-03-20'),
(12, 6,  9, 12, '2026-06-22', '2026-10-30'),
(13, 7,  9, 15, '2026-06-28', '2026-11-10'),
(14, 8,  9, 14, '2026-07-02', NULL),
(15, 9,  9, 3,  '2026-06-30', NULL),
(16, 10, 9, 16, '2026-07-05', '2026-09-12');

INSERT INTO fertilizers (fertilizer_id, fertilizer_name, fertilizer_type) VALUES
(1,  'Urea 46-0-0',               'Nitrogen'),
(2,  'Complete 14-14-14',         'Compound NPK'),
(3,  'Ammonium Sulfate 21-0-0',   'Nitrogen'),
(4,  'Ammonium Phosphate 16-20-0','Compound NPK'),
(5,  'Muriate of Potash 0-0-60',  'Potassium'),
(6,  'Triple Superphosphate 0-46-0','Phosphorus'),
(7,  'Vermicompost',              'Organic'),
(8,  'Chicken Manure Compost',    'Organic'),
(9,  'Calcium Nitrate',           'Calcium'),
(10, 'Rock Phosphate',            'Phosphorus');

INSERT INTO fertilizer_records (record_id, field_id, season_id, fertilizer_id, quantity_kg, application_date) VALUES
(1,  1, 9, 2, 150.00, '2026-06-12'),
(2,  1, 9, 1,  80.00, '2026-07-10'),
(3,  2, 9, 2, 120.00, '2026-06-14'),
(4,  2, 9, 3,  60.00, '2026-07-15'),
(5,  3, 9, 7, 300.00, '2026-06-22'),
(6,  4, 9, 1,  70.00, '2026-06-20'),
(7,  5, 9, 8, 250.00, '2026-06-27'),
(8,  6, 9, 2,  90.00, '2026-06-24'),
(9,  7, 9, 5,  55.00, '2026-07-01'),
(10, 8, 9, 4,  65.00, '2026-07-05'),
(11, 1, 8, 1, 100.00, '2025-12-10'),
(12, 1, 8, 6,  45.00, '2025-12-20'),
(13, 9, 9, 9,  40.00, '2026-07-02');

INSERT INTO rotation_rules (rule_id, rule_name, rule_description, min_seasons_gap, family_id, is_active) VALUES
(1,  'No same family in consecutive seasons', 'A crop may not follow a crop of the same plant family in the next season (Rule 5).', 1, NULL, TRUE),
(2,  'Solanaceae 3-season rest',     'Tomato, eggplant and pepper need three seasons before Solanaceae returns.', 3, 1,  TRUE),
(3,  'Brassicaceae 2-season rest',   'Cabbage-family crops need two seasons before returning.',                   2, 4,  TRUE),
(4,  'Cucurbitaceae 2-season rest',  'Squash-family crops need two seasons before returning.',                    2, 5,  TRUE),
(5,  'Amaryllidaceae 2-season rest', 'Onion-family crops need two seasons before returning.',                     2, 6,  TRUE),
(6,  'Apiaceae 2-season rest',       'Carrot-family crops need two seasons before returning.',                    2, 7,  TRUE),
(7,  'Malvaceae 2-season rest',      'Okra-family crops need two seasons before returning.',                      2, 8,  TRUE),
(8,  'Convolvulaceae 2-season rest', 'Sweet potato needs two seasons before returning.',                          2, 9,  TRUE),
(9,  'Asteraceae 2-season rest',     'Lettuce-family crops need two seasons before returning.',                   2, 10, TRUE),
(10, 'Poaceae 2-season rest',        'Cereal crops need two seasons before returning (currently switched off).',  2, 2,  FALSE);

-- Row counts (every main table must show at least 10)
SELECT 'users' AS table_name, COUNT(*) AS row_count FROM users
UNION ALL SELECT 'fields',             COUNT(*) FROM fields
UNION ALL SELECT 'plant_families',     COUNT(*) FROM plant_families
UNION ALL SELECT 'crops',              COUNT(*) FROM crops
UNION ALL SELECT 'seasons',            COUNT(*) FROM seasons
UNION ALL SELECT 'crop_history',       COUNT(*) FROM crop_history
UNION ALL SELECT 'fertilizers',        COUNT(*) FROM fertilizers
UNION ALL SELECT 'fertilizer_records', COUNT(*) FROM fertilizer_records
UNION ALL SELECT 'rotation_rules',     COUNT(*) FROM rotation_rules;


-- =====================================================================
-- 3. TEST HELPER + CONSTRAINT TESTS
-- sp_expect_error runs one statement that is SUPPOSED to fail. It catches the error,
-- so the script keeps running, and shows the error number and exact message
-- (screenshot this). If the statement is accepted it shows FAIL.
-- =====================================================================
DROP PROCEDURE IF EXISTS sp_expect_error;

DELIMITER $$

CREATE PROCEDURE sp_expect_error(IN p_test_label VARCHAR(150), IN p_sql TEXT)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1
            @t_errno = MYSQL_ERRNO,
            @t_state = RETURNED_SQLSTATE,
            @t_msg   = MESSAGE_TEXT;
        SELECT p_test_label                     AS test,
               'PASS - statement was rejected'  AS result,
               @t_errno                         AS error_no,
               @t_state                         AS sqlstate,
               @t_msg                           AS error_message,
               p_sql                            AS statement_tested;
    END;

    SET @t_sql = p_sql;
    PREPARE t_stmt FROM @t_sql;
    EXECUTE t_stmt;
    DEALLOCATE PREPARE t_stmt;

    SELECT p_test_label AS test,
           'FAIL - statement was accepted (rule not enforced)' AS result,
           NULL AS error_no, NULL AS sqlstate, NULL AS error_message,
           p_sql AS statement_tested;
END$$

DELIMITER ;

-- TEST 01 | Rule 1 | duplicate field name is rejected (UNIQUE uq_fields_name)
CALL sp_expect_error('TEST 01 - Rule 1: duplicate field name',
  'INSERT INTO fields (user_id, field_name, area_hectares, location) VALUES (1, ''North Plot A'', 1.00, ''Test'')');

-- TEST 02 | Rule 2 | crop without a plant family is rejected (family_id NOT NULL)
CALL sp_expect_error('TEST 02 - Rule 2: crop without plant family',
  'INSERT INTO crops (crop_name, crop_type, family_id) VALUES (''Test Crop'', ''Vegetable'', NULL)');

-- TEST 03 | Rule 2 | crop with a blank crop type is rejected (CHECK chk_crop_type)
CALL sp_expect_error('TEST 03 - Rule 2: crop with blank crop type',
  'INSERT INTO crops (crop_name, crop_type, family_id) VALUES (''Test Crop'', '''', 1)');

-- TEST 04 | Rule 3 | crop history for a field that does not exist (FK fk_history_field)
CALL sp_expect_error('TEST 04 - Rule 3: history for a non-existent field',
  'INSERT INTO crop_history (field_id, season_id, crop_id, planting_date) VALUES (999, 9, 1, ''2026-06-10'')');

-- TEST 05 | Rule 4 | second crop for the same field and season (UNIQUE uq_history_field_season)
CALL sp_expect_error('TEST 05 - Rule 4: two crops, same field and season',
  'INSERT INTO crop_history (field_id, season_id, crop_id, planting_date) VALUES (1, 9, 2, ''2026-06-15'')');

-- TEST 06 | Rule 6 | fertilizer record for a season that does not exist (FK fk_fertrec_season)
CALL sp_expect_error('TEST 06 - Rule 6: fertilizer for a non-existent season',
  'INSERT INTO fertilizer_records (field_id, season_id, fertilizer_id, quantity_kg, application_date) VALUES (1, 99, 1, 10.00, ''2026-06-15'')');

-- TEST 07 | Rule 7 | negative fertilizer quantity (CHECK chk_fertrec_qty)
CALL sp_expect_error('TEST 07 - Rule 7: fertilizer quantity not greater than zero',
  'INSERT INTO fertilizer_records (field_id, season_id, fertilizer_id, quantity_kg, application_date) VALUES (1, 9, 1, -5.00, ''2026-08-01'')');

-- TEST 08 | Rule 7 | fertilizer with an empty type (CHECK chk_fert_type)
CALL sp_expect_error('TEST 08 - Rule 7: fertilizer with empty type',
  'INSERT INTO fertilizers (fertilizer_name, fertilizer_type) VALUES (''Test Fertilizer'', '''')');

-- TEST 09 | Rule 10 (data side) | two accounts with the same email (UNIQUE uq_users_email)
CALL sp_expect_error('TEST 09 - Rule 10: duplicate user email',
  'INSERT INTO users (full_name, email, password_hash) VALUES (''Copy Cat'', ''maria.santos@cropsoil.ph'', ''x'')');

-- TEST 10 | Rule 1 (valid field record) | area must be greater than zero (CHECK chk_fields_area)
CALL sp_expect_error('TEST 10 - field area of zero hectares',
  'INSERT INTO fields (user_id, field_name, area_hectares) VALUES (1, ''Zero Plot'', 0)');

-- TEST 11 | season dates | end date must be after start date (CHECK chk_season_dates)
CALL sp_expect_error('TEST 11 - season ends before it starts',
  'INSERT INTO seasons (season_name, start_date, end_date) VALUES (''Bad Season'', ''2027-06-01'', ''2027-01-01'')');

-- TEST 12 | Rule 8 | rotation rule gap must be at least 1 (CHECK chk_rule_gap)
CALL sp_expect_error('TEST 12 - rotation rule with gap of 0',
  'INSERT INTO rotation_rules (rule_name, rule_description, min_seasons_gap) VALUES (''Bad Rule'', ''gap 0'', 0)');

-- TEST 13 | Rule 3 | a field that has planting history cannot be deleted (FK RESTRICT)
CALL sp_expect_error('TEST 13 - Rule 3: delete a field that has crop history',
  'DELETE FROM fields WHERE field_id = 1');


-- =====================================================================
-- 4. FUNCTIONS (each is used inside a SELECT in its test)
-- =====================================================================
DELIMITER $$

-- fn_total_fertilizer_kg: total kg of fertilizer applied to a field in a season
CREATE FUNCTION fn_total_fertilizer_kg(p_field_id INT, p_season_id INT)
RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
    DECLARE v_total DECIMAL(12,2);
    SELECT COALESCE(SUM(quantity_kg), 0) INTO v_total
    FROM fertilizer_records
    WHERE field_id = p_field_id AND season_id = p_season_id;
    RETURN v_total;
END$$

-- fn_fertilizer_kg_per_ha: total kg divided by the field area
CREATE FUNCTION fn_fertilizer_kg_per_ha(p_field_id INT, p_season_id INT)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
    DECLARE v_area DECIMAL(8,2);
    SELECT area_hectares INTO v_area FROM fields WHERE field_id = p_field_id;
    IF v_area IS NULL OR v_area = 0 THEN
        RETURN NULL;
    END IF;
    RETURN ROUND(fn_total_fertilizer_kg(p_field_id, p_season_id) / v_area, 2);
END$$

-- fn_previous_crop_family: plant family of the most recent crop planted in the
-- field BEFORE the given season (NULL when there is no earlier record)
CREATE FUNCTION fn_previous_crop_family(p_field_id INT, p_season_id INT)
RETURNS VARCHAR(80)
READS SQL DATA
BEGIN
    DECLARE v_family VARCHAR(80);
    SELECT pf.family_name INTO v_family
    FROM crop_history h
    JOIN seasons s         ON s.season_id  = h.season_id
    JOIN crops c           ON c.crop_id    = h.crop_id
    JOIN plant_families pf ON pf.family_id = c.family_id
    WHERE h.field_id = p_field_id
      AND s.start_date < (SELECT start_date FROM seasons WHERE season_id = p_season_id)
    ORDER BY s.start_date DESC
    LIMIT 1;
    RETURN v_family;
END$$

-- fn_violates_rotation: 1 if the crop belongs to the same plant family as the crop
-- planted in the season immediately before the target season (Rule 5), else 0
CREATE FUNCTION fn_violates_rotation(p_field_id INT, p_target_season_id INT, p_crop_id INT)
RETURNS TINYINT
READS SQL DATA
BEGIN
    DECLARE v_hits INT;
    SELECT COUNT(*) INTO v_hits
    FROM crop_history h
    JOIN crops prev ON prev.crop_id = h.crop_id
    JOIN crops cand ON cand.crop_id = p_crop_id
    WHERE h.field_id = p_field_id
      AND prev.family_id = cand.family_id
      AND h.season_id = (SELECT s.season_id
                         FROM seasons s
                         WHERE s.start_date < (SELECT start_date FROM seasons
                                               WHERE season_id = p_target_season_id)
                         ORDER BY s.start_date DESC
                         LIMIT 1);
    RETURN IF(v_hits > 0, 1, 0);
END$$

DELIMITER ;

-- TEST 14 | Rules 6, 7 | functions inside a SELECT: fertilizer totals per field, Wet 2026 (season 9)
-- Expected: North Plot A = 230.00 kg and 92.00 kg/ha; South Plot B = 180.00 kg and 100.00 kg/ha;
--           Orchard Edge Plot (no record) = 0.00; family_before_dry_2026_27 shows the family of
--           each field's latest earlier crop (North Plot A = Solanaceae).
SELECT f.field_id,
       f.field_name,
       f.area_hectares,
       fn_total_fertilizer_kg(f.field_id, 9)    AS total_kg_wet_2026,
       fn_fertilizer_kg_per_ha(f.field_id, 9)   AS kg_per_hectare,
       fn_previous_crop_family(f.field_id, 10)  AS family_before_dry_2026_27
FROM fields f
ORDER BY f.field_id;

-- TEST 15 | Rule 5 | function inside a SELECT: which crops may NOT follow North Plot A (field 1)
--           in Dry 2026-27 (season 10). Tomato was planted last season, so every Solanaceae
--           crop (Tomato, Eggplant, Chili Pepper) must show blocked_by_rule_5 = 1.
SELECT c.crop_id,
       c.crop_name,
       pf.family_name,
       fn_violates_rotation(1, 10, c.crop_id) AS blocked_by_rule_5
FROM crops c
JOIN plant_families pf ON pf.family_id = c.family_id
ORDER BY blocked_by_rule_5 DESC, c.crop_name;


-- =====================================================================
-- 5. TRIGGERS (2 BEFORE, 2 AFTER)
-- =====================================================================
DELIMITER $$

-- BEFORE INSERT on crop_history: planting date must fall inside the season (Rule 3)
CREATE TRIGGER trg_crop_history_bi
BEFORE INSERT ON crop_history
FOR EACH ROW
BEGIN
    DECLARE v_start DATE;
    DECLARE v_end   DATE;
    SELECT start_date, end_date INTO v_start, v_end
    FROM seasons WHERE season_id = NEW.season_id;

    IF v_start IS NOT NULL AND NEW.planting_date IS NOT NULL
       AND (NEW.planting_date < v_start OR NEW.planting_date > v_end) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rule 3: planting date must fall inside the planting season.';
    END IF;
END$$

-- BEFORE INSERT on fertilizer_records: quantity > 0 (Rule 7) and date inside the season (Rule 6)
CREATE TRIGGER trg_fertilizer_records_bi
BEFORE INSERT ON fertilizer_records
FOR EACH ROW
BEGIN
    DECLARE v_start DATE;
    DECLARE v_end   DATE;

    IF NEW.quantity_kg IS NULL OR NEW.quantity_kg <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rule 7: fertilizer quantity must be greater than zero.';
    END IF;

    SELECT start_date, end_date INTO v_start, v_end
    FROM seasons WHERE season_id = NEW.season_id;

    IF v_start IS NOT NULL
       AND (NEW.application_date < v_start OR NEW.application_date > v_end) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rule 6: application date must fall inside the season of the record.';
    END IF;
END$$

-- AFTER INSERT on crop_history: write an audit row
CREATE TRIGGER trg_crop_history_ai
AFTER INSERT ON crop_history
FOR EACH ROW
BEGIN
    INSERT INTO activity_log (table_name, action_type, record_id, details)
    VALUES ('crop_history', 'INSERT', NEW.history_id,
            CONCAT('Field ', NEW.field_id, ' planted with crop ', NEW.crop_id,
                   ' in season ', NEW.season_id));
END$$

-- AFTER INSERT on fertilizer_records: write an audit row
CREATE TRIGGER trg_fertilizer_records_ai
AFTER INSERT ON fertilizer_records
FOR EACH ROW
BEGIN
    INSERT INTO activity_log (table_name, action_type, record_id, details)
    VALUES ('fertilizer_records', 'INSERT', NEW.record_id,
            CONCAT(NEW.quantity_kg, ' kg of fertilizer ', NEW.fertilizer_id,
                   ' applied to field ', NEW.field_id, ' in season ', NEW.season_id));
END$$

DELIMITER ;

-- TEST 16 | Rule 3 | BEFORE trigger: planting date outside Dry 2026-27 is blocked (SIGNAL message)
CALL sp_expect_error('TEST 16 - Rule 3: planting date outside the season',
  'INSERT INTO crop_history (field_id, season_id, crop_id, planting_date) VALUES (8, 10, 2, ''2027-08-01'')');

-- TEST 17 | Rule 7 | BEFORE trigger: quantity of zero is blocked (SIGNAL message)
CALL sp_expect_error('TEST 17 - Rule 7: fertilizer quantity of zero',
  'INSERT INTO fertilizer_records (field_id, season_id, fertilizer_id, quantity_kg, application_date) VALUES (1, 9, 1, 0, ''2026-08-01'')');

-- TEST 18 | Rule 6 | BEFORE trigger: application date outside the season is blocked (SIGNAL message)
CALL sp_expect_error('TEST 18 - Rule 6: application date outside the season',
  'INSERT INTO fertilizer_records (field_id, season_id, fertilizer_id, quantity_kg, application_date) VALUES (1, 9, 1, 20.00, ''2027-02-01'')');

-- TEST 19 | Rule 3 | valid crop_history insert is accepted, AFTER trigger writes to activity_log
INSERT INTO crop_history (field_id, season_id, crop_id, planting_date, harvest_date)
VALUES (7, 10, 16, '2026-12-15', NULL);
SELECT 'TEST 19 - AFTER INSERT trigger on crop_history' AS test, l.*
FROM activity_log l
WHERE l.table_name = 'crop_history'
ORDER BY l.log_id DESC
LIMIT 3;

-- TEST 20 | Rules 6, 7 | valid fertilizer insert is accepted, AFTER trigger writes to activity_log
INSERT INTO fertilizer_records (field_id, season_id, fertilizer_id, quantity_kg, application_date)
VALUES (7, 10, 1, 25.50, '2026-12-20');
SELECT 'TEST 20 - AFTER INSERT trigger on fertilizer_records' AS test, l.*
FROM activity_log l
WHERE l.table_name = 'fertilizer_records'
ORDER BY l.log_id DESC
LIMIT 3;


-- =====================================================================
-- 6. STORED PROCEDURES
-- =====================================================================
DELIMITER $$

-- sp_add_crop_history (IN and OUT parameters): records a planting and reports the
-- new history_id and a readable message instead of a raw error. (Rules 3 and 4)
CREATE PROCEDURE sp_add_crop_history(
    IN  p_field_id      INT,
    IN  p_season_id     INT,
    IN  p_crop_id       INT,
    IN  p_planting_date DATE,
    OUT p_history_id    INT,
    OUT p_message       VARCHAR(255))
BEGIN
    DECLARE v_errno INT;
    DECLARE v_text  VARCHAR(255);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_errno = MYSQL_ERRNO, v_text = MESSAGE_TEXT;
        SET p_history_id = NULL;
        SET p_message = CASE v_errno
            WHEN 1062 THEN 'Rejected (Rule 4): this field already has a crop planting record for that season.'
            WHEN 1452 THEN 'Rejected (Rule 3): the field, season or crop does not exist.'
            ELSE CONCAT('Rejected: ', v_text)
        END;
    END;

    INSERT INTO crop_history (field_id, season_id, crop_id, planting_date)
    VALUES (p_field_id, p_season_id, p_crop_id, p_planting_date);

    SELECT history_id INTO p_history_id
    FROM crop_history
    WHERE field_id = p_field_id AND season_id = p_season_id;

    SET p_message = 'OK: crop planting recorded.';
END$$

-- sp_record_fertilizer: records a fertilizer application and returns the new record_id
-- through an OUT parameter. Rule violations raise an error (see the triggers). (Rules 6, 7)
CREATE PROCEDURE sp_record_fertilizer(
    IN  p_field_id         INT,
    IN  p_season_id        INT,
    IN  p_fertilizer_id    INT,
    IN  p_quantity_kg      DECIMAL(10,2),
    IN  p_application_date DATE,
    OUT p_record_id        INT)
BEGIN
    INSERT INTO fertilizer_records
        (field_id, season_id, fertilizer_id, quantity_kg, application_date)
    VALUES
        (p_field_id, p_season_id, p_fertilizer_id, p_quantity_kg, p_application_date);

    SELECT record_id INTO p_record_id
    FROM fertilizer_records
    WHERE field_id = p_field_id AND season_id = p_season_id
      AND fertilizer_id = p_fertilizer_id AND application_date = p_application_date;
END$$

-- sp_recommend_crops: for one field and a target season, lists every crop as Suitable
-- or Not suitable with an explanation. It applies all ACTIVE rotation rules to the
-- field's earlier plantings: a family is blocked when it was planted
-- N seasons ago and a rule for that family (or for all families) has min_seasons_gap >= N.
-- (Rules 5, 8, 9)
CREATE PROCEDURE sp_recommend_crops(IN p_field_id INT, IN p_target_season_id INT)
BEGIN
    DECLARE v_target_start DATE;

    IF NOT EXISTS (SELECT 1 FROM fields WHERE field_id = p_field_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Field does not exist.';
    END IF;

    SELECT start_date INTO v_target_start
    FROM seasons WHERE season_id = p_target_season_id;
    IF v_target_start IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Target season does not exist.';
    END IF;

    -- One blocking reason per plant family (the most recent planting, then the strictest rule)
    DROP TEMPORARY TABLE IF EXISTS tmp_conflicts;
    CREATE TEMPORARY TABLE tmp_conflicts AS
    SELECT family_id, prior_crop, seasons_ago, rule_name, min_seasons_gap
    FROM (
        SELECT c.family_id,
               c.crop_name AS prior_crop,
               hd.seasons_ago,
               r.rule_name,
               r.min_seasons_gap,
               ROW_NUMBER() OVER (PARTITION BY c.family_id
                                  ORDER BY hd.seasons_ago, r.min_seasons_gap DESC, r.rule_id) AS rn
        FROM (
            SELECT h.crop_id,
                   1 + (SELECT COUNT(*) FROM seasons s2
                        WHERE s2.start_date > s.start_date
                          AND s2.start_date < v_target_start) AS seasons_ago
            FROM crop_history h
            JOIN seasons s ON s.season_id = h.season_id
            WHERE h.field_id = p_field_id
              AND s.start_date < v_target_start
        ) hd
        JOIN crops c ON c.crop_id = hd.crop_id
        JOIN rotation_rules r
          ON r.is_active = TRUE
         AND (r.family_id IS NULL OR r.family_id = c.family_id)
         AND hd.seasons_ago <= r.min_seasons_gap
    ) ranked
    WHERE rn = 1;

    SELECT c.crop_id,
           c.crop_name,
           pf.family_name,
           IF(t.family_id IS NULL, 'Suitable', 'Not suitable') AS verdict,
           CASE
               WHEN t.family_id IS NULL THEN
                    CONCAT(pf.family_name, ' does not conflict with any active rotation rule ',
                           'for the crops planted in this field before the target season.')
               ELSE CONCAT(t.prior_crop, ' (', pf.family_name, ') was planted ', t.seasons_ago,
                           ' season(s) before the target season; rule "', t.rule_name,
                           '" requires a gap of ', t.min_seasons_gap, ' season(s).')
           END AS explanation
    FROM crops c
    JOIN plant_families pf ON pf.family_id = c.family_id
    LEFT JOIN tmp_conflicts t ON t.family_id = c.family_id
    ORDER BY (t.family_id IS NOT NULL), c.crop_name;

    DROP TEMPORARY TABLE IF EXISTS tmp_conflicts;
END$$

DELIMITER ;

-- TEST 21 | Rules 3, 4 | IN/OUT procedure, valid planting (Eggplant in Orchard Edge Plot, Dry 2026-27)
-- Expected: p_history_id is a new number, message starts with OK.
CALL sp_add_crop_history(10, 10, 2, '2026-12-10', @hid, @msg);
SELECT 'TEST 21 - sp_add_crop_history valid' AS test, @hid AS new_history_id, @msg AS message;

-- TEST 22 | Rule 4 | same field and season again -> message about Rule 4, history_id NULL
CALL sp_add_crop_history(1, 9, 2, '2026-06-15', @hid, @msg);
SELECT 'TEST 22 - Rule 4: duplicate field + season' AS test, @hid AS new_history_id, @msg AS message;

-- TEST 23 | Rule 3 | field that does not exist -> message about Rule 3
CALL sp_add_crop_history(999, 10, 2, '2026-12-10', @hid, @msg);
SELECT 'TEST 23 - Rule 3: non-existent field' AS test, @hid AS new_history_id, @msg AS message;

-- TEST 24 | Rule 3 | planting date outside the season -> the BEFORE trigger message is returned
CALL sp_add_crop_history(9, 10, 2, '2025-01-01', @hid, @msg);
SELECT 'TEST 24 - Rule 3: date outside season (trigger)' AS test, @hid AS new_history_id, @msg AS message;

-- TEST 25 | Rules 6, 7 | valid fertilizer record through the procedure (OUT = new record_id)
CALL sp_record_fertilizer(10, 10, 9, 40.00, '2026-12-18', @rid);
SELECT 'TEST 25 - sp_record_fertilizer valid' AS test, @rid AS new_record_id,
       fn_total_fertilizer_kg(10, 10) AS total_kg_for_field_10_season_10;

-- TEST 26 | Rule 7 | quantity of zero through the procedure is rejected (SIGNAL from the trigger)
CALL sp_expect_error('TEST 26 - Rule 7: sp_record_fertilizer with quantity 0',
  'CALL sp_record_fertilizer(10, 10, 9, 0, ''2026-12-19'', @rid_bad)');

-- TEST 27 | Rules 5, 8, 9 | recommendations for North Plot A (field 1), Dry 2026-27 (season 10)
-- History: Cabbage (3 seasons ago), Corn (2), Tomato (1).
-- Expected: Tomato, Eggplant, Chili Pepper = Not suitable (Solanaceae, rule "Solanaceae 3-season rest");
--           Corn and Rice = Suitable (the Poaceae rule is switched off); Cabbage and Pechay = Suitable
--           (3 seasons ago is beyond the 2-season rest); all other families = Suitable.
CALL sp_recommend_crops(1, 10);

-- TEST 28 | Rules 5, 8, 9 | Lower Terrace 2 (field 6): Carrot 2 seasons ago, Onion 1 season ago
-- Expected: Carrot (Apiaceae) and Onion (Amaryllidaceae) blocked by their 2-season rules.
CALL sp_recommend_crops(6, 10);

-- TEST 29 | Rule 8 | recommendation for a field that does not exist is rejected (SIGNAL)
CALL sp_expect_error('TEST 29 - Rule 8: recommend for a non-existent field',
  'CALL sp_recommend_crops(99, 10)');

-- =====================================================================
-- END OF SCRIPT
-- =====================================================================
