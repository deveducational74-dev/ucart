<?php

define('ROOT', __DIR__);
// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include required files
require_once __DIR__ . '/core/Config.php';
require_once __DIR__ . '/models/Session.php';
require_once __DIR__ . '/core/Security.php';

// Start session
Session::start();

// Normalize request path
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = rtrim($path, '/');

// Handle empty path (root)
if ($path === '') {
    $path = '/';
}

// --- SERVE INDEX.HTML for root ---
if ($path === '/') {
    $index_file = __DIR__ . '/../public/index.html';
    if (file_exists($index_file)) {
        header('Content-Type: text/html; charset=UTF-8');
        echo file_get_contents($index_file);
        exit;
    }
}

// --- FRONTEND PAGES ---
$frontend_routes = [
    '/home'          => '/../public/pages/mainpage.php',
    '/pages/home'    => '/../public/pages/mainpage.php',
    '/admin'                 => '/../public/pages/admin.php',
    '/pages/admin'       => '/../public/pages/admin.php',
    '/reset-password'        => '/../public/pages/reset_password.php',
    '/pages/reset_password' => '/../public/pages/reset_password.php',
    '/product'               => '/../public/pages/productPage.php',
    '/pages/search'                => '/../public/pages/searchLandingPage.php',
// DELETE BELOW ENDPOINTS
    '/test'                => '/../public/pages/test.php',
    '/new'                 => '/../public/pages/mainpage-tailwind.html',
    '/browse'               
];

if (isset($frontend_routes[$path])) {
    ?>
    <script>
        window.AUTH_USER_ID = <?= json_encode($_SESSION['user_id'] ?? null) ?>;
        window.SESSION_ID = <?= json_encode(session_id()) ?>;
        console.log(`ily so: ${window.AUTH_USER_ID}`);
    </script>
    <?php

    require_once __DIR__ . $frontend_routes[$path];
    exit;
}

// --- API ENDPOINTS ---
$api_routes = [
    '/api/auth' => '/api/auth.php',
    '/products' => '/api/products.php',
    '/categories' => '/api/categories.php',
    '/sites' => '/api/sites.php',
    '/proxy' => '/api/proxy.php',
    '/log' => '/api/log.php'
];

// Match API routes (exact match or subpaths)
foreach ($api_routes as $route => $file) {
    if ($path === $route || str_starts_with($path, $route . '/')) {
        require __DIR__ . $file;
        exit;
    }
}

// --- STATIC FILES IN PUBLIC ---
$public_file = __DIR__ . '/../public' . $path;
if (file_exists($public_file)) {
    return false;
}

// Also check root level files
$root_file = __DIR__ . '/..' . $path;
if (file_exists($root_file)) {
    return false;
}

// --- NOT FOUND ---
http_response_code(404);
echo "404 Not Found: " . $path;