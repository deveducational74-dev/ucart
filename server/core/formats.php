<?php
require_once ROOT . '\core\utils.php';

    function sanitizeProductArray($data) {
        $clean = [];

        // Basic fields
        $clean['product_name']        = cleanText($data['product_name'] ?? '');
        $clean['product_description'] = cleanText($data['product_description'] ?? '');
        $clean['product_ratings']     = floatval($data['product_ratings'] ?? 0);
        $clean['original_link']       = cleanUrl($data['original_link'] ?? '');
        $clean['affiliate_link']      = cleanUrl($data['affiliate_link'] ?? '');
        $clean['seller']              = cleanText($data['seller'] ?? '');
        $clean['site_name']           = cleanText($data['site_name'] ?? '');
        $clean['category_name']       = cleanText($data['product_category'] ?? $data['category_name'] ?? '');
        $clean['slug']                = createSlug($clean['product_name']);

        // Validation
        $required = ['product_name', 'product_description', 'site_name', 'category_name', 'original_link'];
        foreach ($required as $field) {
            if (empty($clean[$field])) throw new Exception("Missing required field: $field");
        }

        // Variants
        $clean['variants'] = [];
        if (!empty($data['variants'])) {
            foreach ($data['variants'] as $i => $variant) {
                $clean['variants'][] = [
                    'variant_name'  => cleanText($variant['variant_name'] ?? ''),
                    'variant_price' => floatval($variant['variant_price'] ?? 0),
                    'is_base'       => $i === 0 ? 1 : 0
                ];
            }
        }

        // Tags
        $clean['tags'] = [];
        if (!empty($data['tags'])) {
            $clean['tags'] = array_map('cleanText', $data['tags']);
        }

        // Images
        $clean['images'] = [];
        if (!empty($data['images'])) {
            foreach ($data['images'] as $i => $img) {
                $clean['images'][] = [
                    'image_url'  => cleanUrl($img['image_url'] ?? ''),
                    'is_primary' => $i === 0 ? 1 : 0
                ];
            }
        }

        return $clean;
    }

    // Converts CSV row → JSON-ready structured array
    function rowToJson($row) {
        // Convert flat CSV fields into structured array before sanitization
        $data = [
            'product_name'        => $row['product_name'] ?? '',
            'product_description' => $row['product_description'] ?? '',
            'product_ratings'     => $row['product_ratings'] ?? 0,
            'original_link'       => $row['original_link'] ?? '',
            'affiliate_link'      => $row['affiliate_link'] ?? '',
            'seller'              => $row['seller'] ?? '',
            'site_name'           => $row['site_name'] ?? '',
            'category_name'       => $row['product_category'] ?? '',

            'variants' => [],
            'tags'     => array_filter(array_map('trim', explode(',', $row['product_tags'] ?? ''))),
            'images'   => []
        ];

        // Handle CSV variant and price lists
        $variant_names  = array_map('trim', explode(',', $row['product_variants'] ?? ''));
        $variant_prices = array_map('trim', explode(',', $row['variant_price'] ?? ''));

        foreach ($variant_names as $i => $name) {
            if ($name === '') continue;
            $data['variants'][] = [
                'variant_name'  => $name,
                'variant_price' => $variant_prices[$i] ?? 0
            ];
        }

        // Handle images
        $image_urls = array_filter(array_map('trim', explode(',', $row['image_link'] ?? '')));
        foreach ($image_urls as $i => $url) {
            $data['images'][] = ['image_url' => $url];
        }

        return sanitizeProductArray($data);
    }

    // Clean JSON input directly
    function cleanJson($json) {
        return sanitizeProductArray($json);
    }

    // CSV → array of sanitized products
    function csvToJson($csvPath) {
        if (!file_exists($csvPath)) {
            throw new Exception("CSV file not found: $csvPath");
        }

        $file = fopen($csvPath, 'r');
        $headers = fgetcsv($file);
        $products = [];

        while (($row = fgetcsv($file)) !== false) {
            $assoc = array_combine($headers, $row);
            $products[] = rowToJson($assoc);
        }

        fclose($file);
        return $products;
    }

    function cleanImageData($data) {
        if (!is_array($data)) return [];

        $json = [
            "image_url" => cleanUrl($data['image_url']) ?? '',
            "product_id" => cleanId($data['product_id']) ?? '',
            "variant_id" => cleanId($data['variant_id' ]) ?? ''
        ];

        return $json;
    }

    function cleanVariantData($data) {
        if (!is_array($data)) return [];

        return [
            "variant_name"  => cleanText($data['variant_name'] ?? ''),
            "variant_price" => floatval($data['variant_price'] ?? 0),
            "variant_stock" => cleanId($data['variant_stock'] ?? 0), // optional if you track stock
            "product_id"    => cleanId($data['product_id'] ?? 0),
            "is_base"       => isset($data['is_base']) ? (int)$data['is_base'] : 0
        ];
    }

?>
