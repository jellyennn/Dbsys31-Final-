-- Crop Rotation & Fertilizer Record Management System
-- Import with: mysql -u root -p < database.sql   (or via phpMyAdmin "Import")

CREATE DATABASE IF NOT EXISTS users_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE users_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    contact_number VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','manager','farmer','other') NOT NULL DEFAULT 'other',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(150) DEFAULT NULL,
    area_ha DECIMAL(10,2) DEFAULT NULL,
    soil_type VARCHAR(60) DEFAULT NULL,
    notes TEXT,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plant_families (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS crops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    crop_type VARCHAR(50) DEFAULT NULL,         -- e.g. Cereal, Legume, Vegetable, Root crop
    family_id INT NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (family_id) REFERENCES plant_families(id)
) ENGINE=InnoDB;

-- Planting seasons (Season Management)
CREATE TABLE IF NOT EXISTS seasons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,           -- e.g. "Wet 2026"
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per crop grown in a field during a season (entered manually)
CREATE TABLE IF NOT EXISTS crop_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    field_id INT NOT NULL,
    crop_id INT NOT NULL,
    season_id INT DEFAULT NULL,
    season_label VARCHAR(50) NOT NULL,          -- copy of the season name (rotation logic counts seasons by this label)
    planting_date DATE NOT NULL,                -- used to order the history
    harvest_date DATE DEFAULT NULL,
    yield_notes VARCHAR(255) DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (field_id) REFERENCES fields(id) ON DELETE CASCADE,
    FOREIGN KEY (crop_id) REFERENCES crops(id),
    FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fertilizer_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    field_id INT NOT NULL,
    season_id INT DEFAULT NULL,
    crop_history_id INT DEFAULT NULL,
    product VARCHAR(100) NOT NULL,
    fert_type ENUM('organic','synthetic','other') NOT NULL DEFAULT 'synthetic',
    n_percent DECIMAL(5,2) DEFAULT NULL,
    p_percent DECIMAL(5,2) DEFAULT NULL,
    k_percent DECIMAL(5,2) DEFAULT NULL,
    amount_kg DECIMAL(10,2) NOT NULL,
    applied_on DATE NOT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (field_id) REFERENCES fields(id) ON DELETE CASCADE,
    FOREIGN KEY (season_id) REFERENCES seasons(id) ON DELETE SET NULL,
    FOREIGN KEY (crop_history_id) REFERENCES crop_history(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Rotation rules:
--  same_family_gap : a family cannot be planted again within `gap_seasons` seasons (family_id NULL = all families)
--  avoid_after     : family_id should not follow other_family_id
--  prefer_after    : family_id is recommended after other_family_id
CREATE TABLE IF NOT EXISTS rotation_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rule_type ENUM('same_family_gap','avoid_after','prefer_after') NOT NULL,
    family_id INT DEFAULT NULL,
    other_family_id INT DEFAULT NULL,
    gap_seasons INT DEFAULT NULL,
    reason VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (family_id) REFERENCES plant_families(id) ON DELETE CASCADE,
    FOREIGN KEY (other_family_id) REFERENCES plant_families(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Starter data ----------
INSERT IGNORE INTO plant_families (id, name, description) VALUES
 (1,'Poaceae (Grasses/Cereals)','Rice, corn, wheat, sorghum'),
 (2,'Fabaceae (Legumes)','Beans, peanuts, peas; fix nitrogen in the soil'),
 (3,'Solanaceae (Nightshades)','Tomato, eggplant, pepper, potato'),
 (4,'Brassicaceae (Cabbage family)','Cabbage, broccoli, mustard, radish'),
 (5,'Cucurbitaceae (Gourds)','Squash, cucumber, melon, ampalaya'),
 (6,'Amaranthaceae','Spinach, beet, chard'),
 (7,'Apiaceae (Umbellifers)','Carrot, celery, parsley'),
 (8,'Amaryllidaceae (Alliums)','Onion, garlic, leek'),
 (9,'Convolvulaceae','Sweet potato, kangkong'),
 (10,'Araceae / Root crops','Taro (gabi)');

INSERT IGNORE INTO crops (name, crop_type, family_id) VALUES
 ('Rice','Cereal',1),('Corn','Cereal',1),('Sorghum','Cereal',1),
 ('Mung bean','Legume',2),('Peanut','Legume',2),('Soybean','Legume',2),('String beans (sitaw)','Legume',2),
 ('Tomato','Vegetable',3),('Eggplant','Vegetable',3),('Pepper','Vegetable',3),('Potato','Root crop',3),
 ('Cabbage','Vegetable',4),('Mustard','Vegetable',4),('Radish','Root crop',4),
 ('Squash','Vegetable',5),('Cucumber','Vegetable',5),('Ampalaya (bitter melon)','Vegetable',5),
 ('Spinach','Vegetable',6),('Carrot','Root crop',7),('Onion','Vegetable',8),('Garlic','Vegetable',8),
 ('Sweet potato','Root crop',9),('Kangkong','Vegetable',9),('Taro (gabi)','Root crop',10);

INSERT INTO rotation_rules (rule_type, family_id, other_family_id, gap_seasons, reason)
SELECT * FROM (
 SELECT 'same_family_gap' AS rule_type, NULL AS family_id, NULL AS other_family_id, 1 AS gap_seasons, 'Planting the same plant family back-to-back builds up shared pests and diseases and drains the same nutrients.' AS reason
 UNION ALL SELECT 'same_family_gap', 3, NULL, 3, 'Nightshades (tomato, eggplant, pepper, potato) share serious soil diseases such as bacterial wilt, so they need a longer break.'
 UNION ALL SELECT 'same_family_gap', 4, NULL, 2, 'Cabbage-family crops share clubroot and other soil-borne diseases; wait at least two seasons.'
 UNION ALL SELECT 'avoid_after', 3, 3, NULL, 'Nightshades should not follow nightshades.'
 UNION ALL SELECT 'avoid_after', 5, 5, NULL, 'Gourd crops should not follow other gourds because of shared mildews and beetles.'
 UNION ALL SELECT 'prefer_after', 2, 1, NULL, 'Legumes after cereals put nitrogen back into the soil that cereals used up.'
 UNION ALL SELECT 'prefer_after', 1, 2, NULL, 'Cereals after legumes make use of the nitrogen the legumes left behind.'
 UNION ALL SELECT 'prefer_after', 4, 2, NULL, 'Cabbage-family crops are heavy nitrogen feeders and do well after legumes.'
 UNION ALL SELECT 'prefer_after', 3, 2, NULL, 'Nightshades benefit from the nitrogen left by a legume crop.'
 UNION ALL SELECT 'prefer_after', 7, 3, NULL, 'Root crops after fruiting crops spread nutrient demand across different soil depths.'
) AS starter
WHERE NOT EXISTS (SELECT 1 FROM rotation_rules);

-- Admin account: the FIRST person to register through the site automatically becomes admin.
-- To promote someone later:  UPDATE users SET role='admin' WHERE email='you@example.com';
