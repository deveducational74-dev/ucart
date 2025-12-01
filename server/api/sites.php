<?php
require_once ROOT . '\controllers\SitesController.php';
require_once ROOT . '\core\formats.php';
require_once __DIR__ . '/../models/Database.php';

$db = (new Database())->getConnection();

$controller = new SitesController($db);

$method = $_SERVER['REQUEST_METHOD'];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$segments = explode('/', trim($path, '/'));

// Remove empty segments
$segments = array_filter($segments);
$segments = array_values($segments);

switch ($method) {
    case 'GET':
        switch ($segments[0] ?? '') {
            case 'sites':
                switch ($segments[1] ?? '') {
                    case 'id':
                        return $controller->getSiteById($_GET['id'] ?? null);
                    case 'name':
                        return $controller->getSiteByName($_GET['name'] ?? null);
                    case 'stats':
                        return $controller->getSiteStats();
                    default:
                        return $controller->getSites();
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
            case 'sites':
                switch ($segments[1] ?? '') {
                    case 'bulk':
                        return $controller->addMultipleSites();
                    default:
                        return $controller->addSite();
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
            case 'sites':
                return $controller->updateSite();
            default:
                http_response_code(404);
                echo json_encode(["error" => "Invalid PUT route"]);
                break;
        }
        break;

    case 'DELETE':
        switch ($segments[0] ?? '') {
            case 'sites':
                switch ($segments[1] ?? '') {
                    case 'bulk':
                        return $controller->deleteMultipleSites();
                    default:
                        return $controller->deleteSite($_GET['id'] ?? null);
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