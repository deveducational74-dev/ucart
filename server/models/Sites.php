<?php

class Sites {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // ===== GET METHODS =====

    public function getAllSites($include_inactive = false) {
        try {
            $sql = "SELECT * FROM sites";
            // If you have an is_active field, add WHERE clause
            // if (!$include_inactive) {
            //     $sql .= " WHERE is_active = 1";
            // }
            $sql .= " ORDER BY site_name";

            $result = $this->db->query($sql);
            if (!$result) {
                throw new Exception("Query failed: " . $this->db->error);
            }

            $sites = [];
            while ($row = $result->fetch_assoc()) {
                $sites[] = $row;
            }

            return [
                "success" => true,
                "sites" => $sites,
                "total_count" => count($sites)
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function getSiteById($site_id) {
        try {
            $sql = "SELECT * FROM sites WHERE site_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $site_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $site = $result->fetch_assoc();

            if (!$site) {
                return [
                    "success" => false,
                    "error" => "Site not found"
                ];
            }

            // Get site statistics
            $site['product_count'] = $this->getProductCountBySite($site_id);
            $site['active_product_count'] = $this->getActiveProductCountBySite($site_id);

            return [
                "success" => true,
                "site" => $site
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function getSiteByName($site_name) {
        try {
            $sql = "SELECT * FROM sites WHERE site_name = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("s", $site_name);
            $stmt->execute();
            $result = $stmt->get_result();
            $site = $result->fetch_assoc();

            if (!$site) {
                return [
                    "success" => false,
                    "error" => "Site not found"
                ];
            }

            return [
                "success" => true,
                "site" => $site
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== POST METHODS =====

    public function addSite($data) {
        try {
            $site_name = $data['site_name'];

            // Check if site already exists
            if ($this->siteExists($site_name)) {
                throw new Exception("Site with this name already exists");
            }

            $sql = "INSERT INTO sites (site_name) VALUES (?)";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("s", $site_name);
            $stmt->execute();

            $site_id = $this->db->insert_id;

            return [
                "success" => true,
                "site_id" => $site_id,
                "site_name" => $site_name,
                "message" => "Site created successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function addMultipleSites($sites) {
        try {
            if (empty($sites)) {
                throw new Exception("No sites provided");
            }

            $results = [];
            $success_count = 0;
            $error_count = 0;

            foreach ($sites as $site_data) {
                $result = $this->addSite($site_data);
                $results[] = $result;
                
                if ($result['success']) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }

            return [
                "success" => $error_count === 0,
                "message" => "Multiple sites creation completed: $success_count successful, $error_count failed",
                "results" => $results,
                "success_count" => $success_count,
                "error_count" => $error_count
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== PUT METHODS =====

    public function updateSite($site_id, $data) {
        try {
            $fields = [];
            $params = [];
            $types = '';

            // Build dynamic update query
            $updatableFields = [
                'site_name' => 's'
            ];

            foreach ($updatableFields as $field => $type) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                    $types .= $type;
                }
            }

            if (empty($fields)) {
                throw new Exception("No fields to update");
            }

            $params[] = $site_id;
            $types .= 'i';

            // Check if update would create a duplicate
            if (isset($data['site_name'])) {
                if ($this->siteExists($data['site_name'], $site_id)) {
                    throw new Exception("Site with this name already exists");
                }
            }

            $sql = "UPDATE sites SET " . implode(', ', $fields) . " WHERE site_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("Site not found or no changes made");
            }

            return [
                "success" => true,
                "site_id" => $site_id,
                "message" => "Site updated successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== DELETE METHODS =====

    public function deleteSite($site_id) {
        try {
            // Check if site has products
            $product_count = $this->getProductCountBySite($site_id);
            if ($product_count > 0) {
                throw new Exception("Cannot delete site: It contains $product_count products. Move or delete products first.");
            }

            $sql = "DELETE FROM sites WHERE site_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $site_id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("Site not found");
            }

            return [
                "success" => true,
                "site_id" => $site_id,
                "message" => "Site deleted successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function deleteMultipleSites($site_ids) {
        try {
            if (empty($site_ids)) {
                throw new Exception("No site IDs provided");
            }

            $results = [];
            $success_count = 0;
            $error_count = 0;

            foreach ($site_ids as $id) {
                $result = $this->deleteSite($id);
                $results[$id] = $result;
                
                if ($result['success']) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }

            return [
                "success" => $error_count === 0,
                "message" => "Multiple sites deletion completed: $success_count successful, $error_count failed",
                "results" => $results,
                "success_count" => $success_count,
                "error_count" => $error_count,
                "site_ids" => $site_ids
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== HELPER METHODS =====

    private function siteExists($site_name, $exclude_site_id = null) {
        try {
            $sql = "SELECT COUNT(*) as count FROM sites WHERE site_name = ?";
            
            if ($exclude_site_id) {
                $sql .= " AND site_id != ?";
            }

            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            if ($exclude_site_id) {
                $stmt->bind_param("si", $site_name, $exclude_site_id);
            } else {
                $stmt->bind_param("s", $site_name);
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'] > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    private function getProductCountBySite($site_id) {
        try {
            $sql = "SELECT COUNT(*) as count FROM products WHERE site_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $site_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    private function getActiveProductCountBySite($site_id) {
        try {
            $sql = "SELECT COUNT(*) as count FROM products WHERE site_id = ? AND is_active = 1";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $site_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getSiteStats() {
        try {
            $sql = "
                SELECT 
                    s.site_id,
                    s.site_name,
                    COUNT(p.product_id) as product_count,
                    COUNT(CASE WHEN p.is_active = 1 THEN 1 END) as active_product_count,
                    COALESCE(AVG(p.product_ratings), 0) as avg_rating
                FROM sites s
                LEFT JOIN products p ON s.site_id = p.site_id
                GROUP BY s.site_id, s.site_name
                ORDER BY product_count DESC
            ";

            $result = $this->db->query($sql);
            if (!$result) {
                throw new Exception("Query failed: " . $this->db->error);
            }

            $stats = [];
            while ($row = $result->fetch_assoc()) {
                $stats[] = $row;
            }

            return [
                "success" => true,
                "stats" => $stats
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function getOrCreateSite($site_name) {
        try {
            // Try to get existing site
            $existing = $this->getSiteByName($site_name);
            if ($existing['success']) {
                return $existing['site']['site_id'];
            }

            // Create new site
            $new_site = $this->addSite(['site_name' => $site_name]);
            if ($new_site['success']) {
                return $new_site['site_id'];
            }

            throw new Exception("Failed to get or create site: " . ($new_site['error'] ?? 'Unknown error'));

        } catch (Exception $e) {
            throw new Exception("Error in getOrCreateSite: " . $e->getMessage());
        }
    }
}

?>