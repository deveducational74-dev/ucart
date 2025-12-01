<?php

class Log {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // --------------------------
    // Get activity for a user
    // --------------------------
    public function getUserActivity($id) {
        $stmt = $this->db->prepare("
            SELECT 'view' AS type, product_id AS target_id, viewed_at AS timestamp
            FROM product_views WHERE user_id = ?
            UNION
            SELECT 'click' AS type, element_id AS target_id, clicked_at AS timestamp
            FROM product_clicks WHERE user_id = ?
            UNION
            SELECT 'search' AS type, search_term AS target_id, search_date AS timestamp
            FROM search_logs WHERE user_id = ?
            ORDER BY timestamp DESC
            LIMIT 50
        ");

        $stmt->bind_param("iii", $id, $id, $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $activities = $result->fetch_all(MYSQLI_ASSOC);

        $result->free();
        $stmt->close();

        return json_encode($activities);
    }

    // --------------------------
    // Log product view
    // --------------------------
    public function logView($data) {
        if (!empty($data['user_id']) && !empty($data['product_id'])) {
            $count = $this->checkViewRateLimit($data['user_id'], $data['product_id']);
            if ($count > 0) {
                return ['status' => 'failed', 'action' => 'view rate-limited'];
            }
        }

        $product_id = $data['product_id'];
        $user_id    = $data['user_id'] ?? null;
        $session_id = $data['session_id'] ?? null;
        $ip_address = $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'];

        $stmt = $this->db->prepare("
            INSERT INTO product_views (product_id, user_id, session_id, ip_address, viewed_at)
            VALUES (?, ?, ?, ?, NOW())
        ");

        $stmt->bind_param("iiss", $product_id, $user_id, $session_id, $ip_address);

        $stmt->execute();
        $stmt->close();

        return ['status' => 'success', 'action' => 'view logged'];
    }

    // --------------------------
    // Log product click
    // --------------------------
    public function logClick($data) {
        if (!empty($data['user_id']) && !empty($data['element_id'])) {
            $count = $this->checkClickRateLimit($data['user_id'], $data['element_id']);
            if ($count > 0) {
                return ['status' => 'failed', 'action' => 'click rate-limited'];
            }
        }

        $element_id = $data['element_id'] ?? null;
        $product_id = $data['product_id'] ?? null;
        $user_id    = $data['user_id'] ?? null;
        $session_id = $data['session_id'] ?? null;
        $ip_address = $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'];

        $stmt = $this->db->prepare("
            INSERT INTO product_clicks (element_id, product_id, user_id, session_id, ip_address, clicked_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");

        $stmt->bind_param("iiiss", $element_id, $product_id, $user_id, $session_id, $ip_address);

        $stmt->execute();
        $stmt->close();

        return ['status' => 'success', 'action' => 'click logged'];
    }

    // --------------------------
    // Log search
    // --------------------------
    public function logSearch($data) {
        if (!empty($data['user_id']) && !empty($data['search_term'])) {
            $count = $this->checkSearchRateLimit($data['user_id'], $data['search_term']);
            if ($count > 0) {
                return ['status' => 'failed', 'action' => 'search rate-limited'];
            }
        }

        $search_term   = $data['search_term'] ?? '';
        $user_id       = $data['user_id'] ?? null;
        $session_id    = $data['session_id'] ?? null;
        $ip_address    = $data['ip_address'] ?? $_SERVER['REMOTE_ADDR'];
        $results_count = $data['results_count'] ?? 0;
        $has_results   = $data['has_results'] ?? 0;

        $stmt = $this->db->prepare("
            INSERT INTO search_logs 
                (search_term, user_id, session_id, ip_address, results_count, has_results, search_date)
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");

        $stmt->bind_param(
            "siisii",
            $search_term,
            $user_id,
            $session_id,
            $ip_address,
            $results_count,
            $has_results
        );

        $stmt->execute();
        $stmt->close();

        return ['status' => 'success', 'action' => 'search logged'];
    }

    // --------------------------
    // Rate-limiting helpers
    // --------------------------
    private function checkViewRateLimit($user_id, $product_id) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM product_views
            WHERE user_id = ? AND product_id = ? AND viewed_at > NOW() - INTERVAL 30 MINUTE
        ");
        $stmt->bind_param("ii", $user_id, $product_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return $count;
    }

    private function checkClickRateLimit($user_id, $element_id) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM product_clicks
            WHERE user_id = ? AND element_id = ? AND clicked_at > NOW() - INTERVAL 3 SECOND
        ");
        $stmt->bind_param("ii", $user_id, $element_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return $count;
    }

    private function checkSearchRateLimit($user_id, $search_term) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM search_logs
            WHERE user_id = ? AND search_term = ? AND search_date > NOW() - INTERVAL 5 SECOND
        ");
        $stmt->bind_param("is", $user_id, $search_term);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        return $count;
    }

    // --------------------------
    // Optional: Clear all logs
    // --------------------------
    public function clearLogs() {
        $tables = ['product_views', 'product_clicks', 'search_logs'];
        foreach ($tables as $table) {
            $this->db->query("TRUNCATE TABLE $table");
        }
        return ['status' => 'success', 'message' => 'All logs cleared'];
    }
}
?>