<?php
require_once 'Database.php';

class Auth {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function validateApiKey($apiKey) {
        if (empty($apiKey)) {
            return false;
        }

        try {
            
            $query = "SELECT id, api_key, user_id, is_active FROM api_keys WHERE is_active = 1";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            
            while ($row = $stmt->fetch()) {
                if (password_verify($apiKey, $row['api_key'])) {
                    return true;
                }
            }
            return false;
        } catch(PDOException $e) {
            error_log("Auth error: " . $e->getMessage());
            return false;
        }
    }

    public function getApiKeyFromHeader() {
        $headers = getallheaders();
        if (isset($headers['X-API-Key'])) {
            return $headers['X-API-Key'];
        }
        if (isset($headers['x-api-key'])) {
            return $headers['x-api-key'];
        }
        return null;
    }
}
?>

