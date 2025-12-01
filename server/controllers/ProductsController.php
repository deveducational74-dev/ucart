<?php

require_once ROOT . '/models/Products.php';
require_once ROOT . '/core/utils.php';

class ProductsController {
    private $conn;
    private $pythonApiUrl = 'http://localhost:5000'; // Centralized config

    // ----- INIT -----
    public function __construct($db) {
        $this->conn = new Products($db);
    }

    // ----- GET FUNCTIONS -----
    public function listProducts() {
        echo $this->conn->getListProducts();
        return;
    }

    public function listByCategory($category_id) {
        $category_id = filter_var($category_id, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($category_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid category ID"]);
            return;
        }

        echo $this->conn->getListProductsByCategory($category_id);
        return;
    }

    public function listBySite($site_id) {
        $site_id = filter_var($site_id, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($site_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid site ID"]);
            return;
        }

        echo $this->conn->getListProductsBySite($site_id);
        return;
    }

    public function productBySlug($slug) {
        $slug = htmlspecialchars(strip_tags($slug));
        
        if (empty($slug)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid product slug"]);
            return;
        }

        echo $this->conn->getProductBySlug($slug);
        return;
    }
    
    public function productById($product_id) {
        $product_id = filter_var($product_id, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($product_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid product ID"]);
            return;
        }

        echo $this->conn->getProductById($product_id);
        return;
    }

    public function getBookmarks() {
        // Get user ID from session or request
        $user_id = $_SESSION['user_id'] ?? null;
        
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(["error" => "User not authenticated"]);
            return;
        }

        echo $this->conn->getUserBookmarks($user_id);
        return;
    }

    // ----- POST FUNCTIONS  -----
    public function addProduct($input = null) {
        if ($input === null) {
            $input = json_decode(file_get_contents('php://input'), true);
        }

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $input = cleanJson($input);

        // Generate tags via Python API using internal method
        $tags = $this->generateTagsInternal([
            "title" => $input['product_name'],
            "description" => $input['product_description']
        ]);

        // If tag generation fails, use empty array
        if (!$tags) {
            $tags = [];
        }

        $input['tags'] = $tags;
        $input['slug'] = createSlug($input['product_name']);

        $result = $this->conn->addProduct($input);

        return $result;
    }

    public function addProductBulk() {
        set_time_limit(1500);
        if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(["error" => "No valid CSV file uploaded."]);
            return;
        }

        try {
            $tmpPath = $_FILES['csv']['tmp_name'];
            $products = csvToJson($tmpPath);

            // Prepare batch tagging request
            $batchTagRequest = [];
            foreach ($products as $index => $product) {
                $batchTagRequest[] = [
                    'id' => $index,
                    'title' => $product['product_name'],
                    'description' => $product['product_description']
                ];
            }

            // Get all tags in one batch request
            $batchTags = $this->generateTagsBatch($batchTagRequest);

            // Process each product with its tags
            $results = [];
            foreach ($products as $index => $product) {
                // Find matching tags for this product
                $productTags = [];
                foreach ($batchTags as $tagResult) {
                    if ($tagResult['id'] === $index) {
                        $productTags = $tagResult['tags'] ?? [];
                        break;
                    }
                }

                $product['tags'] = $productTags;
                $product['slug'] = createSlug($product['product_name']);
                
                $results[] = $this->conn->addProduct($product);
            }

            header('Content-Type: application/json');
            echo json_encode([
                "success" => true,
                "inserted" => count($results),
                "results" => $results
            ]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["error" => $e->getMessage()]);
        }
    }

    function addVariant() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $input = cleanVariantData($input);

        $result = $this->conn->addVariant($input);

        header('Content-Type: application/json');
        echo json_encode($result);
    }

    function addImage() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $input = cleanImageData($input);

        $result = $this->conn->addImage($input);

        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function bookmark() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        // Optional: get logged-in user id from session if not passed in payload
        if (empty($input['user_id']) && !empty($_SESSION['user_id'])) {
            $input['user_id'] = $_SESSION['user_id'];
        }

        $result = $this->conn->addBookmark($input);

        header('Content-Type: application/json');
        echo json_encode($result);
    }


    // ----- PUT FUNCTIONS -----
    public function updateProduct() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $product_id = $input['product_id'] ?? null;
        if (!$product_id) {
            http_response_code(400);
            echo json_encode(["error" => "Product ID is required"]);
            return;
        }

        // Remove product_id from update data
        unset($input['product_id']);
        
        $result = $this->conn->updateProduct($product_id, $input);

        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function updateVariant() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $variant_id = $input['variant_id'] ?? null;
        if (!$variant_id) {
            http_response_code(400);
            echo json_encode(["error" => "Variant ID is required"]);
            return;
        }

        // Remove variant_id from update data
        unset($input['variant_id']);
        
        $result = $this->conn->updateVariant($variant_id, $input);

        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- DELETE FUNCTIONS -----
    public function deleteProduct($id) {
        $id = filter_var($id, FILTER_SANITIZE_NUMBER_INT);
        
        if (!is_numeric($id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid product ID"]);
            return;
        }

        $result = $this->conn->deleteProductById($id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function deleteVariant($id) {
        $id = filter_var($id, FILTER_SANITIZE_NUMBER_INT);
        
        if (!is_numeric($id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid variant ID"]);
            return;
        }

        $result = $this->conn->deleteVariantById($id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function deleteImage() {
        header('Content-Type: application/json');

        $idParam = $_GET['id'] ?? null;
        $input = json_decode(file_get_contents('php://input'), true);

        if ($idParam) {
            $id = cleanId($idParam);
            if (!$id) {
                http_response_code(400);
                echo json_encode(["error" => "Invalid image ID"]);
                return;
            }

            $result = $this->conn->deleteImageById($id);
            echo json_encode($result);
            return;
        }

        if (!empty($input['ids']) && is_array($input['ids'])) {
            $ids = array_map('cleanId', $input['ids']);
            $ids = array_filter($ids);

            if (empty($ids)) {
                http_response_code(400);
                echo json_encode(["error" => "No valid IDs provided"]);
                return;
            }

            $results = [];
            foreach ($ids as $id) {
                $results[] = $this->conn->deleteImageById($id);
            }

            echo json_encode([
                "success" => true,
                "deleted_ids" => $ids,
                "results" => $results
            ]);
            return;
        }

        http_response_code(400);
        echo json_encode(["error" => "No valid image ID(s) provided"]);
    }

    public function deleteBookmark() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        // Optional: get logged-in user id from session if not passed in payload
        if (empty($input['user_id']) && !empty($_SESSION['user_id'])) {
            $input['user_id'] = $_SESSION['user_id'];
        }

        $result = $this->conn->deleteBookmark($input);

        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- SEARCH FUNCTION -----
    function searchProducts($query) {
        if (empty($query)) {
            http_response_code(400);
            echo json_encode(["error" => "Missing search parameter"]);
            return;
        }

        // Use Python API via curl
        $params = http_build_query($_GET); // Forward all query params
        $url = "{$this->pythonApiUrl}/search?" . $params;
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPGET, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            http_response_code(500);
            echo json_encode(["error" => "Failed to connect to search service"]);
            return;
        }

        http_response_code($httpCode);
        header('Content-Type: application/json');
        echo $response;
    }

    // ----- PRIVATE HELPER METHODS -----

    /**
     * Generate tags for a single product (internal use)
     * Returns array of tags or empty array on failure
     */
    private function generateTagsInternal($data) {
        $ch = curl_init("{$this->pythonApiUrl}/tag");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 30 second timeout for tag generation
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            error_log("Tag generation failed for: " . $data['title']);
            return [];
        }

        $result = json_decode($response, true);
        
        // Handle both old format (array) and new format (object with 'tags' key)
        if (json_last_error() === JSON_ERROR_NONE) {
            if (isset($result['tags']) && is_array($result['tags'])) {
                return $result['tags'];
            } elseif (is_array($result)) {
                return $result;
            }
        }

        return [];
    }

    /**
     * Generate tags for multiple products in batch
     * Returns array of results with id and tags
     */
    private function generateTagsBatch($products) {
        $ch = curl_init("{$this->pythonApiUrl}/tag/batch");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['products' => $products]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 300); // 5 minute timeout for batch
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            error_log("Batch tag generation failed");
            // Return empty tags for all products
            return array_map(function($p) {
                return ['id' => $p['id'], 'tags' => []];
            }, $products);
        }

        $result = json_decode($response, true);
        
        if (json_last_error() === JSON_ERROR_NONE && isset($result['products'])) {
            return $result['products'];
        }

        // Fallback: return empty tags
        return array_map(function($p) {
            return ['id' => $p['id'], 'tags' => []];
        }, $products);
    }
}

?>