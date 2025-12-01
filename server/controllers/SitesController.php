<?php

require_once ROOT . '/models/Sites.php';
require_once ROOT . '/core/utils.php';

class SitesController {
    private $conn;

    // ----- INIT -----
    public function __construct($db) {
        $this->conn = new Sites($db);
    }

    // ----- GET FUNCTIONS -----
    public function getSites() {
        $include_inactive = isset($_GET['include_inactive']) && $_GET['include_inactive'] === 'true';
        $result = $this->conn->getAllSites($include_inactive);
        
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function getSiteById($site_id) {
        $site_id = filter_var($site_id, FILTER_SANITIZE_NUMBER_INT);

        if (!is_numeric($site_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid site ID"]);
            return;
        }

        $result = $this->conn->getSiteById($site_id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function getSiteByName($site_name) {
        $site_name = filter_var($site_name, FILTER_SANITIZE_STRING);

        if (empty($site_name)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid site name"]);
            return;
        }

        $result = $this->conn->getSiteByName($site_name);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function getSiteStats() {
        $result = $this->conn->getSiteStats();
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- POST FUNCTIONS -----
    public function addSite() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        // Validate required fields
        if (empty($input['site_name'])) {
            http_response_code(400);
            echo json_encode(["error" => "Site name is required"]);
            return;
        }

        // Sanitize data
        $clean_data = [
            'site_name' => cleanText($input['site_name'])
        ];

        $result = $this->conn->addSite($clean_data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function addMultipleSites() {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!$input || !isset($input['sites']) || !is_array($input['sites'])) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid sites array."]);
            return;
        }

        // Sanitize each site
        $clean_sites = [];
        foreach ($input['sites'] as $site) {
            if (empty($site['site_name'])) {
                continue; // Skip invalid sites
            }

            $clean_sites[] = [
                'site_name' => cleanText($site['site_name'])
            ];
        }

        if (empty($clean_sites)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid sites provided"]);
            return;
        }

        $result = $this->conn->addMultipleSites($clean_sites);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- PUT FUNCTIONS -----
    public function updateSite() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !is_array($input)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid JSON body."]);
            return;
        }

        $site_id = $input['site_id'] ?? null;
        if (!$site_id) {
            http_response_code(400);
            echo json_encode(["error" => "Site ID is required"]);
            return;
        }

        // Remove site_id from update data
        unset($input['site_id']);
        
        // Sanitize update data
        $clean_data = [];
        if (isset($input['site_name'])) {
            $clean_data['site_name'] = cleanText($input['site_name']);
        }

        if (empty($clean_data)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid fields to update"]);
            return;
        }

        $result = $this->conn->updateSite($site_id, $clean_data);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    // ----- DELETE FUNCTIONS -----
    public function deleteSite($site_id) {
        $site_id = filter_var($site_id, FILTER_SANITIZE_NUMBER_INT);
        
        if (!is_numeric($site_id)) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid site ID"]);
            return;
        }

        $result = $this->conn->deleteSite($site_id);
        header('Content-Type: application/json');
        echo json_encode($result);
    }

    public function deleteMultipleSites() {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['site_ids']) || !is_array($input['site_ids'])) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid site IDs array"]);
            return;
        }

        // Validate all IDs are numeric
        $valid_ids = [];
        foreach ($input['site_ids'] as $id) {
            $clean_id = filter_var($id, FILTER_SANITIZE_NUMBER_INT);
            if (is_numeric($clean_id) && $clean_id > 0) {
                $valid_ids[] = $clean_id;
            }
        }

        if (empty($valid_ids)) {
            http_response_code(400);
            echo json_encode(["error" => "No valid site IDs provided"]);
            return;
        }

        $result = $this->conn->deleteMultipleSites($valid_ids);
        header('Content-Type: application/json');
        echo json_encode($result);
    }
}

?>