-- Upgrade for an EXISTING crop_planner database (run once, on users_db).
-- Needs MariaDB 10.0.2+ (XAMPP/WAMP) because of "IF NOT EXISTS" on columns.
-- On MySQL 8, remove "IF NOT EXISTS" from the ALTER lines (and skip any column that already exists).
USE users_db;

ALTER TABLE users ADD COLUMN IF NOT EXISTS contact_number VARCHAR(30) DEFAULT NULL AFTER email;
ALTER TABLE crops ADD COLUMN IF NOT EXISTS crop_type VARCHAR(50) DEFAULT NULL AFTER name;

CREATE TABLE IF NOT EXISTS seasons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE crop_history ADD COLUMN IF NOT EXISTS season_id INT DEFAULT NULL AFTER field_id;
ALTER TABLE fertilizer_records ADD COLUMN IF NOT EXISTS season_id INT DEFAULT NULL AFTER field_id;

-- Create a season record from every season label already used in crop history
INSERT IGNORE INTO seasons (name, start_date, end_date)
SELECT season_label, MIN(planting_date), COALESCE(MAX(harvest_date), MAX(planting_date))
FROM crop_history GROUP BY season_label;

UPDATE crop_history h JOIN seasons s ON s.name = h.season_label SET h.season_id = s.id WHERE h.season_id IS NULL;
UPDATE fertilizer_records r JOIN crop_history h ON h.id = r.crop_history_id SET r.season_id = h.season_id WHERE r.season_id IS NULL;

-- Foreign keys for the new columns (ignore "duplicate key" errors if re-run)
ALTER TABLE crop_history ADD CONSTRAINT fk_hist_season FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE SET NULL;
ALTER TABLE fertilizer_records ADD CONSTRAINT fk_fert_season FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE SET NULL;

-- Starter crop types
UPDATE crops SET crop_type = 'Cereal' WHERE crop_type IS NULL AND family_id = 1;
UPDATE crops SET crop_type = 'Legume' WHERE crop_type IS NULL AND family_id = 2;
UPDATE crops SET crop_type = 'Root crop' WHERE crop_type IS NULL AND family_id IN (7, 9, 10);
UPDATE crops SET crop_type = 'Vegetable' WHERE crop_type IS NULL;
