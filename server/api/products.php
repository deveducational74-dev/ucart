<?php
require_once ROOT . '\controllers\ProductsController.php';
require_once ROOT . '\core\formats.php';
require_once __DIR__ . '/../models/Database.php';

$db = (new Database())->getConnection();

$controller = new ProductsController($db);

$method = $_SERVER['REQUEST_METHOD'];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));

switch ($method) {
    case 'GET':
        if (isset($segments[1]) && $segments[0] === 'products') {
            switch ($segments[1]) {
                case 'category':
                    return $controller->listByCategory($_GET['id'] ?? null);

                case 'site':
                    return $controller->listBySite($_GET['id'] ?? null);

                case 'slug':
                    return $controller->productBySlug($_GET['slug'] ?? null);

                case 'id':
                    return $controller->productById($_GET['id'] ?? null);

                case 'search':
                    return $controller->searchProducts($_GET['q'] ?? null);

                case 'bookmarks':
                    return $controller->getBookmarks();

                default:
                    http_response_code(404);
                    echo json_encode(["error" => "Invalid sub-route"]);
                    break;
            }
        } else {
            $controller->listProducts(); 
        }
        break;

    case 'POST':
        if ($segments[0] === 'products' && isset($segments[1]) && $segments[1] === 'upload') {
            switch ($segments[2] ?? '') {
                case 'single':
                    return $controller->addProduct();
                    break;

                case 'bulk':
                    return $controller->addProductBulk();
                    break;

                case 'image':
                    return $controller->addImage();
                    break;

                case 'variant':
                    return $controller->addVariant();
                    break;

                case 'bookmark':
                    return $controller->bookmark();
                    break;

                default:
                    http_response_code(404);
                    echo json_encode(["error" => "Invalid upload endpoint"]);
            }
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Invalid POST route"]);
        }
        break;

    case 'PUT':
        if ($segments[0] === 'products' && isset($segments[1])) {
            switch ($segments[1]) {
                case 'product':
                    return $controller->updateProduct();
                    break;

                case 'variant':
                    return $controller->updateVariant();
                    break;

                default:
                    http_response_code(404);
                    echo json_encode(["error" => "Invalid PUT endpoint"]);
                    break;
            }
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Invalid PUT route"]);
        }
        break;

    case 'DELETE':
        if ($segments[0] === 'products' && isset($segments[1]) && $segments[1] === 'delete') {
            switch ($segments[2] ?? '') {
                case 'id':
                    return $controller->deleteProduct($_GET['id'] ?? null);
                    break;

                case 'image':
                    return $controller->deleteImage($_GET['id'] ?? null);
                    break;

                case 'variant':
                    return $controller->deleteVariant($_GET['id'] ?? null);
                    break;

                case 'bookmark':
                    return $controller->deleteBookmark();
                    break;

                default:
                    http_response_code(404);
                    echo json_encode(["error" => "Invalid delete endpoint"]);
                    break;
            }
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Invalid DELETE route"]);
        }
        break;

        
    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}
?>