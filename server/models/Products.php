<?php

class Products {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // ===== GET METHODS =====
    
    public function getListProducts() {
        try {
            header('Content-Type: application/json; charset=utf-8');

            $sql = "
                SELECT 
                    p.*, 
                    v.variant_price AS price,
                    s.site_name,
                    COALESCE(
                        (SELECT i.image_url 
                        FROM images i 
                        WHERE i.product_id = p.product_id 
                            OR i.variant_id IN (
                                SELECT v2.variant_id 
                                FROM variants v2 
                                WHERE v2.product_id = p.product_id
                            )
                        LIMIT 1),
                        NULL
                    ) AS image_url
                FROM products p
                LEFT JOIN variants v 
                    ON v.product_id = p.product_id AND v.is_base = 1
                LEFT JOIN sites s
                    ON s.site_id = p.site_id
            ";

            $result = $this->db->query($sql);
            if (!$result) {
                throw new Exception("Query failed: " . $this->db->error);
            }

            $res = [];
            while ($row = $result->fetch_assoc()) {
                $res[] = $row;
            }

            return json_encode($res, JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return json_encode(["error" => $e->getMessage()]);
        }
    }

    public function getListProductsByCategory($category_id) {
        try {
            header('Content-Type: application/json; charset=utf-8');

            $sql = "
                SELECT 
                    p.*, 
                    COALESCE(
                        (SELECT i.image_url 
                        FROM images i 
                        WHERE i.product_id = p.product_id 
                            OR i.variant_id IN (
                                SELECT v.variant_id 
                                FROM variants v 
                                WHERE v.product_id = p.product_id
                            )
                        LIMIT 1),
                        NULL
                    ) AS image_url
                FROM products p
                WHERE p.category_id = ?
            ";

            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $res = [];
            while ($row = $result->fetch_assoc()) {
                $res[] = $row;
            }

            return json_encode($res, JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return json_encode(["error" => $e->getMessage()]);
        }
    }

    public function getListProductsBySite($site_id) {
        try {
            header('Content-Type: application/json; charset=utf-8');

            $sql = "
                SELECT 
                    p.*, 
                    COALESCE(
                        (SELECT i.image_url 
                        FROM images i 
                        WHERE i.product_id = p.product_id 
                            OR i.variant_id IN (
                                SELECT v.variant_id 
                                FROM variants v 
                                WHERE v.product_id = p.product_id
                            )
                        LIMIT 1),
                        NULL
                    ) AS image_url
                FROM products p
                WHERE p.site_id = ?
            ";

            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $site_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $res = [];
            while ($row = $result->fetch_assoc()) {
                $res[] = $row;
            }

            return json_encode($res, JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return json_encode(["error" => $e->getMessage()]);
        }
    }

    public function getProductBySlug($slug) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM products WHERE slug = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("s", $slug);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();

            if (!$product) {
                return json_encode(["error" => "Product not found"]);
            }

            $product_id = $product['product_id'];

            // Get variants
            $variants = $this->getProductVariants($product_id);
            // Get images
            $images = $this->getProductImages($product_id);
            // Get tags
            $tags = $this->getProductTags($product_id);

            $product['variants'] = $variants;
            $product['images'] = $images;
            $product['tags'] = $tags;

            return json_encode($product, JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return json_encode(["error" => $e->getMessage()]);
        }
    }

    public function getProductById($product_id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM products WHERE product_id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $product = $result->fetch_assoc();

            if (!$product) {
                return json_encode(["error" => "Product not found"]);
            }

            // Get variants
            $variants = $this->getProductVariants($product_id);
            // Get images
            $images = $this->getProductImages($product_id);
            // Get tags
            $tags = $this->getProductTags($product_id);

            $product['variants'] = $variants;
            $product['images'] = $images;
            $product['tags'] = $tags;

            return json_encode($product, JSON_PRETTY_PRINT);
        } catch (Exception $e) {
            return json_encode(["error" => $e->getMessage()]);
        }
    }

    public function getUserBookmarks($user_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT p.product_id 
                FROM bookmarks b 
                JOIN products p ON b.product_id = p.product_id 
                WHERE b.user_id = ?
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $bookmarks = [];
            while ($row = $result->fetch_assoc()) {
                $bookmarks[] = (int)$row['product_id'];
            }

            return json_encode([
                "status" => "success",
                "bookmarks" => $bookmarks
            ], JSON_PRETTY_PRINT);

        } catch (Exception $e) {
            return json_encode([
                "status" => "failed",
                "error" => $e->getMessage()
            ]);
        }
    }

    // ===== POST METHODS =====

    public function addProduct($data) {
        try {
            $product_name        = $data['product_name'];
            $product_description = $data['product_description'];
            $product_ratings     = floatval($data['product_ratings'] ?? 0);
            $original_link       = $data['original_link'];
            $affiliate_link      = $data['affiliate_link'] ?? null;
            $seller              = $data['seller'] ?? null;
            $site_name           = $data['site_name'];
            $category_name       = $data['category_name'];
            $slug                = $data['slug'];

            $slug = $this->generateUniqueSlug($slug);

            // lookups
            $site_id     = $this->getOrCreate('sites', 'site_name', $site_name, 'site_id');
            $category_id = $this->getOrCreate('categories', 'category_name', $category_name, 'category_id');

            $stmt = $this->db->prepare("
                INSERT INTO products 
                    (product_name, product_description, product_ratings, original_link, affiliate_link, seller, slug, site_id, category_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param(
                "ssdssssii", 
                $product_name,
                $product_description,
                $product_ratings,
                $original_link,
                $affiliate_link,
                $seller,
                $slug,
                $site_id,
                $category_id
            );
            $stmt->execute();

            $product_id = $this->db->insert_id;

            // variants
            if (!empty($data['variants'])) {
                foreach ($data['variants'] as $index => $variant) {
                    $this->addVariantInternal($variant, $product_id, $index);
                }
            }

            // tags
            if (!empty($data['tags'])) {
                foreach ($data['tags'] as $tag) {
                    $this->addProductTag($tag, $product_id);
                }
            }

            // images
            if (!empty($data['images'])) {
                foreach ($data['images'] as $index => $img) {
                    $this->addImageInternal($img, $product_id, null, $index);
                }
            }

            return [
                "success" => true,
                "product_id" => $product_id,
                "product_name" => $product_name
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function addVariant($data) {
        try {
            $variant_name  = $data['variant_name'];
            $variant_price = floatval($data['variant_price']);
            $variant_stock = intval($data['variant_stock'] ?? 0);
            $is_base       = intval($data['is_base'] ?? 0);
            $product_id    = intval($data['product_id']);

            $stmt = $this->db->prepare("
                INSERT INTO variants (variant_name, variant_price, variant_stock, is_base, product_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param(
                "sdiii", 
                $variant_name,
                $variant_price,
                $variant_stock,
                $is_base,
                $product_id
            );
            $stmt->execute();

            $variant_id = $this->db->insert_id;

            return [
                "success" => true,
                "variant_id" => $variant_id,
                "variant_name" => $variant_name
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function addImage($data) {
        try {
            $image_url   = $data['image_url'];
            $product_id  = isset($data['product_id']) ? intval($data['product_id']) : null;
            $variant_id  = isset($data['variant_id']) ? intval($data['variant_id']) : null;
            $is_primary  = intval($data['is_primary'] ?? 0);

            $stmt = $this->db->prepare("
                INSERT INTO images (image_url, is_primary, product_id, variant_id)
                VALUES (?, ?, ?, ?)
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param(
                "siii", 
                $image_url,
                $is_primary,
                $product_id,
                $variant_id
            );
            $stmt->execute();

            $image_id = $this->db->insert_id;

            return [
                "success" => true,
                "image_id" => $image_id,
                "image_url" => $image_url
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function addBookmark($data) {
        if (empty($data['user_id']) || empty($data['product_id'])) {
            return ['status' => 'failed', 'message' => 'Missing user_id or product_id'];
        }

        $user_id = $data['user_id'];
        $product_id = $data['product_id'];

        // Check if already bookmarked
        $stmt = $this->db->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND product_id = ?");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->close();
            return ['status' => 'failed', 'message' => 'Product already bookmarked'];
        }
        $stmt->close();

        // Insert new bookmark
        $stmt = $this->db->prepare("INSERT INTO bookmarks (user_id, product_id, created_at) VALUES (?, ?, NOW())");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->close();

        return ['status' => 'success', 'message' => 'Product bookmarked'];
    }


    // ===== PUT METHODS =====

    public function updateProduct($product_id, $data) {
        try {
            $fields = [];
            $params = [];
            $types = '';

            // Build dynamic update query
            $updatableFields = [
                'product_name' => 's',
                'product_description' => 's',
                'product_ratings' => 'd',
                'original_link' => 's',
                'affiliate_link' => 's',
                'seller' => 's',
                'slug' => 's',
                'site_id' => 'i',
                'category_id' => 'i',
                'is_active' => 'i'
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

            $params[] = $product_id;
            $types .= 'i';

            $sql = "UPDATE products SET " . implode(', ', $fields) . " WHERE product_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();

            return [
                "success" => true,
                "product_id" => $product_id,
                "message" => "Product updated successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function updateVariant($variant_id, $data) {
        try {
            $fields = [];
            $params = [];
            $types = '';

            // Build dynamic update query
            $updatableFields = [
                'variant_name' => 's',
                'variant_price' => 'd',
                'variant_stock' => 'i',
                'is_base' => 'i',
                'is_active' => 'i'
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

            $params[] = $variant_id;
            $types .= 'i';

            $sql = "UPDATE variants SET " . implode(', ', $fields) . " WHERE variant_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param($types, ...$params);
            $stmt->execute();

            return [
                "success" => true,
                "variant_id" => $variant_id,
                "message" => "Variant updated successfully"
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    // ===== DELETE METHODS =====

    public function deleteProductById($id) {
        try {
            $sql = "DELETE FROM products WHERE product_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $id);
            $stmt->execute();

            return [
                "success" => true,
                "message" => "Product deleted successfully",
                "product_id" => $id
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function deleteVariantById($id) {
        try {
            $sql = "DELETE FROM variants WHERE variant_id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $id);
            $stmt->execute();

            return [
                "success" => true,
                "message" => "Variant deleted successfully",
                "variant_id" => $id,
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }
    
    public function deleteImageById($id) {
        try {
            $sql = "DELETE FROM images WHERE image_id = ?";
            $stmt = $this->db->prepare($sql);
            
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                // No rows deleted — means ID not found
                return [
                    "success" => false,
                    "message" => "Image not found",
                    "image_id" => $id
                ];
            }

            return [
                "success" => true,
                "message" => "Image deleted successfully",
                "image_id" => $id
            ];

        } catch (Exception $e) {
            return [
                "success" => false,
                "error" => $e->getMessage()
            ];
        }
    }

    public function deleteBookmark($data) {
        if (empty($data['user_id']) || empty($data['product_id'])) {
            return ['status' => 'failed', 'message' => 'Missing user_id or product_id'];
        }

        $user_id = $data['user_id'];
        $product_id = $data['product_id'];

        try {
            $stmt = $this->db->prepare("DELETE FROM bookmarks WHERE user_id = ? AND product_id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("ii", $user_id, $product_id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                return ['status' => 'failed', 'message' => 'Bookmark not found'];
            }

            return ['status' => 'success', 'message' => 'Bookmark removed'];

        } catch (Exception $e) {
            return [
                'status' => 'failed', 
                'message' => 'Error deleting bookmark: ' . $e->getMessage()
            ];
        }
    }


    // ===== HELPER METHODS =====

    private function getProductVariants($product_id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM variants WHERE product_id = ? AND is_active = 1");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $variants = [];
            while ($row = $result->fetch_assoc()) {
                $variants[] = $row;
            }
            return $variants;
        } catch (Exception $e) {
            return [];
        }
    }

    private function getProductImages($product_id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM images WHERE product_id = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $images = [];
            while ($row = $result->fetch_assoc()) {
                $images[] = $row;
            }
            return $images;
        } catch (Exception $e) {
            return [];
        }
    }

    private function getProductTags($product_id) {
        try {
            $stmt = $this->db->prepare("
                SELECT t.tag_name 
                FROM tags t 
                JOIN product_tags pt ON t.tag_id = pt.tag_id 
                WHERE pt.product_id = ?
            ");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $tags = [];
            while ($row = $result->fetch_assoc()) {
                $tags[] = $row['tag_name'];
            }
            return $tags;
        } catch (Exception $e) {
            return [];
        }
    }

    private function addVariantInternal($variant, $product_id, $index) {
        try {
            $variant_name  = $variant['variant_name'];
            $variant_price = floatval($variant['variant_price']);
            $variant_stock = 0; // Use variable instead of literal
            $is_base       = ($index === 0) ? 1 : 0;

            $vstmt = $this->db->prepare("
                INSERT INTO variants (variant_name, variant_price, variant_stock, is_base, product_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            if (!$vstmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $vstmt->bind_param("sdiii", $variant_name, $variant_price, $variant_stock, $is_base, $product_id);
            $vstmt->execute();
        } catch (Exception $e) {
            throw $e;
        }
    }

    private function addImageInternal($img, $product_id, $variant_id = null, $index = 0) {
        try {
            $image_url  = $img['image_url'];
            $is_primary = ($index === 0) ? 1 : 0;

            $istmt = $this->db->prepare("
                INSERT INTO images (image_url, is_primary, product_id, variant_id)
                VALUES (?, ?, ?, ?)
            ");
            if (!$istmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $istmt->bind_param("siii", $image_url, $is_primary, $product_id, $variant_id);
            $istmt->execute();
        } catch (Exception $e) {
            throw $e;
        }
    }

    private function addProductTag($tag, $product_id) {
        try {
            $tag_id = $this->getOrCreate('tags', 'tag_name', $tag, 'tag_id');
            $tstmt = $this->db->prepare("
                INSERT IGNORE INTO product_tags (tag_id, product_id)
                VALUES (?, ?)
            ");
            if (!$tstmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $tstmt->bind_param("ii", $tag_id, $product_id);
            $tstmt->execute();
        } catch (Exception $e) {
            throw $e;
        }
    }

    private function getOrCreate($table, $column, $value, $idColumn) {
        try {
            $stmt = $this->db->prepare("SELECT $idColumn FROM $table WHERE $column = ? LIMIT 1");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("s", $value);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();

            if ($row) return $row[$idColumn];

            $insert = $this->db->prepare("INSERT INTO $table ($column) VALUES (?)");
            if (!$insert) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $insert->bind_param("s", $value);
            $insert->execute();

            return $this->db->insert_id;

        } catch (Exception $e) {
            throw new Exception("DB Error in getOrCreate($table): " . $e->getMessage());
        }
    }

    private function generateUniqueSlug($name) {
        $baseSlug = $name;
        $slug = $baseSlug;
        $count = 1;

        while ($this->slugExists($slug)) {
            $slug = $baseSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }

    private function slugExists($slug) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM products WHERE slug = ?");
            if (!$stmt) {
                throw new Exception("Prepare failed: " . $this->db->error);
            }

            $stmt->bind_param("s", $slug);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            return $row['count'] > 0;
        } catch (Exception $e) {
            return false;
        }
    }
}

?>