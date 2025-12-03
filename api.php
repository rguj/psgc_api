<?php
// api.php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/rate_limit.php';

// CORS headers (adjust domain/origin for production)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Simple router based on ?action=
$action = $_GET['action'] ?? '';

// Basic validation of action
$allowedActions = ['regions', 'provinces', 'cities', 'barangays', 'search'];
if (!in_array($action, $allowedActions, true)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid action.'
    ]);
    exit;
}

// Rate limit per action
enforce_rate_limit($action);

try {
    $pdo = get_pdo();

    switch ($action) {
        case 'regions':
            get_regions($pdo);
            break;
        case 'provinces':
            get_provinces($pdo);
            break;
        case 'cities':
            get_cities($pdo);
            break;
        case 'barangays':
            get_barangays($pdo);
            break;
        case 'search':
            search_address($pdo);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Server error.',
        'error'   => $e->getMessage() // remove in production
    ]);
}

function get_regions(PDO $pdo) {
    $stmt = $pdo->query("SELECT id, name AS region FROM regions ORDER BY name ASC");
    $regions = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data'   => $regions
    ]);
}

function get_provinces(PDO $pdo) {
    $regionId = $_GET['region_id'] ?? null;
    if (!ctype_digit((string)$regionId)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'region_id is required and must be an integer.'
        ]);
        return;
    }

    $sql = "SELECT id, name AS province 
            FROM provinces 
            WHERE region_id = :region_id 
            ORDER BY name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':region_id' => $regionId]);
    $provinces = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data'   => $provinces
    ]);
}

function get_cities(PDO $pdo) {
    $provinceId = $_GET['province_id'] ?? null;
    if (!ctype_digit((string)$provinceId)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'province_id is required and must be an integer.'
        ]);
        return;
    }

    $sql = "SELECT id, name AS city, is_municipality 
            FROM cities 
            WHERE province_id = :province_id 
            ORDER BY name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':province_id' => $provinceId]);
    $cities = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data'   => $cities
    ]);
}

function get_barangays(PDO $pdo) {
    $cityId = $_GET['city_id'] ?? null;
    if (!ctype_digit((string)$cityId)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'city_id is required and must be an integer.'
        ]);
        return;
    }

    $sql = "SELECT id, name AS barangay 
            FROM barangays 
            WHERE city_id = :city_id 
            ORDER BY name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':city_id' => $cityId]);
    $barangays = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data'   => $barangays
    ]);
}

function search_address(PDO $pdo) {
    // Simple search endpoint: ?q=term
    $q = trim($_GET['q'] ?? '');
    if ($q === '') {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'q is required for search.'
        ]);
        return;
    }

    $like = '%' . $q . '%';

    $sql = "
        SELECT 
            r.id AS region_id, r.name AS region,
            p.id AS province_id, p.name AS province,
            c.id AS city_id, c.name AS city,
            b.id AS barangay_id, b.name AS barangay
        FROM barangays b
        JOIN cities c ON b.city_id = c.id
        JOIN provinces p ON c.province_id = p.id
        JOIN regions r ON p.region_id = r.id
        WHERE 
            r.name LIKE :q
            OR p.name LIKE :q
            OR c.name LIKE :q
            OR b.name LIKE :q
        LIMIT 50
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':q' => $like]);
    $results = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data'   => $results
    ]);
}
