<?php
class Payment {
    private $conn;
    private $table = 'payments';

    public $id;
    public $user_id;
    public $email;
    public $amount;
    public $description;
    public $payment_link;
    public $payment_status;
    public $paymongo_id;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

public function create() {
    // Check for required fields
    if (empty($this->payment_link)) {
        error_log("❌ Payment link is empty - cannot create payment record");
        return false;
    }
    
    $query = "INSERT INTO $this->table 
             SET user_id=?, email=?, amount=?, description=?, 
                 payment_link=?, payment_status='pending', created_at=NOW()";
    
    $stmt = $this->conn->prepare($query);
    $stmt->bind_param("issss", $this->user_id, $this->email, $this->amount, $this->description, $this->payment_link);
    
    return $stmt->execute();
}

    public function updateStatus($paymongo_id, $status) {
        $query = "UPDATE $this->table 
                 SET payment_status=?, paymongo_id=?
                 WHERE id=?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bind_param("ssi", $status, $paymongo_id, $this->id);
        return $stmt->execute();
    }
}
?>