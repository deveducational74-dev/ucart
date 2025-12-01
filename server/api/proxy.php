<?php
/**
 * Python API Proxy
 * Forwards requests to Flask Python service
 * Acts as a bridge between PHP backend and Python search/tagging engine
 */

// Configuration
$pythonEndpoint = "http://localhost:5000";
$timeout = 30; // Default timeout in seconds

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));

// Get the endpoint after /python/ (e.g., /python/search -> search)
$endpoint = $segments[1] ?? null;
$subEndpoint = $segments[2] ?? null;

// Route the request
switch ($method) {
    case 'GET':
        handleGetRequest($endpoint, $subEndpoint, $pythonEndpoint, $timeout);
        break;

    case 'POST':
        handlePostRequest($endpoint, $subEndpoint, $pythonEndpoint, $timeout);
        break;

    default:
        http_response_code(405);
        echo json_encode([
            "error" => "Method not allowed",
            "allowed_methods" => ["GET", "POST"]
        ]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($endpoint, $subEndpoint, $pythonEndpoint, $timeout) {
    switch ($endpoint) {
        case 'search':
            if ($subEndpoint === 'suggest') {
                forwardGet("$pythonEndpoint/search/suggest", $timeout);
            } else {
                forwardGet("$pythonEndpoint/search", $timeout);
            }
            break;

        case 'recommendations':
            // Forward to Python recommendations endpoint
            forwardGet("$pythonEndpoint/recommendations", $timeout);
            break;

        case 'browse':
            forwardGet("$pythonEndpoint/browse", $timeout);
            break;

        case 'stats':
            forwardGet("$pythonEndpoint/stats", $timeout);
            break;

        case 'categories':
            forwardGet("$pythonEndpoint/categories", $timeout);
            break;

        case 'sites':
            forwardGet("$pythonEndpoint/sites", $timeout);
            break;

        case 'sellers':
            forwardGet("$pythonEndpoint/sellers", $timeout);
            break;

        case 'events':
            forwardGet("$pythonEndpoint/events", $timeout);
            break;

        default:
            http_response_code(404);
            echo json_encode([
                "error" => "Endpoint not found",
                "available_endpoints" => [
                    "GET /python/search" => "Search products",
                    "GET /python/search/suggest" => "Search suggestions",
                    "GET /python/recommendations" => "Recommendations",  // <-- added
                    "GET /python/stats" => "Engine statistics",
                    "GET /python/categories" => "List categories",
                    "GET /python/sites" => "List sites",
                    "GET /python/sellers" => "List sellers",
                    "GET /python/events" => "List trending events",
                    "POST /python/tag" => "Generate tags",
                    "POST /python/tag/batch" => "Batch generate tags",
                    "POST /python/sync" => "Force database sync"
                ]
            ]);
    }
}


/**
 * Handle POST requests
 */
function handlePostRequest($endpoint, $subEndpoint, $pythonEndpoint, $timeout) {
    switch ($endpoint) {
        case 'tag':
            if ($subEndpoint === 'batch') {
                forwardPost("$pythonEndpoint/tag/batch", 300); // 5 min for batch
            } else {
                forwardPost("$pythonEndpoint/tag", $timeout);
            }
            break;

        case 'sync':
            forwardPost("$pythonEndpoint/sync", 60); // 1 min for sync
            break;

        default:
            http_response_code(404);
            echo json_encode([
                "error" => "Endpoint not found",
                "hint" => "Use GET /python/ to see available endpoints"
            ]);
    }
}

/**
 * Forward GET request to Python service
 */
function forwardGet($url, $timeout = 30) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $fullUrl = $url . ($query ? "?$query" : '');
    
    $ch = curl_init($fullUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPGET, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Handle connection errors
    if ($response === false) {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode([
            "error" => "Python service unavailable",
            "message" => "Could not connect to search engine",
            "details" => $error,
            "hint" => "Make sure Flask server is running on http://localhost:5000"
        ]);
        error_log("Python API Error (GET): $error - URL: $fullUrl");
        return;
    }
    
    http_response_code($status);
    header('Content-Type: application/json');
    echo $response;
}

/**
 * Forward POST request to Python service
 */
function forwardPost($url, $timeout = 30) {
    $data = file_get_contents("php://input");
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Handle connection errors
    if ($response === false) {
        http_response_code(503);
        header('Content-Type: application/json');
        echo json_encode([
            "error" => "Python service unavailable",
            "message" => "Could not connect to tagging engine",
            "details" => $error,
            "hint" => "Make sure Flask server is running on http://localhost:5000"
        ]);
        error_log("Python API Error (POST): $error - URL: $url");
        return;
    }
    
    http_response_code($status);
    header('Content-Type: application/json');
    echo $response;
}
?>