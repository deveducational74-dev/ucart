<?php

class Categories {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // ===== GET METHODS =====

    public function getAllCategories() {
        try {
            $sql = "SELECT * FROM categories";

            $sql .= " ORDER BY parent_id, category_name";

            $result = $this->db->query($sql);
            if (!$result) {
                throw new Exception("Query failed: " . $this->db->error);
            }

            $categories = [];
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }

            // Build hierarchical structure
            $hierarchical_categories = $this->buildCategoryTree($categories);

            return [
                "success" => true,
                "categories" => $hierarchical_categories,
                "flat_categories" => $categories,
                "total_count" => count($categories)
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function getCategoryById($category_id) {
        try {
            $sql = "SELECT * FROM categories WHERE category_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $category = $result->fetch_assoc();

            if (!$category) {
                return [
                    "success" => false,
                    "error" => "Category not found"
                ];
            }

            // Get parent category info if exists
            if ($category['parent_id']) {
                $parent = $this->getCategoryById($category['parent_id']);
                if ($parent['success']) {
                    $category['parent_category'] = $parent['category'];
                }
            }

            // Get child categories
            $category['child_categories'] = $this->getChildCategories($category_id);

            return [
                "success" => true,
                "category" => $category
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function getCategoriesByParent($parent_id = null) {
        try {
            $sql = "SELECT * FROM categories WHERE parent_id " . ($parent_id ? "= ?" : "IS NULL") . " ORDER BY category_name";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            if ($parent_id) {
                $stmt->bind_param("i", $parent_id);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            
            $categories = [];
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row;
            }

            return [
                "success" => true,
                "categories" => $categories,
                "parent_id" => $parent_id
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== POST METHODS =====

    public function addCategory($data) {
        try {
            $category_name = $data['category_name'];
            $category_description = $data['category_description'] ?? null;
            $parent_id = $data['parent_id'] ?? null;

            // Check if category already exists
            if ($this->categoryExists($category_name, $parent_id)) {
                throw new Exception("Category with this name already exists under the same parent");
            }

            $sql = "INSERT INTO categories (category_name, category_description, parent_id) VALUES (?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("ssi", $category_name, $category_description, $parent_id);
            $stmt->execute();

            $category_id = $this->db->insert_id;

            return [
                "success" => true,
                "category_id" => $category_id,
                "category_name" => $category_name,
                "message" => "Category created successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function addMultipleCategories($categories) {
        try {
            if (empty($categories)) {
                throw new Exception("No categories provided");
            }

            $results = [];
            $success_count = 0;
            $error_count = 0;

            foreach ($categories as $category_data) {
                $result = $this->addCategory($category_data);
                $results[] = $result;
                
                if ($result['success']) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }

            return [
                "success" => $error_count === 0,
                "message" => "Multiple categories creation completed: $success_count successful, $error_count failed",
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

    public function updateCategory($category_id, $data) {
        try {
            $fields = [];
            $params = [];
            $types = '';

            // Build dynamic update query
            $updatableFields = [
                'category_name' => 's',
                'category_description' => 's',
                'parent_id' => 'i'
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

            $params[] = $category_id;
            $types .= 'i';

            // Check if update would create a duplicate
            if (isset($data['category_name']) && isset($data['parent_id'])) {
                if ($this->categoryExists($data['category_name'], $data['parent_id'], $category_id)) {
                    throw new Exception("Category with this name already exists under the same parent");
                }
            }

            $sql = "UPDATE categories SET " . implode(', ', $fields) . " WHERE category_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("Category not found or no changes made");
            }

            return [
                "success" => true,
                "category_id" => $category_id,
                "message" => "Category updated successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== DELETE METHODS =====

    public function deleteCategory($category_id) {
        try {
            // Check if category has products
            $product_count = $this->getProductCountInCategory($category_id);
            if ($product_count > 0) {
                throw new Exception("Cannot delete category: It contains $product_count products. Move or delete products first.");
            }

            // Check if category has subcategories
            $subcategory_count = $this->getSubcategoryCount($category_id);
            if ($subcategory_count > 0) {
                throw new Exception("Cannot delete category: It contains $subcategory_count subcategories. Delete subcategories first.");
            }

            $sql = "DELETE FROM categories WHERE category_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $category_id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                throw new Exception("Category not found");
            }

            return [
                "success" => true,
                "category_id" => $category_id,
                "message" => "Category deleted successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function deleteMultipleCategories($category_ids) {
        try {
            if (empty($category_ids)) {
                throw new Exception("No category IDs provided");
            }

            $results = [];
            $success_count = 0;
            $error_count = 0;

            foreach ($category_ids as $id) {
                $result = $this->deleteCategory($id);
                $results[$id] = $result;
                
                if ($result['success']) {
                    $success_count++;
                } else {
                    $error_count++;
                }
            }

            return [
                "success" => $error_count === 0,
                "message" => "Multiple categories deletion completed: $success_count successful, $error_count failed",
                "results" => $results,
                "success_count" => $success_count,
                "error_count" => $error_count,
                "category_ids" => $category_ids
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== HELPER METHODS =====

    private function buildCategoryTree($categories, $parent_id = null) {
        $branch = [];

        foreach ($categories as $category) {
            if ($category['parent_id'] == $parent_id) {
                $children = $this->buildCategoryTree($categories, $category['category_id']);
                if ($children) {
                    $category['children'] = $children;
                }
                $branch[] = $category;
            }
        }

        return $branch;
    }

    private function getChildCategories($parent_id) {
        try {
            $sql = "SELECT * FROM categories WHERE parent_id = ? ORDER BY category_name";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $parent_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $children = [];
            while ($row = $result->fetch_assoc()) {
                $children[] = $row;
            }
            return $children;
        } catch (Exception $e) {
            return [];
        }
    }

    private function categoryExists($category_name, $parent_id, $exclude_category_id = null) {
        try {
            $sql = "SELECT COUNT(*) as count FROM categories WHERE category_name = ? AND parent_id ";
            $sql .= $parent_id ? "= ?" : "IS NULL";
            
            if ($exclude_category_id) {
                $sql .= " AND category_id != ?";
            }

            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            if ($parent_id && $exclude_category_id) {
                $stmt->bind_param("sii", $category_name, $parent_id, $exclude_category_id);
            } elseif ($parent_id) {
                $stmt->bind_param("si", $category_name, $parent_id);
            } elseif ($exclude_category_id) {
                $stmt->bind_param("si", $category_name, $exclude_category_id);
            } else {
                $stmt->bind_param("s", $category_name);
            }

            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'] > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    private function getProductCountInCategory($category_id) {
        try {
            $sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    private function getSubcategoryCount($category_id) {
        try {
            $sql = "SELECT COUNT(*) as count FROM categories WHERE parent_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'];
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getCategoryStats() {
        try {
            $sql = "
                SELECT 
                    c.category_id,
                    c.category_name,
                    COUNT(p.product_id) as product_count,
                    COALESCE(SUM(v.variant_stock), 0) as total_stock
                FROM categories c
                LEFT JOIN products p ON c.category_id = p.category_id AND p.is_active = 1
                LEFT JOIN variants v ON p.product_id = v.product_id AND v.is_active = 1
                GROUP BY c.category_id, c.category_name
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
}

?>