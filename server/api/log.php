<?php
require_once ROOT . '\controllers\LogController.php';
require_once ROOT . '\core\formats.php';
require_once __DIR__ . '/../models/Database.php';

$db = (new Database())->getConnection();

$controller = new LogController($db);

$method = $_SERVER['REQUEST_METHOD'];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = substr($path, strlen('/log')); // remove /log
$segments = explode('/', trim($path, '/'));

switch ($method) {
    case 'GET':
        if (isset($segments[1]) && $segments[0] === 'log') {
            switch ($segments[1]) {
                case 'activity':
                    return $controller->getUserActivity($_GET['id'] ?? null);
                    break;

                default:
                    http_response_code(404);
                    echo json_encode(["error" => "Invalid sub-route"]);
                    break;
            }
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Invalid POST route"]);
        }
        break;
    
    case 'POST':
        switch ($segments[0] ?? '') {
            case 'view': return $controller->logView();
            case 'click': return $controller->logClick();
            case 'search': return $controller->logSearch();
            default:
                http_response_code(404);
                echo json_encode(["error" => "Invalid POST route"]);
        }
        break;
    
    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}
?>