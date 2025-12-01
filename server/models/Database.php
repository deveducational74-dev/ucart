<?php
class Database {
    private $conn;
    
    public function getConnection() {
        if ($this->conn === null) {
            error_log("Attempting database connection...");
            
            $this->conn = new mysqli(
                Config::DB_HOST,
                Config::DB_USER,
                Config::DB_PASS,
                Config::DB_NAME,
                Config::DB_PORT
            );
            
            if ($this->conn->connect_error) {
                error_log("Database connection error: " . $this->conn->connect_error);
                throw new Exception("Database connection failed: " . $this->conn->connect_error);
            }
            
            $this->conn->set_charset("utf8");
            error_log("Database connected successfully");
        }
        
        return $this->conn;
    }
}
?>