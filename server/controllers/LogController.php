<?php

require_once ROOT . '/models/Log.php';

class LogController {
    private $logModel;

    public function __construct($db) {
        $this->logModel = new Log($db);
    }

    // --------------------------
    // Get user activity
    // --------------------------
    public function getUserActivity($id) {
        echo $this->logModel->getUserActivity($id);
    }

    // --------------------------
    // Log a product/page view
    // --------------------------
    public function logView() {
        $input = json_decode(file_get_contents('php://input'), true);
        echo json_encode($this->logModel->logView($input));
    }

    // --------------------------
    // Log a click
    // --------------------------
    public function logClick() {
        $input = json_decode(file_get_contents('php://input'), true);
        echo json_encode($this->logModel->logClick($input));
    }

    // --------------------------
    // Log a search
    // --------------------------
    public function logSearch() {
        $input = json_decode(file_get_contents('php://input'), true);
        echo json_encode($this->logModel->logSearch($input));
    }
}
?>