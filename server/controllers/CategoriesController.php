<?php

require_once ROOT . '/models/Categories.php';
require_once ROOT . '/core/utils.php';

class CategoriesController {
    private $conn;

    // ----- INIT -----
    public function __construct($db) {
        $this->conn = new Categories($db);
    }

    // ----- GET FUNCTIONS -----
    public function getCategories() {
        $include_inactive = isset($_GET['include_inactive']) && $_GET['include_inactive'] === 'true';
        $result = $this->conn->getAllCategories($include_inactive);
        
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function getCategoryById($category_id) {
        $category_id = filter_var($category_id, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($category_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid category ID"]);
            return;
        }

        $result = $this->conn->getCategoryById($category_id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function getCategoriesByParent($parent_id = null) {
        if ($parent_id) {
            $parent_id = filter_var($parent_id, FILTER_SANITIZE_NUMBER_INT);
            if (!is_numeric($parent_id)) {
                http_response_code(400);
                echo json_encode(["error" => "Invalid parent category ID"]);
                return;
            }
        }

        $result = $this->conn->getCategoriesByParent($parent_id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function getCategoryStats() {
        $result = $this->conn->getCategoryStats();
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- POST FUNCTIONS -----
    public function addCategory() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        // Validate required fields
        if (empty($input['category_name'])) {
            http_response_code(400);
            echo json_encode(["error" => "Category name is required"]);
            return;
        }

        // Sanitize data
        $clean_data = [
            'category_name' => cleanText($input['category_name']),
            'category_description' => cleanText($input['category_description'] ?? ''),
            'parent_id' => isset($input['parent_id']) ? filter_var($input['parent_id'], FILTER_SANITIZE_NUMBER_INT) : null
        ];

        $result = $this->conn->addCategory($clean_data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function addMultipleCategories() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !isset($input['categories']) || !is_array($input['categories'])) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid categories array."]);
            return;
        }

        // Sanitize each category
        $clean_categories = [];
        foreach ($input['categories'] as $category) {
            if (empty($category['category_name'])) {
                continue; // Skip invalid categories
            }

            $clean_categories[] = [
                'category_name' => cleanText($category['category_name']),
                'category_description' => cleanText($category['category_description'] ?? ''),
                'parent_id' => isset($category['parent_id']) ? filter_var($category['parent_id'], FILTER_SANITIZE_NUMBER_INT) : null
            ];
        }

        if (empty($clean_categories)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid categories provided"]);
            return;
        }

        $result = $this->conn->addMultipleCategories($clean_categories);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- PUT FUNCTIONS -----
    public function updateCategory() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $category_id = $input['category_id'] ?? null;
        if (!$category_id) {
            http_response_code(400);
            echo json_encode(["error" => "Category ID is required"]);
            return;
        }

        // Remove category_id from update data
        unset($input['category_id']);
        
        // Sanitize update data
        $clean_data = [];
        if (isset($input['category_name'])) {
            $clean_data['category_name'] = cleanText($input['category_name']);
        }
        if (isset($input['category_description'])) {
            $clean_data['category_description'] = cleanText($input['category_description']);
        }
        if (isset($input['parent_id'])) {
            $clean_data['parent_id'] = filter_var($input['parent_id'], FILTER_SANITIZE_NUMBER_INT);
        }

        if (empty($clean_data)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid fields to update"]);
            return;
        }

        $result = $this->conn->updateCategory($category_id, $clean_data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- DELETE FUNCTIONS -----
    public function deleteCategory($category_id) {
        $category_id = filter_var($category_id, FILTER_SANITIZE_NUMBER_INT);
        
        if (!is_numeric($category_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid category ID"]);
            return;
        }

        $result = $this->conn->deleteCategory($category_id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function deleteMultipleCategories() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['category_ids']) || !is_array($input['category_ids'])) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid category IDs array"]);
            return;
        }

        // Validate all IDs are numeric
        $valid_ids = [];
        foreach ($input['category_ids'] as $id) {
            $clean_id = filter_var($id, FILTER_SANITIZE_NUMBER_INT);
            if (is_numeric($clean_id) && $clean_id > 0) {
                $valid_ids[] = $clean_id;
            }
        }

        if (empty($valid_ids)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid category IDs provided"]);
            return;
        }

        $result = $this->conn->deleteMultipleCategories($valid_ids);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
}

?>