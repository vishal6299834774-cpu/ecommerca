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
    case 'list':
        getProducts();
        break;
    case 'detail':
        getProductDetail();
        break;
    case 'search':
        searchProducts();
        break;
    case 'categories':
        getCategories();
        break;
    case 'featured':
        getFeaturedProducts();
        break;
    case 'flash_sales':
        getFlashSales();
        break;
    case 'inventory':
        getStoreInventory();
        break;
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function getProducts() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $category = isset($_GET['category']) ? (int)$_GET['category'] : null;
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    $sort = $_GET['sort'] ?? 'popular';
    $price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : null;
    $price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : null;
    
    try {
        // Build query
        $whereClause = "WHERE p.is_active = 1 AND si.is_available = 1 AND si.stock_quantity > 0";
        $params = [];
        
        if ($category) {
            $whereClause .= " AND p.category_id = :category_id";
            $params[':category_id'] = $category;
        }
        
        if ($darkStoreId) {
            $whereClause .= " AND si.dark_store_id = :dark_store_id";
            $params[':dark_store_id'] = $darkStoreId;
        }
        
        if ($price_min) {
            $whereClause .= " AND p.selling_price >= :price_min";
            $params[':price_min'] = $price_min;
        }
        
        if ($price_max) {
            $whereClause .= " AND p.selling_price <= :price_max";
            $params[':price_max'] = $price_max;
        }
        
        // Sorting
        $orderClause = match($sort) {
            'price_low' => 'ORDER BY p.selling_price ASC',
            'price_high' => 'ORDER BY p.selling_price DESC',
            'newest' => 'ORDER BY p.created_at DESC',
            'name' => 'ORDER BY p.name ASC',
            'discount' => 'ORDER BY (p.mrp - p.selling_price) DESC',
            default => 'ORDER BY si.stock_quantity DESC, p.is_featured DESC' // Popular
        };
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total 
                      FROM products p 
                      JOIN store_inventory si ON p.id = si.product_id 
                      $whereClause";
        
        $stmt = $conn->prepare($countQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Pagination
        $pagination = getPagination($total, $limit, $page);
        
        // Get products
        $query = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                         si.stock_quantity, si.dark_store_id,
                         ds.name as store_name, ds.avg_delivery_time_minutes,
                         ROUND(((p.mrp - p.selling_price) / p.mrp) * 100, 2) as discount_percentage
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id
                  JOIN store_inventory si ON p.id = si.product_id
                  JOIN dark_stores ds ON si.dark_store_id = ds.id
                  $whereClause 
                  $orderClause 
                  LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format products
        foreach ($products as &$product) {
            $product['price_formatted'] = formatPrice($product['selling_price']);
            $product['mrp_formatted'] = formatPrice($product['mrp']);
            $product['image_url'] = $product['image'] ? SITE_URL . $product['image'] : null;
            $product['estimated_delivery_time'] = $product['avg_delivery_time_minutes'] . ' mins';
            $product['is_in_stock'] = $product['stock_quantity'] > 0;
            $product['is_perishable'] = (bool)$product['is_perishable'];
            $product['unit_display'] = $product['unit_size'] ? $product['unit_size'] : $product['unit'];
            
            // Add flash sale info if applicable
            $product['flash_sale'] = getFlashSaleInfo($product['id'], $product['dark_store_id']);
            
            unset($product['latitude']); // Don't expose store coordinates
            unset($product['longitude']);
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products,
            'pagination' => $pagination,
            'filters' => [
                'categories' => getActiveCategories(),
                'price_range' => getPriceRange($darkStoreId)
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getProductDetail() {
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!isset($_GET['id'])) {
        sendJsonResponse(['error' => 'Product ID is required'], 400);
    }
    
    $productId = (int)$_GET['id'];
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    
    try {
        $query = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                         si.stock_quantity, si.dark_store_id, si.min_stock_threshold,
                         ds.name as store_name, ds.avg_delivery_time_minutes,
                         ROUND(((p.mrp - p.selling_price) / p.mrp) * 100, 2) as discount_percentage
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id
                  JOIN store_inventory si ON p.id = si.product_id
                  JOIN dark_stores ds ON si.dark_store_id = ds.id
                  WHERE p.id = :id AND p.is_active = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $productId);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Product not found'], 404);
        }
        
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Format product
        $product['price_formatted'] = formatPrice($product['selling_price']);
        $product['mrp_formatted'] = formatPrice($product['mrp']);
        $product['image_url'] = $product['image'] ? SITE_URL . $product['image'] : null;
        $product['images'] = $product['images'] ? json_decode($product['images'], true) : [];
        $product['nutritional_info'] = $product['nutritional_info'] ? json_decode($product['nutritional_info'], true) : null;
        $product['estimated_delivery_time'] = $product['avg_delivery_time_minutes'] . ' mins';
        $product['is_in_stock'] = $product['stock_quantity'] > 0;
        $product['stock_level'] = getStockLevel($product['stock_quantity'], $product['min_stock_threshold']);
        $product['unit_display'] = $product['unit_size'] ? $product['unit_size'] : $product['unit'];
        
        // Add flash sale info
        $product['flash_sale'] = getFlashSaleInfo($product['id'], $product['dark_store_id']);
        
        // Get related products
        $relatedQuery = "SELECT p.id, p.name, p.selling_price, p.image, p.unit_size,
                                si.stock_quantity, ds.avg_delivery_time_minutes,
                                ROUND(((p.mrp - p.selling_price) / p.mrp) * 100, 2) as discount_percentage
                         FROM products p 
                         JOIN store_inventory si ON p.id = si.product_id
                         JOIN dark_stores ds ON si.dark_store_id = ds.id
                         WHERE p.category_id = :category_id AND p.id != :id AND p.is_active = 1 
                         AND si.is_available = 1 AND si.stock_quantity > 0
                         ORDER BY p.is_featured DESC, si.stock_quantity DESC
                         LIMIT 8";
        
        $stmt = $conn->prepare($relatedQuery);
        $stmt->bindParam(':category_id', $product['category_id']);
        $stmt->bindParam(':id', $productId);
        $stmt->execute();
        
        $relatedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($relatedProducts as &$related) {
            $related['price_formatted'] = formatPrice($related['selling_price']);
            $related['image_url'] = $related['image'] ? SITE_URL . $related['image'] : null;
            $related['estimated_delivery_time'] = $related['avg_delivery_time_minutes'] . ' mins';
            $related['unit_display'] = $related['unit_size'] ? $related['unit_size'] : 'piece';
            $related['flash_sale'] = getFlashSaleInfo($related['id'], $related['dark_store_id']);
        }
        
        sendJsonResponse([
            'success' => true,
            'product' => $product,
            'related_products' => $relatedProducts
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function searchProducts() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = isset($_GET['q']) ? cleanInput($_GET['q']) : '';
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    
    if (empty($query)) {
        sendJsonResponse(['error' => 'Search query is required'], 400);
    }
    
    try {
        $searchTerm = "%$query%";
        
        // Build where clause
        $whereClause = "WHERE (p.name LIKE :query OR p.description LIKE :query OR p.brand LIKE :query) 
                       AND p.is_active = 1 AND si.is_available = 1 AND si.stock_quantity > 0";
        $params = [':query' => $searchTerm];
        
        if ($darkStoreId) {
            $whereClause .= " AND si.dark_store_id = :dark_store_id";
            $params[':dark_store_id'] = $darkStoreId;
        }
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total 
                      FROM products p 
                      JOIN store_inventory si ON p.id = si.product_id 
                      $whereClause";
        
        $stmt = $conn->prepare($countQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Pagination
        $pagination = getPagination($total, $limit, $page);
        
        // Get search results
        $searchQuery = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                               si.stock_quantity, si.dark_store_id,
                               ds.name as store_name, ds.avg_delivery_time_minutes,
                               ROUND(((p.mrp - p.selling_price) / p.mrp) * 100, 2) as discount_percentage
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id
                        JOIN store_inventory si ON p.id = si.product_id
                        JOIN dark_stores ds ON si.dark_store_id = ds.id
                        $whereClause 
                        ORDER BY p.is_featured DESC, si.stock_quantity DESC
                        LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($searchQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format products
        foreach ($products as &$product) {
            $product['price_formatted'] = formatPrice($product['selling_price']);
            $product['mrp_formatted'] = formatPrice($product['mrp']);
            $product['image_url'] = $product['image'] ? SITE_URL . $product['image'] : null;
            $product['estimated_delivery_time'] = $product['avg_delivery_time_minutes'] . ' mins';
            $product['unit_display'] = $product['unit_size'] ? $product['unit_size'] : $product['unit'];
            $product['flash_sale'] = getFlashSaleInfo($product['id'], $product['dark_store_id']);
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products,
            'pagination' => $pagination,
            'search_query' => $query
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getCategories() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    
    try {
        $query = "SELECT c.id, c.name, c.slug, c.icon, c.image, c.parent_id,
                         COUNT(p.id) as product_count
                  FROM categories c
                  LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1
                  LEFT JOIN store_inventory si ON p.id = si.product_id AND si.is_available = 1 AND si.stock_quantity > 0";
        
        if ($darkStoreId) {
            $query .= " WHERE si.dark_store_id = :dark_store_id";
        }
        
        $query .= " GROUP BY c.id
                   HAVING product_count > 0 OR c.parent_id IS NULL
                   ORDER BY c.sort_order ASC, c.name ASC";
        
        $stmt = $conn->prepare($query);
        if ($darkStoreId) {
            $stmt->bindParam(':dark_store_id', $darkStoreId);
        }
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($categories as &$category) {
            $category['image_url'] = $category['image'] ? SITE_URL . $category['image'] : null;
            $category['product_count'] = (int)$category['product_count'];
        }
        
        sendJsonResponse([
            'success' => true,
            'categories' => $categories
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getFeaturedProducts() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
    
    try {
        $query = "SELECT p.*, c.name as category_name, c.slug as category_slug,
                         si.stock_quantity, si.dark_store_id,
                         ds.name as store_name, ds.avg_delivery_time_minutes,
                         ROUND(((p.mrp - p.selling_price) / p.mrp) * 100, 2) as discount_percentage
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id
                  JOIN store_inventory si ON p.id = si.product_id
                  JOIN dark_stores ds ON si.dark_store_id = ds.id
                  WHERE p.is_featured = 1 AND p.is_active = 1 
                  AND si.is_available = 1 AND si.stock_quantity > 0";
        
        if ($darkStoreId) {
            $query .= " AND si.dark_store_id = :dark_store_id";
        }
        
        $query .= " ORDER BY p.created_at DESC
                   LIMIT :limit";
        
        $stmt = $conn->prepare($query);
        if ($darkStoreId) {
            $stmt->bindParam(':dark_store_id', $darkStoreId);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format products
        foreach ($products as &$product) {
            $product['price_formatted'] = formatPrice($product['selling_price']);
            $product['mrp_formatted'] = formatPrice($product['mrp']);
            $product['image_url'] = $product['image'] ? SITE_URL . $product['image'] : null;
            $product['estimated_delivery_time'] = $product['avg_delivery_time_minutes'] . ' mins';
            $product['unit_display'] = $product['unit_size'] ? $product['unit_size'] : $product['unit'];
            $product['flash_sale'] = getFlashSaleInfo($product['id'], $product['dark_store_id']);
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getFlashSales() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    
    try {
        $query = "SELECT fs.*, p.name, p.image, p.unit_size, p.mrp,
                         si.stock_quantity, ds.name as store_name,
                         ROUND(((fs.original_price - fs.sale_price) / fs.original_price) * 100, 2) as discount_percentage,
                         (fs.total_quantity - fs.sold_quantity) as remaining_quantity
                  FROM flash_sales fs
                  JOIN products p ON fs.product_id = p.id
                  JOIN store_inventory si ON p.id = si.product_id
                  JOIN dark_stores ds ON si.dark_store_id = ds.id
                  WHERE fs.is_active = 1 
                  AND fs.starts_at <= NOW() AND fs.ends_at >= NOW()
                  AND fs.sold_quantity < fs.total_quantity";
        
        if ($darkStoreId) {
            $query .= " AND (fs.dark_store_id = :dark_store_id OR fs.dark_store_id IS NULL)";
        }
        
        $query .= " ORDER BY fs.ends_at ASC";
        
        $stmt = $conn->prepare($query);
        if ($darkStoreId) {
            $stmt->bindParam(':dark_store_id', $darkStoreId);
        }
        $stmt->execute();
        
        $flashSales = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($flashSales as &$sale) {
            $sale['image_url'] = $sale['image'] ? SITE_URL . $sale['image'] : null;
            $sale['original_price_formatted'] = formatPrice($sale['original_price']);
            $sale['sale_price_formatted'] = formatPrice($sale['sale_price']);
            $sale['unit_display'] = $sale['unit_size'] ? $sale['unit_size'] : 'piece';
            $sale['stock_available'] = min($sale['remaining_quantity'], $sale['stock_quantity']);
            $sale['ends_in_minutes'] = max(0, (strtotime($sale['ends_at']) - time()) / 60);
            $sale['is_ending_soon'] = $sale['ends_in_minutes'] < 60;
        }
        
        sendJsonResponse([
            'success' => true,
            'flash_sales' => $flashSales
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

function getStoreInventory() {
    $darkStoreId = isset($_GET['dark_store_id']) ? (int)$_GET['dark_store_id'] : null;
    
    if (!$darkStoreId) {
        sendJsonResponse(['error' => 'Dark store ID is required'], 400);
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT p.id, p.name, p.selling_price, p.image, p.unit_size,
                         si.stock_quantity, si.min_stock_threshold, si.last_restocked,
                         ROUND(((p.mrp - p.selling_price) / p.mrp) * 100, 2) as discount_percentage
                  FROM products p
                  JOIN store_inventory si ON p.id = si.product_id
                  WHERE si.dark_store_id = :dark_store_id AND p.is_active = 1
                  ORDER BY si.stock_quantity ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':dark_store_id', $darkStoreId);
        $stmt->execute();
        
        $inventory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($inventory as &$item) {
            $item['price_formatted'] = formatPrice($item['selling_price']);
            $item['image_url'] = $item['image'] ? SITE_URL . $item['image'] : null;
            $item['unit_display'] = $item['unit_size'] ? $item['unit_size'] : 'piece';
            $item['stock_level'] = getStockLevel($item['stock_quantity'], $item['min_stock_threshold']);
            $item['needs_restock'] = $item['stock_quantity'] <= $item['min_stock_threshold'];
            $item['days_since_restock'] = $item['last_restocked'] ? 
                floor((time() - strtotime($item['last_restocked'])) / 86400) : null;
        }
        
        sendJsonResponse([
            'success' => true,
            'inventory' => $inventory,
            'summary' => [
                'total_products' => count($inventory),
                'low_stock_items' => count(array_filter($inventory, fn($item) => $item['needs_restock'])),
                'out_of_stock_items' => count(array_filter($inventory, fn($item) => $item['stock_quantity'] == 0))
            ]
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}

// Helper functions
function getFlashSaleInfo($productId, $darkStoreId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT sale_price, (total_quantity - sold_quantity) as remaining_quantity, ends_at
                  FROM flash_sales 
                  WHERE product_id = :product_id 
                  AND (dark_store_id = :dark_store_id OR dark_store_id IS NULL)
                  AND is_active = 1 
                  AND starts_at <= NOW() AND ends_at >= NOW()
                  AND sold_quantity < total_quantity
                  LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':product_id', $productId);
        $stmt->bindParam(':dark_store_id', $darkStoreId);
        $stmt->execute();
        
        $flashSale = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($flashSale) {
            return [
                'is_active' => true,
                'sale_price' => $flashSale['sale_price'],
                'sale_price_formatted' => formatPrice($flashSale['sale_price']),
                'remaining_quantity' => $flashSale['remaining_quantity'],
                'ends_in_minutes' => max(0, (strtotime($flashSale['ends_at']) - time()) / 60),
                'is_ending_soon' => (strtotime($flashSale['ends_at']) - time()) < 3600
            ];
        }
        
        return null;
    } catch(PDOException $e) {
        return null;
    }
}

function getStockLevel($stockQuantity, $minThreshold) {
    if ($stockQuantity == 0) {
        return 'out_of_stock';
    } elseif ($stockQuantity <= $minThreshold) {
        return 'low_stock';
    } elseif ($stockQuantity <= $minThreshold * 2) {
        return 'medium_stock';
    } else {
        return 'high_stock';
    }
}

function getActiveCategories() {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT id, name, slug, icon FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, name ASC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return [];
    }
}

function getPriceRange($darkStoreId) {
    $db = new Database();
    $conn = $db->getConnection();
    
    try {
        $query = "SELECT MIN(p.selling_price) as min_price, MAX(p.selling_price) as max_price
                  FROM products p
                  JOIN store_inventory si ON p.id = si.product_id
                  WHERE p.is_active = 1 AND si.is_available = 1";
        
        if ($darkStoreId) {
            $query .= " AND si.dark_store_id = :dark_store_id";
        }
        
        $stmt = $conn->prepare($query);
        if ($darkStoreId) {
            $stmt->bindParam(':dark_store_id', $darkStoreId);
        }
        $stmt->execute();
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'min_price' => (float)$result['min_price'],
            'max_price' => (float)$result['max_price']
        ];
    } catch(PDOException $e) {
        return ['min_price' => 0, 'max_price' => 1000];
    }
}
?>
