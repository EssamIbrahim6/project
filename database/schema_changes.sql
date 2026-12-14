-- database/schema_changes.sql
-- Additive, backward-compatible schema changes for Firebase real estate import.
-- Execute against real_estate_db on port 3307:
--   mysql -h 127.0.0.1 -P 3307 -u root real_estate_db < database/schema_changes.sql
--
-- All changes are additive: existing columns, data, auth, favorites, and bookings are untouched.

ALTER TABLE properties
    ADD COLUMN description TEXT NULL AFTER location,
    ADD COLUMN area_sqm DECIMAL(10,2) NULL COMMENT 'Original area in square meters from Firebase' AFTER sqft,
    ADD COLUMN price_period ENUM('total','monthly') NOT NULL DEFAULT 'total' AFTER price,
    ADD COLUMN is_available TINYINT(1) NOT NULL DEFAULT 1 AFTER status,
    ADD COLUMN is_furnished TINYINT(1) NOT NULL DEFAULT 0 AFTER is_available,
    ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0 AFTER is_furnished,
    ADD COLUMN source_ref VARCHAR(100) NOT NULL UNIQUE COMMENT 'Deterministic Firebase source reference' AFTER featured,
    ADD COLUMN virtual_tour_url VARCHAR(255) NULL AFTER image_url,
    ADD COLUMN agent_source_ref VARCHAR(100) NULL AFTER virtual_tour_url,
    ADD COLUMN city VARCHAR(100) NULL AFTER location;

CREATE TABLE IF NOT EXISTS property_images (
    id INT(11) NOT NULL AUTO_INCREMENT,
    property_id INT(11) NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    is_cover TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT(11) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY property_id (property_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS property_amenities (
    id INT(11) NOT NULL AUTO_INCREMENT,
    property_id INT(11) NOT NULL,
    amenity VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_property_amenity (property_id, amenity),
    KEY property_id (property_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
