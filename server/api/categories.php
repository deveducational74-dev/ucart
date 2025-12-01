<?php
require_once ROOT . '\controllers\CategoriesController.php';
require_once ROOT . '\core\formats.php';
require_once __DIR__ . '/../models/Database.php';

$db = (new Database())->getConnection();

$controller = new CategoriesController($db);

$method = $_SERVER['REQUEST_METHOD'];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));

switch ($method) {

    case 'GET':
        switch ($segments[0] ?? '') {
            case 'categories':
                switch ($segments[1] ?? '') {
                    case 'id':
                        return $controller->getCategoryById($_GET['id'] ?? null);
                    case 'parent':
                        return $controller->getCategoriesByParent($_GET['id'] ?? null); 
                    case 'stats':
                        return $controller->getCategoryStats();
                    case '':
                        return $controller->getCategories();
                    default:
                        http_response_code(404);
                        echo json_encode(["error" => "Invalid sub-route"]);
                        break;
                }
                break;

            default:
                http_response_code(404);
                echo json_encode(["error" => "Invalid route"]);
                break;
        }
        break;

    case 'POST':
        switch ($segments[0] ?? '') {
            case 'categories':
                switch ($segments[1] ?? '') {
                    case 'bulk':
                        return $controller->addMultipleCategories();
                    case '':
                        return $controller->addCategory();
                    default:
                        http_response_code(404);
                        echo json_encode(["error" => "Invalid POST sub-route"]);
                        break;
                }
                break;

            default:
                http_response_code(404);
                echo json_encode(["error" => "Invalid POST route"]);
                break;
        }
        break;

    case 'PUT':
        switch ($segments[0] ?? '') {
            case 'categories':
                return $controller->updateCategory();
            default:
                http_response_code(404);
                echo json_encode(["error" => "Invalid PUT route"]);
                break;
        }
        break;

    case 'DELETE':
        switch ($segments[0] ?? '') {
            case 'categories':
                switch ($segments[1] ?? '') {
                    case 'bulk':
                        return $controller->deleteMultipleCategories();
                    case '':
                        return $controller->deleteCategory($_GET['id'] ?? null);
                    default:
                        http_response_code(404);
                        echo json_encode(["error" => "Invalid DELETE sub-route"]);
                        break;
                }
                break;

            default:
                http_response_code(404);
                echo json_encode(["error" => "Invalid DELETE route"]);
                break;
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}
?>
