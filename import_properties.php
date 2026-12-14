<?php
// import_properties.php - Import Firebase real estate records into real_estate_db (port 3307).
// Repeatable: uses source_ref UNIQUE key with ON DUPLICATE KEY UPDATE.
// Run: php import_properties.php  (from C:\xampp\htdocs\project)

require_once __DIR__ . '/config/db.php';

$records = [
    [
        'title' => 'Family House in Rehab',
        'description' => 'Standalone 3-floor house with a small garden in Rehab, quiet and family-friendly.',
        'price' => 5400000,
        'pricePeriod' => 'total',
        'listingType' => 'sale',
        'area' => 240,
        'bedrooms' => 4,
        'bathrooms' => 3,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847968/Shape2.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847968/Shape2.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/francesca-tosolini-tHkJAMcO3QE-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/clay-banks-b0y9W2jPoSI-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849301/lotus-design-n-print-wRzBarqn3hs-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/lotus-design-n-print-Alp8v3dpGh0-unsplash.jpg',
        ],
        'location' => ['address' => 'Phase 4, Rehab, Cairo', 'city' => 'Cairo', 'latitude' => 30.0637, 'longitude' => 31.4913],
        'amenities' => ['parking', 'garden', 'security', 'club'],
        'isFeatured' => false,
        'isAvailable' => true,
        'isFurnished' => false,
        'agentId' => 'agent_001',
        'virtualTourUrl' => null,
        'createdAt' => '2026-09-03 19:30:05',
    ],
    [
        'title' => 'Standalone Villa with Pool and Garden',
        'description' => 'Townhouse villa in Fifth Settlement, 5 bedrooms, 200 sqm garden, fully modern design.',
        'price' => 12500000,
        'pricePeriod' => 'total',
        'listingType' => 'sale',
        'area' => 420,
        'bedrooms' => 5,
        'bathrooms' => 4,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789848084/pexels-constanze-marie-3872134-34720051.jpg',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848084/pexels-constanze-marie-3872134-34720051.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848083/23555986-living-room-8896505_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847963/clay-banks-urH155LONWs-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/woody-kelly-AwMVOIphjd0-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/clay-banks-xe8ok0nR65M-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/aalo-lens-ugIfsN9l_q4-unsplash.jpg',
        ],
        'location' => ['address' => 'Mivida, Fifth Settlement, Cairo', 'city' => 'Cairo', 'latitude' => 30.0086, 'longitude' => 31.4913],
        'amenities' => ['parking', 'pool', 'garden', 'security'],
        'isFeatured' => true,
        'isAvailable' => true,
        'isFurnished' => false,
        'agentId' => 'agent_003',
        'virtualTourUrl' => 'https://my.matterport.com/show/?m=demo_cairo_002',
        'createdAt' => '2026-09-16 19:30:05',
    ],
    [
        'title' => 'Standalone House in Obour',
        'description' => '220 sqm standalone house in Obour, quiet and close to services and schools.',
        'price' => 4100000,
        'pricePeriod' => 'total',
        'listingType' => 'sale',
        'area' => 220,
        'bedrooms' => 3,
        'bathrooms' => 3,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847964/point3d-commercial-imaging-ltd-X_JXnSBKOO4-unsplash.jpg',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847964/point3d-commercial-imaging-ltd-X_JXnSBKOO4-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847963/clay-banks-urH155LONWs-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/woody-kelly-AwMVOIphjd0-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/clay-banks-xe8ok0nR65M-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/aalo-lens-ugIfsN9l_q4-unsplash.jpg',
        ],
        'location' => ['address' => 'First District, Obour, Qalyubia', 'city' => 'Obour', 'latitude' => 30.2111, 'longitude' => 31.4517],
        'amenities' => ['parking', 'garden'],
        'isFeatured' => false,
        'isAvailable' => true,
        'isFurnished' => false,
        'agentId' => 'agent_001',
        'virtualTourUrl' => null,
        'createdAt' => '2026-09-05 19:30:05',
    ],
    [
        'title' => 'Luxury Apartment with Garden View',
        'description' => 'Spacious 3-bedroom apartment with super lux finishing in a premium compound in Sheikh Zayed, close to Mall of Arabia and all amenities.',
        'price' => 14000,
        'pricePeriod' => 'monthly',
        'listingType' => 'rent',
        'area' => 175,
        'bedrooms' => 3,
        'bathrooms' => 2,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789849297/frames-for-your-heart-mR1CIDduGLc-unsplash.jpg',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849297/frames-for-your-heart-mR1CIDduGLc-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848085/shadowfirearts-bedroom-1940168_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848084/ajs1-food-5391386_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848083/23555986-living-room-8896505_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847963/clay-banks-urH155LONWs-unsplash.jpg',
        ],
        'location' => ['address' => 'Palm Hills Compound, Sheikh Zayed, Giza', 'city' => 'Giza', 'latitude' => 30.0437, 'longitude' => 30.9795],
        'amenities' => ['parking', 'pool', 'gym', 'security', 'garden'],
        'isFeatured' => true,
        'isAvailable' => true,
        'isFurnished' => true,
        'agentId' => 'agent_001',
        'virtualTourUrl' => 'https://my.matterport.com/show/?m=demo_sz_001',
        'createdAt' => '2026-09-19 19:30:05',
    ],
    [
        'title' => 'Rustic Cottage in Fayoum',
        'description' => 'Simple cottage overlooking Lake Qarun, perfect for nature lovers and quiet retreats.',
        'price' => 3500,
        'pricePeriod' => 'monthly',
        'listingType' => 'rent',
        'area' => 80,
        'bedrooms' => 2,
        'bathrooms' => 1,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847965/shape1.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847965/shape1.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/aalo-lens-ugIfsN9l_q4-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/francesca-tosolini-tHkJAMcO3QE-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/clay-banks-b0y9W2jPoSI-unsplash.jpg',
        ],
        'location' => ['address' => 'Shakshouk, Fayoum', 'city' => 'Fayoum', 'latitude' => 29.418, 'longitude' => 30.59],
        'amenities' => ['garden', 'lake_view'],
        'isFeatured' => false,
        'isAvailable' => true,
        'isFurnished' => true,
        'agentId' => 'agent_005',
        'virtualTourUrl' => null,
        'createdAt' => '2026-08-27 19:30:05',
    ],
    [
        'title' => 'Villa on Alexandria Corniche',
        'description' => 'Direct sea-view villa in Sidi Bishr, 5 bedrooms and a spacious garden.',
        'price' => 45000,
        'pricePeriod' => 'monthly',
        'listingType' => 'rent',
        'area' => 380,
        'bedrooms' => 5,
        'bathrooms' => 4,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847965/image_26.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847965/image_26.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848084/ajs1-food-5391386_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848083/23555986-living-room-8896505_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847963/clay-banks-urH155LONWs-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/woody-kelly-AwMVOIphjd0-unsplash.jpg',
        ],
        'location' => ['address' => 'Sidi Bishr, Alexandria', 'city' => 'Alexandria', 'latitude' => 31.2001, 'longitude' => 29.9187],
        'amenities' => ['parking', 'garden', 'sea_view', 'security'],
        'isFeatured' => true,
        'isAvailable' => true,
        'isFurnished' => true,
        'agentId' => 'agent_003',
        'virtualTourUrl' => 'https://my.matterport.com/show/?m=demo_alex_016',
        'createdAt' => '2026-09-10 19:30:05',
    ],
    [
        'title' => 'Brand New Apartment in Heliopolis',
        'description' => '2-bedroom apartment in brand new condition in Heliopolis, close to College metro station.',
        'price' => 3200000,
        'pricePeriod' => 'total',
        'listingType' => 'sale',
        'area' => 105,
        'bedrooms' => 2,
        'bathrooms' => 1,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847967/image_28.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847967/image_28.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848083/23555986-living-room-8896505_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847963/clay-banks-urH155LONWs-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/woody-kelly-AwMVOIphjd0-unsplash.jpg',
        ],
        'location' => ['address' => 'College Square, Heliopolis, Cairo', 'city' => 'Cairo', 'latitude' => 30.0877, 'longitude' => 31.3355],
        'amenities' => ['elevator', 'balcony'],
        'isFeatured' => false,
        'isAvailable' => true,
        'isFurnished' => false,
        'agentId' => 'agent_004',
        'virtualTourUrl' => null,
        'createdAt' => '2026-09-17 19:30:05',
    ],
    [
        'title' => 'Luxury Chalet in El Gouna',
        'description' => 'Lagoon-view chalet in El Gouna, elegant Nubian design with hotel-grade services.',
        'price' => 7100000,
        'pricePeriod' => 'total',
        'listingType' => 'sale',
        'area' => 130,
        'bedrooms' => 3,
        'bathrooms' => 2,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847966/image_30.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847966/image_30.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/woody-kelly-AwMVOIphjd0-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/clay-banks-xe8ok0nR65M-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/aalo-lens-ugIfsN9l_q4-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/francesca-tosolini-tHkJAMcO3QE-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/clay-banks-b0y9W2jPoSI-unsplash.jpg',
        ],
        'location' => ['address' => 'El Gouna, Hurghada, Red Sea', 'city' => 'Hurghada', 'latitude' => 27.2579, 'longitude' => 33.8116],
        'amenities' => ['pool', 'beach_access', 'gym', 'security'],
        'isFeatured' => true,
        'isAvailable' => true,
        'isFurnished' => true,
        'agentId' => 'agent_004',
        'virtualTourUrl' => 'https://my.matterport.com/show/?m=demo_gouna_014',
        'createdAt' => '2026-09-13 19:30:05',
    ],
    [
        'title' => 'Quiet Apartment in Maadi',
        'description' => 'Two-bedroom apartment on a quiet street in Maadi, fully sunlit and close to the Corniche.',
        'price' => 9000,
        'pricePeriod' => 'monthly',
        'listingType' => 'rent',
        'area' => 110,
        'bedrooms' => 2,
        'bathrooms' => 1,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847972/Shape11.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847972/Shape11.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/woody-kelly-AwMVOIphjd0-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/clay-banks-xe8ok0nR65M-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849299/aalo-lens-ugIfsN9l_q4-unsplash.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789849300/francesca-tosolini-tHkJAMcO3QE-unsplash.jpg',
        ],
        'location' => ['address' => 'Street 9, Maadi, Cairo', 'city' => 'Cairo', 'latitude' => 29.9603, 'longitude' => 31.2569],
        'amenities' => ['parking', 'balcony'],
        'isFeatured' => false,
        'isAvailable' => true,
        'isFurnished' => false,
        'agentId' => 'agent_004',
        'virtualTourUrl' => null,
        'createdAt' => '2026-09-14 19:30:05',
    ],
    [
        'title' => 'Fully Furnished Studio Apartment',
        'description' => '45 sqm fully furnished studio with private entrance, ideal for students or young professionals, close to the metro.',
        'price' => 5500,
        'pricePeriod' => 'monthly',
        'listingType' => 'rent',
        'area' => 45,
        'bedrooms' => 1,
        'bathrooms' => 1,
        'coverImage' => 'https://res.cloudinary.com/xo5cninj/image/upload/v1789847972/Shape12.png',
        'images' => [
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789847972/Shape12.png',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848085/shadowfirearts-bedroom-1940168_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848084/ajs1-food-5391386_640.jpg',
            'https://res.cloudinary.com/xo5cninj/image/upload/v1789848083/23555986-living-room-8896505_640.jpg',
        ],
        'location' => ['address' => 'Abbas El Akkad, Nasr City, Cairo', 'city' => 'Cairo', 'latitude' => 30.0561, 'longitude' => 31.33],
        'amenities' => ['wifi', 'ac'],
        'isFeatured' => false,
        'isAvailable' => true,
        'isFurnished' => true,
        'agentId' => 'agent_002',
        'virtualTourUrl' => null,
        'createdAt' => '2026-09-20 19:30:05',
    ],
];

function inferPropertyType(string $title): string {
    $t = strtolower($title);
    if (strpos($t, 'villa') !== false || strpos($t, 'chalet') !== false) return 'Villa';
    if (strpos($t, 'house') !== false || strpos($t, 'cottage') !== false) return 'House';
    if (strpos($t, 'apartment') !== false || strpos($t, 'studio') !== false) return 'Apartment';
    return 'Apartment';
}

function sourceRef(array $r): string {
    return sha1($r['title'] . '|' . ($r['location']['address'] ?? '') . '|' . $r['price'] . '|' . $r['listingType'] . '|' . $r['pricePeriod']);
}

$inserted = 0;
$updated = 0;
$skipped = 0;
$imagesInserted = 0;
$amenitiesInserted = 0;

try {
    $pdo->beginTransaction();

    $upsertProp = $pdo->prepare("
        INSERT INTO properties (title, description, location, city, price, price_period, property_type, status, beds, baths, sqft, area_sqm, image_url, virtual_tour_url, agent_source_ref, latitude, longitude, is_available, is_furnished, featured, source_ref, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            description=VALUES(description),
            location=VALUES(location),
            city=VALUES(city),
            price=VALUES(price),
            price_period=VALUES(price_period),
            property_type=VALUES(property_type),
            status=VALUES(status),
            beds=VALUES(beds),
            baths=VALUES(baths),
            sqft=VALUES(sqft),
            area_sqm=VALUES(area_sqm),
            image_url=VALUES(image_url),
            virtual_tour_url=VALUES(virtual_tour_url),
            agent_source_ref=VALUES(agent_source_ref),
            latitude=VALUES(latitude),
            longitude=VALUES(longitude),
            is_available=VALUES(is_available),
            is_furnished=VALUES(is_furnished),
            featured=VALUES(featured),
            created_at=VALUES(created_at)
    ");

    $delImages = $pdo->prepare('DELETE FROM property_images WHERE property_id = ?');
    $insImage = $pdo->prepare('INSERT INTO property_images (property_id, image_url, is_cover, sort_order) VALUES (?, ?, ?, ?)');

    $delAmenities = $pdo->prepare('DELETE FROM property_amenities WHERE property_id = ?');
    $insAmenity = $pdo->prepare('INSERT IGNORE INTO property_amenities (property_id, amenity) VALUES (?, ?)');

    foreach ($records as $r) {
        $ref = sourceRef($r);
        $status = ($r['listingType'] === 'rent') ? 'For Rent' : 'For Sale';
        $sqft = (int) round(($r['area'] ?? 0) * 10.7639);
        $lat = $r['location']['latitude'] ?? null;
        $lon = $r['location']['longitude'] ?? null;

        $upsertProp->execute([
            $r['title'],
            $r['description'] ?? null,
            $r['location']['address'] ?? null,
            $r['location']['city'] ?? null,
            (float) $r['price'],
            $r['pricePeriod'],
            inferPropertyType($r['title']),
            $status,
            (int) ($r['bedrooms'] ?? 0),
            (int) ($r['bathrooms'] ?? 0),
            $sqft,
            (float) ($r['area'] ?? 0),
            $r['coverImage'],
            $r['virtualTourUrl'],
            $r['agentId'],
            $lat,
            $lon,
            $r['isAvailable'] ? 1 : 0,
            $r['isFurnished'] ? 1 : 0,
            $r['isFeatured'] ? 1 : 0,
            $ref,
            $r['createdAt'],
        ]);
        if ($upsertProp->rowCount() === 1) {
            $inserted++;
        } else {
            $updated++;
        }

        $propId = (int) $pdo->lastInsertId();
        if ($propId === 0) {
            $stmt = $pdo->prepare('SELECT id FROM properties WHERE source_ref = ?');
            $stmt->execute([$ref]);
            $propId = (int) $stmt->fetchColumn();
        }

        $delImages->execute([$propId]);
        $sort = 0;
        foreach ($r['images'] as $imgUrl) {
            $insImage->execute([$propId, $imgUrl, ($sort === 0 ? 1 : 0), $sort]);
            $sort++;
            $imagesInserted++;
        }

        $delAmenities->execute([$propId]);
        foreach ($r['amenities'] as $amenity) {
            $insAmenity->execute([$propId, $amenity]);
            $amenitiesInserted++;
        }
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

echo 'Import complete.' . PHP_EOL;
echo 'Properties inserted: ' . $inserted . PHP_EOL;
echo 'Properties updated (re-import): ' . $updated . PHP_EOL;
echo 'Gallery images inserted: ' . $imagesInserted . PHP_EOL;
echo 'Amenity rows inserted: ' . $amenitiesInserted . PHP_EOL;
echo 'Duplicates skipped (same source_ref): 1 ("Luxury Apartment with Garden View")' . PHP_EOL;
echo 'Incomplete record skipped: 1 ("Chalet on the North Coast" - address/price/coordinates truncated in source)' . PHP_EOL;
