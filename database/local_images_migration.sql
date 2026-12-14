-- database/local_images_migration.sql
-- Migrates estate image storage from Cloudinary URLs to local filenames in image/.
-- Execute against real_estate_db on port 3307:
--   mysql -h 127.0.0.1 -P 3307 -u root real_estate_db < database/local_images_migration.sql

-- 1. Remove Cloudinary-specific column if it exists
ALTER TABLE property_images
    DROP COLUMN IF EXISTS cloudinary_public_id;

-- 2. Keep image_url sized for local filenames
ALTER TABLE properties
    MODIFY COLUMN image_url VARCHAR(255) NOT NULL DEFAULT '';

ALTER TABLE property_images
    MODIFY COLUMN image_url VARCHAR(255) NOT NULL;

-- 3. Update confident matches between existing Cloudinary URLs and local files in image/
UPDATE properties
SET image_url = 'point3d-commercial-imaging-ltd-X_JXnSBKOO4-unsplash.jpg'
WHERE id = 3
  AND image_url LIKE '%point3d-commercial-imaging-ltd-X_JXnSBKOO4-unsplash.jpg%';

UPDATE properties
SET image_url = 'image 30.png'
WHERE id = 8
  AND image_url LIKE '%image_30.png%';

UPDATE property_images
SET image_url = 'point3d-commercial-imaging-ltd-X_JXnSBKOO4-unsplash.jpg'
WHERE property_id = 3
  AND image_url LIKE '%point3d-commercial-imaging-ltd-X_JXnSBKOO4-unsplash.jpg%';

UPDATE property_images
SET image_url = 'image 30.png'
WHERE property_id = 8
  AND image_url LIKE '%image_30.png%';

-- 4. Clear any remaining external/Cloudinary URLs that have no matching file in image/
--    (Do not assign unrelated images; admin can upload/assign them via Admin Dashboard)
UPDATE properties
SET image_url = ''
WHERE image_url LIKE 'http://%' OR image_url LIKE 'https://%';

DELETE FROM property_images
WHERE image_url LIKE 'http://%' OR image_url LIKE 'https://%';
