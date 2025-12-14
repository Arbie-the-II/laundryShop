<?php

class VerificationAudit {
    private $conn;
    private $table = 'email_verification_audit';

    public function __construct(PDO $pdo_connection) {
        $this->conn = $pdo_connection;
    }

    public function logEvent($customer_id, $event_type, $token = null, $sent_to = null, $triggered_by = null, $ip_address = null, $notes = null) {
        $sql = "INSERT INTO " . $this->table . " (customer_id, event_type, token, sent_to, triggered_by, ip_address, notes, created_at) VALUES (:customer_id, :event_type, :token, :sent_to, :triggered_by, :ip_address, :notes, NOW())";
        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':customer_id' => $customer_id,
                ':event_type' => $event_type,
                ':token' => $token,
                ':sent_to' => $sent_to,
                ':triggered_by' => $triggered_by,
                ':ip_address' => $ip_address,
                ':notes' => $notes
            ]);
        } catch (PDOException $e) {
            error_log('VerificationAudit logEvent error: ' . $e->getMessage());
            return false;
        }
    }

    public function getEventsForCustomer($customer_id) {
        $sql = "SELECT * FROM " . $this->table . " WHERE customer_id = :customer_id ORDER BY created_at DESC";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':customer_id' => $customer_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('VerificationAudit getEventsForCustomer error: ' . $e->getMessage());
            return [];
        }
    }
}
