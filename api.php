<?php
/**
 * Travel Planner - Database API
 * Supports: GET (list, get, search) and POST (create)
 */

require_once 'config.php';

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

$conn = getDBConnection();
$method = $_SERVER['REQUEST_METHOD'];

// === GET: Read Trip Packages ===
if ($method === 'GET') {
    $action = $_GET['action'] ?? 'list';
    
    // List all packages
    if ($action === 'list') {
        $sql = "SELECT * FROM trip_packages ORDER BY id DESC";
        $result = $conn->query($sql);
        
        $packages = [];
        while ($row = $result->fetch_assoc()) {
            $packages[] = formatPackage($row);
        }
        
        echo json_encode(['packages' => $packages]);
        exit;
    }
    
    // Get single package
    if ($action === 'get') {
        $id = intval($_GET['id'] ?? 0); // This is the way to get the id from the request
        
        $stmt = $conn->prepare("SELECT * FROM trip_packages WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode(['package' => formatPackage($row)]);
        } else {
            echo json_encode(['error' => 'Package not found']);
        }
        $stmt->close();
        exit;
    }
    
    // Search packages
    if ($action === 'search') {
        $query = '%' . ($_GET['q'] ?? '') . '%';
        
        $stmt = $conn->prepare("SELECT * FROM trip_packages WHERE title LIKE ? OR destination LIKE ? ORDER BY id DESC");
        $stmt->bind_param("ss", $query, $query);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $packages = [];
        while ($row = $result->fetch_assoc()) {
            $packages[] = formatPackage($row);
        }
        
        echo json_encode(['packages' => $packages]);
        $stmt->close();
        exit;
    }
    
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

// === POST: Create Package ===
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true); // This is the way to get the data from the request body
    
    if (!$data || empty($data['title'])) {
        echo json_encode(['error' => 'Title is required']);
        exit;
    }
    
    // Prepare data
    $title = htmlspecialchars($data['title']);
    $destination = htmlspecialchars($data['destination'] ?? 'Unknown');
    $durationDays = intval($data['duration_days'] ?? 3);
    $price = floatval($data['price'] ?? 0);
    $highlights = json_encode($data['highlights'] ?? []);
    $imageUrl = htmlspecialchars($data['image_url'] ?? '');
    
    // Insert into database
    $stmt = $conn->prepare("INSERT INTO trip_packages 
        (title, destination, duration_days, price, highlights, image_url) 
        VALUES (?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssidss", $title, $destination, $durationDays, $price, $highlights, $imageUrl);
    
    if ($stmt->execute()) {
        $newId = $stmt->insert_id;
        
        // Fetch the newly created package
        $result = $conn->query("SELECT * FROM trip_packages WHERE id = $newId");
        $newPackage = formatPackage($result->fetch_assoc());
        
        echo json_encode([
            'success' => true,
            'message' => 'Package created',
            'package' => $newPackage
        ]);
    } else {
        echo json_encode(['error' => 'Failed to create package: ' . $conn->error]);
    }
    
    $stmt->close();
    exit;
}

// Unsupported method
echo json_encode(['error' => 'Method not allowed']);

$conn->close();

// Helper function to format package data
function formatPackage($row) {
    return [
        'id' => intval($row['id']),
        'title' => $row['title'],
        'destination' => $row['destination'],
        'duration_days' => intval($row['duration_days']),
        'price' => floatval($row['price']),
        'highlights' => json_decode($row['highlights'], true),
        'image_url' => $row['image_url'],
        'rating' => floatval($row['rating'])
    ];
}

// TODO: Implement DELETE endpoint to delete trip packages based on ID
// 
// Requirements:
// - Accept DELETE HTTP method with JSON body containing the package ID
// - Validate that the ID is provided and is a valid number
// - Check if the package exists before attempting to delete
// - Delete the package from the database using prepared statements
// - Return appropriate success or error response as JSON
//
// Example expected behavior:
// - DELETE api.php with body eg: {"id": 5}
// - Success response: {"success": true, "message": "Package deleted successfully"}
// - Error response: {"error": "Package not found"} or {"error": "Invalid ID"}
//
// Hints:
// - Use prepared statements to prevent SQL injection
// - Check if $conn->affected_rows > 0 to verify deletion
// - Remember to set appropriate headers and close the database connection
?>
