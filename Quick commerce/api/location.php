<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'get_cities':
        getCities();
        break;
    case 'get_areas':
        getAreas();
        break;
    case 'get_dark_stores':
        getDarkStores();
        break;
    case 'detect_location':
        detectLocation();
        break;
    case 'search_places':
        searchPlaces();
        break;
    case 'get_nearby_stores':
        getNearbyStores();
        break;
    case 'estimate_delivery':
        estimateDelivery();
        break;
    case 'check_serviceability':
        checkServiceability();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function getCities() {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT id, name, slug, state, delivery_radius_km 
                  FROM cities 
                  WHERE is_active = 1 
                  ORDER BY name ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $cities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJsonResponse([
            'success' => true,
            'cities' => $cities
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getAreas() {
    $cityId = isset($_GET['city_id']) ? (int)$_GET['city_id'] : null;
    
    if (!$cityId) {
        sendJsonResponse(['error' => 'City ID is required'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT id, name, slug, pincode, latitude, longitude 
                  FROM areas 
                  WHERE city_id = :city_id AND is_active = 1 
                  ORDER BY name ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':city_id', $cityId);
        $stmt->execute();
        
        $areas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJsonResponse([
            'success' => true,
            'areas' => $areas
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getDarkStores() {
    $areaId = isset($_GET['area_id']) ? (int)$_GET['area_id'] : null;
    $latitude = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $longitude = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        if ($areaId) {
            // Get stores serving specific area
            $query = "SELECT ds.*, a.name as area_name, a.city_id,
                             (6371 * acos(cos(radians(a.latitude)) * cos(radians(ds.latitude)) * 
                              cos(radians(ds.longitude) - radians(a.longitude)) + 
                              sin(radians(a.latitude)) * sin(radians(ds.latitude))) as distance_km
                      FROM dark_stores ds
                      JOIN areas a ON ds.area_id = a.id
                      WHERE ds.is_active = 1 AND a.id = :area_id
                      HAVING distance_km <= 10
                      ORDER BY distance_km ASC";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':area_id', $areaId);
        } elseif ($latitude && $longitude) {
            // Get nearby stores based on coordinates
            $query = "SELECT ds.*, a.name as area_name, a.city_id,
                             (6371 * acos(cos(radians(:latitude)) * cos(radians(ds.latitude)) * 
                              cos(radians(ds.longitude) - radians(:longitude)) + 
                              sin(radians(:latitude)) * sin(radians(ds.latitude))) as distance_km
                      FROM dark_stores ds
                      JOIN areas a ON ds.area_id = a.id
                      WHERE ds.is_active = 1
                      HAVING distance_km <= 10
                      ORDER BY distance_km ASC";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':latitude', $latitude);
            $stmt->bindParam(':longitude', $longitude);
        } else {
            sendJsonResponse(['error' => 'Area ID or coordinates required'], 400);
        }
        
        $stmt->execute();
        $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add store ratings and availability
        foreach ($stores as &$store) {
            $store['avg_delivery_time'] = (int)$store['avg_delivery_time_minutes'];
            $store['distance_km'] = round($store['distance_km'], 2);
            $store['delivery_fee'] = calculateDeliveryFee($store['distance_km']);
            unset($store['latitude']); // Don't expose exact coordinates
            unset($store['longitude']);
        }
        
        sendJsonResponse([
            'success' => true,
            'stores' => $stores
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function detectLocation() {
    $latitude = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $longitude = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
    
    if (!$latitude || !$longitude) {
        sendJsonResponse(['error' => 'Latitude and longitude are required'], 400);
    }
    
    try {
        // Use Google Maps Geocoding API to reverse geocode
        $apiKey = GOOGLE_MAPS_API_KEY;
        $url = GOOGLE_GEOCODING_API_URL . "?latlng={$latitude},{$longitude}&key={$apiKey}";
        
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        
        if ($data['status'] === 'OK' && !empty($data['results'])) {
            $result = $data['results'][0];
            $addressComponents = $result['address_components'];
            
            $city = null;
            $area = null;
            $pincode = null;
            
            foreach ($addressComponents as $component) {
                if (in_array('locality', $component['types']) || in_array('sublocality', $component['types'])) {
                    $area = $component['long_name'];
                }
                if (in_array('administrative_area_level_2', $component['types'])) {
                    $city = $component['long_name'];
                }
                if (in_array('postal_code', $component['types'])) {
                    $pincode = $component['long_name'];
                }
            }
            
            // Find matching area in database
            $db = new Database();
            $conn = $db->getConnection();
            
            $query = "SELECT a.*, c.name as city_name, c.slug as city_slug
                      FROM areas a
                      JOIN cities c ON a.city_id = c.id
                      WHERE (a.name LIKE :area OR a.pincode = :pincode) AND a.is_active = 1
                      LIMIT 1";
            
            $stmt = $conn->prepare($query);
            $areaParam = $area ? "%{$area}%" : '';
            $stmt->bindParam(':area', $areaParam);
            $stmt->bindParam(':pincode', $pincode);
            $stmt->execute();
            
            $matchedArea = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($matchedArea) {
                sendJsonResponse([
                    'success' => true,
                    'location' => [
                        'area' => $matchedArea,
                        'detected_address' => $result['formatted_address'],
                        'coordinates' => [
                            'latitude' => $latitude,
                            'longitude' => $longitude
                        ]
                    ]
                ]);
            } else {
                sendJsonResponse([
                    'success' => false,
                    'message' => 'Service not available in your area',
                    'detected_address' => $result['formatted_address']
                ]);
            }
        } else {
            sendJsonResponse([
                'success' => false,
                'message' => 'Unable to detect location'
            ]);
        }
    } catch (Exception $e) {
        sendJsonResponse(['error' => 'Location detection failed'], 500);
    }
}

function searchPlaces() {
    $query = isset($_GET['query']) ? cleanInput($_GET['query']) : null;
    
    if (!$query) {
        sendJsonResponse(['error' => 'Search query is required'], 400);
    }
    
    try {
        // Use Google Places Autocomplete API
        $apiKey = GOOGLE_MAPS_API_KEY;
        $url = GOOGLE_PLACES_API_URL . "?input={$query}&key={$apiKey}&components=country:in";
        
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        
        if ($data['status'] === 'OK') {
            $places = [];
            
            foreach ($data['predictions'] as $prediction) {
                $places[] = [
                    'place_id' => $prediction['place_id'],
                    'description' => $prediction['description'],
                    'structured_formatting' => $prediction['structured_formatting'] ?? null
                ];
            }
            
            sendJsonResponse([
                'success' => true,
                'places' => $places
            ]);
        } else {
            sendJsonResponse([
                'success' => false,
                'message' => 'No places found'
            ]);
        }
    } catch (Exception $e) {
        sendJsonResponse(['error' => 'Place search failed'], 500);
    }
}

function getNearbyStores() {
    $latitude = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $longitude = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
    $radius = isset($_GET['radius']) ? (float)$_GET['radius'] : 10.0;
    
    if (!$latitude || !$longitude) {
        sendJsonResponse(['error' => 'Latitude and longitude are required'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT ds.*, a.name as area_name, c.name as city_name,
                         (6371 * acos(cos(radians(:latitude)) * cos(radians(ds.latitude)) * 
                          cos(radians(ds.longitude) - radians(:longitude)) + 
                          sin(radians(:latitude)) * sin(radians(ds.latitude))) as distance_km
                  FROM dark_stores ds
                  JOIN areas a ON ds.area_id = a.id
                  JOIN cities c ON a.city_id = c.id
                  WHERE ds.is_active = 1
                  HAVING distance_km <= :radius
                  ORDER BY distance_km ASC
                  LIMIT 5";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->bindParam(':radius', $radius);
        $stmt->execute();
        
        $stores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($stores as &$store) {
            $store['distance_km'] = round($store['distance_km'], 2);
            $store['estimated_delivery_time'] = calculateDeliveryTime($store['distance_km']);
            $store['delivery_fee'] = calculateDeliveryFee($store['distance_km']);
            unset($store['latitude']);
            unset($store['longitude']);
        }
        
        sendJsonResponse([
            'success' => true,
            'stores' => $stores
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function estimateDelivery() {
    $storeId = isset($_GET['store_id']) ? (int)$_GET['store_id'] : null;
    $userLat = isset($_GET['user_lat']) ? (float)$_GET['user_lat'] : null;
    $userLng = isset($_GET['user_lng']) ? (float)$_GET['user_lng'] : null;
    
    if (!$storeId || !$userLat || !$userLng) {
        sendJsonResponse(['error' => 'Store ID and user coordinates are required'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        // Get store details
        $query = "SELECT ds.*, a.name as area_name 
                  FROM dark_stores ds
                  JOIN areas a ON ds.area_id = a.id
                  WHERE ds.id = :store_id AND ds.is_active = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':store_id', $storeId);
        $stmt->execute();
        
        $store = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$store) {
            sendJsonResponse(['error' => 'Store not found'], 404);
        }
        
        // Calculate distance
        $distance = calculateDistance($userLat, $userLng, $store['latitude'], $store['longitude']);
        
        // Check if store delivers to user's location
        if ($distance > $store['delivery_radius_km']) {
            sendJsonResponse([
                'success' => false,
                'message' => 'Store does not deliver to your location',
                'distance_km' => round($distance, 2)
            ]);
        }
        
        // Check for surge pricing
        $surgeMultiplier = checkSurgePricing($store['area_id']);
        
        // Calculate delivery time and fee
        $baseDeliveryTime = (int)$store['avg_delivery_time_minutes'];
        $travelTime = ceil($distance * 3); // 3 minutes per km
        $estimatedTime = $baseDeliveryTime + $travelTime;
        
        $baseFee = DEFAULT_DELIVERY_FEE;
        $distanceFee = $distance > 3 ? ($distance - 3) * 2.50 : 0;
        $deliveryFee = ($baseFee + $distanceFee) * $surgeMultiplier;
        
        sendJsonResponse([
            'success' => true,
            'estimate' => [
                'store_name' => $store['name'],
                'store_area' => $store['area_name'],
                'distance_km' => round($distance, 2),
                'estimated_delivery_minutes' => $estimatedTime,
                'delivery_fee' => round($deliveryFee, 2),
                'surge_multiplier' => $surgeMultiplier,
                'peak_hours' => isPeakHours(),
                'weather_conditions' => getWeatherConditions()
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function checkServiceability() {
    $latitude = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
    $longitude = isset($_GET['lng']) ? (float)$_GET['lng'] : null;
    
    if (!$latitude || !$longitude) {
        sendJsonResponse(['error' => 'Latitude and longitude are required'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT ds.id, ds.name, ds.delivery_radius_km,
                         (6371 * acos(cos(radians(:latitude)) * cos(radians(ds.latitude)) * 
                          cos(radians(ds.longitude) - radians(:longitude)) + 
                          sin(radians(:latitude)) * sin(radians(ds.latitude))) as distance_km
                  FROM dark_stores ds
                  WHERE ds.is_active = 1
                  HAVING distance_km <= ds.delivery_radius_km
                  ORDER BY distance_km ASC
                  LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':latitude', $latitude);
        $stmt->bindParam(':longitude', $longitude);
        $stmt->execute();
        
        $store = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($store) {
            sendJsonResponse([
                'success' => true,
                'serviceable' => true,
                'nearest_store' => [
                    'id' => $store['id'],
                    'name' => $store['name'],
                    'distance_km' => round($store['distance_km'], 2)
                ]
            ]);
        } else {
            sendJsonResponse([
                'success' => true,
                'serviceable' => false,
                'message' => 'No stores available in your area'
            ]);
        }
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

// Helper functions
function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng/2) * sin($dLng/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

function calculateDeliveryTime($distance) {
    $baseTime = 20; // Base preparation time in minutes
    $travelTime = ceil($distance * 3); // 3 minutes per km
    
    return $baseTime + $travelTime;
}

function calculateDeliveryFee($distance) {
    $baseFee = DEFAULT_DELIVERY_FEE;
    $distanceFee = $distance > 3 ? ($distance - 3) * 2.50 : 0;
    
    return $baseFee + $distanceFee;
}

function checkSurgePricing($areaId) {
    if (!SURGE_ENABLED) {
        return 1.0;
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT surge_multiplier 
                  FROM surge_pricing 
                  WHERE area_id = :area_id AND is_active = 1 
                  AND starts_at <= NOW() AND ends_at >= NOW()";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':area_id', $areaId);
        $stmt->execute();
        
        $surge = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($surge) {
            return min($surge['surge_multiplier'], MAX_SURGE_MULTIPLIER);
        }
        
        // Check for peak hours
        if (isPeakHours()) {
            return SURGE_PEAK_HOURS_MULTIPLIER;
        }
        
        return 1.0;
    } catch(PDOException $e) {
        return 1.0;
    }
}

function isPeakHours() {
    $currentHour = (int)date('H');
    
    // Peak hours: 7-10 AM and 7-10 PM
    return ($currentHour >= 7 && $currentHour <= 10) || ($currentHour >= 19 && $currentHour <= 22);
}

function getWeatherConditions() {
    // This would integrate with a weather API
    // For now, return placeholder
    return 'clear';
}
?>
