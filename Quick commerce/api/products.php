<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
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
    default:
        sendJsonResponse(['error' => 'Invalid action'], 400);
}

function getProducts() {
    $db = new Database();
    $conn = $db->getConnection();
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
    $category = isset($_GET['category']) ? (int)$_GET['category'] : null;
    $sort = $_GET['sort'] ?? 'newest';
    $price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : null;
    $price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : null;
    
    try {
        // Build query
        $whereClause = "WHERE p.is_active = 1";
        $params = [];
        
        if ($category) {
            $whereClause .= " AND p.category_id = :category_id";
            $params[':category_id'] = $category;
        }
        
        if ($price_min) {
            $whereClause .= " AND p.price >= :price_min";
            $params[':price_min'] = $price_min;
        }
        
        if ($price_max) {
            $whereClause .= " AND p.price <= :price_max";
            $params[':price_max'] = $price_max;
        }
        
        // Sorting
        $orderClause = match($sort) {
            'price_low' => 'ORDER BY p.price ASC',
            'price_high' => 'ORDER BY p.price DESC',
            'popular' => 'ORDER BY p.download_count DESC',
            'name' => 'ORDER BY p.name ASC',
            default => 'ORDER BY p.created_at DESC'
        };
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM products p $whereClause";
        $stmt = $conn->prepare($countQuery);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Pagination
        $pagination = getPagination($total, $limit, $page);
        
        // Get products
        $query = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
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
            $product['price_formatted'] = formatPrice($product['price']);
            $product['image_url'] = $product['screenshot1'] ? SITE_URL . $product['screenshot1'] : null;
            unset($product['file_path']); // Don't expose file paths
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products,
            'pagination' => $pagination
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
    
    try {
        $query = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.id = :id AND p.is_active = 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id', $productId);
        $stmt->execute();
        
        if ($stmt->rowCount() === 0) {
            sendJsonResponse(['error' => 'Product not found'], 404);
        }
        
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Format product
        $product['price_formatted'] = formatPrice($product['price']);
        $product['screenshots'] = [
            $product['screenshot1'],
            $product['screenshot2'],
            $product['screenshot3']
        ];
        $product['screenshots'] = array_filter($product['screenshots']);
        $product['screenshots'] = array_map(function($screenshot) {
            return $screenshot ? SITE_URL . $screenshot : null;
        }, $product['screenshots']);
        
        unset($product['file_path']); // Don't expose file paths
        
        // Get related products
        $relatedQuery = "SELECT id, name, price, screenshot1 
                         FROM products 
                         WHERE category_id = :category_id AND id != :id AND is_active = 1 
                         ORDER BY created_at DESC 
                         LIMIT 4";
        
        $stmt = $conn->prepare($relatedQuery);
        $stmt->bindParam(':category_id', $product['category_id']);
        $stmt->bindParam(':id', $productId);
        $stmt->execute();
        
        $relatedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($relatedProducts as &$related) {
            $related['price_formatted'] = formatPrice($related['price']);
            $related['image_url'] = $related['screenshot1'] ? SITE_URL . $related['screenshot1'] : null;
            unset($related['screenshot1']);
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
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
    
    if (empty($query)) {
        sendJsonResponse(['error' => 'Search query is required'], 400);
    }
    
    try {
        $searchTerm = "%$query%";
        
        // Get total count
        $countQuery = "SELECT COUNT(*) as total FROM products 
                      WHERE (name LIKE :query OR description LIKE :query OR short_description LIKE :query) 
                      AND is_active = 1";
        
        $stmt = $conn->prepare($countQuery);
        $stmt->bindParam(':query', $searchTerm);
        $stmt->execute();
        $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Pagination
        $pagination = getPagination($total, $limit, $page);
        
        // Get search results
        $searchQuery = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                       FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.id 
                       WHERE (p.name LIKE :query OR p.description LIKE :query OR p.short_description LIKE :query) 
                       AND p.is_active = 1 
                       ORDER BY p.name ASC 
                       LIMIT :limit OFFSET :offset";
        
        $stmt = $conn->prepare($searchQuery);
        $stmt->bindParam(':query', $searchTerm);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination['offset'], PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format products
        foreach ($products as &$product) {
            $product['price_formatted'] = formatPrice($product['price']);
            $product['image_url'] = $product['screenshot1'] ? SITE_URL . $product['screenshot1'] : null;
            unset($product['file_path']);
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
    
    try {
        $query = "SELECT id, name, slug, description, image 
                  FROM categories 
                  WHERE is_active = 1 
                  ORDER BY name ASC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($categories as &$category) {
            $category['image_url'] = $category['image'] ? SITE_URL . $category['image'] : null;
            unset($category['image']);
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
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 8;
    
    try {
        $query = "SELECT p.*, c.name as category_name, c.slug as category_slug 
                  FROM products p 
                  LEFT JOIN categories c ON p.category_id = c.id 
                  WHERE p.is_featured = 1 AND p.is_active = 1 
                  ORDER BY p.created_at DESC 
                  LIMIT :limit";
        
        $stmt = $conn->prepare($query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format products
        foreach ($products as &$product) {
            $product['price_formatted'] = formatPrice($product['price']);
            $product['image_url'] = $product['screenshot1'] ? SITE_URL . $product['screenshot1'] : null;
            unset($product['file_path']);
        }
        
        sendJsonResponse([
            'success' => true,
            'products' => $products
        ]);
    } catch(PDOException $e) {
        sendJsonResponse(['error' => 'Database error'], 500);
    }
}
?>
