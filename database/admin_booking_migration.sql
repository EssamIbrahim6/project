-- database/admin_booking_migration.sql
-- Additive, backward-compatible migration for Admin Dashboard, Cloudinary URLs,
-- and database-level booking concurrency & uniqueness constraints.
-- Execute against real_estate_db on port 3307:
--   mysql -h 127.0.0.1 -P 3307 -u root real_estate_db < database/admin_booking_migration.sql

-- 1. Widen image_url columns to safely hold long Cloudinary URLs and store optional public_id
ALTER TABLE properties
    MODIFY COLUMN image_url VARCHAR(500) NOT NULL DEFAULT '';

ALTER TABLE property_images
    MODIFY COLUMN image_url VARCHAR(500) NOT NULL,
    ADD COLUMN IF NOT EXISTS cloudinary_public_id VARCHAR(255) NULL AFTER image_url;

-- 2. Add updated_at to bookings for auditability of status transitions
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- 3. Database-level enforcement for Booking Rules A, B, and C:
--    Active statuses are 'pending' and 'approved'.
--    Generated PERSISTENT columns become NULL when status is 'rejected' or 'cancelled',
--    allowing multiple historical/cancelled/rejected rows while strictly preventing
--    more than ONE active booking per user (Rule A & B) and per property (Rule C).
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS active_user_id INT(11)
        AS (CASE WHEN status IN ('pending', 'approved') THEN user_id ELSE NULL END) PERSISTENT,
    ADD COLUMN IF NOT EXISTS active_property_id INT(11)
        AS (CASE WHEN status IN ('pending', 'approved') THEN property_id ELSE NULL END) PERSISTENT;

ALTER TABLE bookings
    ADD UNIQUE KEY uniq_active_booking_user (active_user_id),
    ADD UNIQUE KEY uniq_active_booking_property (active_property_id);
