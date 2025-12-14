<?php

class Notification {
    private $conn;
    private $table = 'notifications';

    public function __construct(PDO $pdo_connection) {
        $this->conn = $pdo_connection;
    }

    public function create($recipient_type, $recipient_id, $type, $title, $message = null, $link = null, $triggered_by = null) {
        $sql = "INSERT INTO {$this->table} (" .
            ($recipient_type === 'user' ? 'user_id' : 'customer_id') . ", recipient_type, type, title, message, link, created_at) VALUES (:recipient_id, :recipient_type, :type, :title, :message, :link, NOW())";
        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([
                ':recipient_id' => $recipient_id,
                ':recipient_type' => $recipient_type,
                ':type' => $type,
                ':title' => $title,
                ':message' => $message,
                ':link' => $link
            ]);
        } catch (PDOException $e) {
            error_log('Notification create error: ' . $e->getMessage());
            return false;
        }
    }

    public function createForAdmins($title, $message = null, $link = null, $pdo = null) {
        try {
            $pdo = $pdo ?? $this->conn;
            $sql = "SELECT id FROM user WHERE role = 'admin'";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $this->create('user', $r['id'], 'admin_notification', $title, $message, $link);
            }
            return true;
        } catch (PDOException $e) {
            error_log('Notification createForAdmins error: ' . $e->getMessage());
            return false;
        }
    }

    public function fetchForUser($user_id, $limit = 50) {
        $sql = "SELECT * FROM {$this->table} WHERE recipient_type = 'user' AND user_id = :user_id ORDER BY created_at DESC LIMIT :limit";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Notification fetchForUser error: ' . $e->getMessage());
            return [];
        }
    }

    public function fetchForCustomer($customer_id, $limit = 50) {
        $sql = "SELECT * FROM {$this->table} WHERE recipient_type = 'customer' AND customer_id = :customer_id ORDER BY created_at DESC LIMIT :limit";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->bindValue(':customer_id', $customer_id, PDO::PARAM_INT);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Notification fetchForCustomer error: ' . $e->getMessage());
            return [];
        }
    }

    public function unreadCountForCustomer($customer_id) {
        $sql = "SELECT COUNT(*) AS cnt FROM {$this->table} WHERE recipient_type = 'customer' AND customer_id = :customer_id AND is_read = 0";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':customer_id' => $customer_id]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$r['cnt'];
        } catch (PDOException $e) {
            error_log('Notification unreadCountForCustomer error: ' . $e->getMessage());
            return 0;
        }
    }

    public function unreadCountForUser($user_id) {
        $sql = "SELECT COUNT(*) AS cnt FROM {$this->table} WHERE recipient_type = 'user' AND user_id = :user_id AND is_read = 0";
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':user_id' => $user_id]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$r['cnt'];
        } catch (PDOException $e) {
            error_log('Notification unreadCountForUser error: ' . $e->getMessage());
            return 0;
        }
    }

    public function markRead($notif_id) {
        $sql = "UPDATE {$this->table} SET is_read = 1 WHERE id = :id";
        try {
            $stmt = $this->conn->prepare($sql);
            return $stmt->execute([':id' => $notif_id]);
        } catch (PDOException $e) {
            error_log('Notification markRead error: ' . $e->getMessage());
            return false;
        }
    }
}

?>
