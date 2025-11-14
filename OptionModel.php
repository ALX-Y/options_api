<?php
require_once __DIR__ . '/../config/Database.php';

class OptionModel {
    private $conn;
    private $table = 'options';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAll() {
        try {
            $query = "SELECT id, name, value FROM " . $this->table . " ORDER BY id ASC";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            error_log("Error getting all options: " . $e->getMessage());
            return false;
        }
    }

    public function getById($id) {
        try {
            $query = "SELECT id, name, value FROM " . $this->table . " WHERE id = :id LIMIT 1";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return $stmt->fetch();
            }
            return false;
        } catch(PDOException $e) {
            error_log("Error getting option by id: " . $e->getMessage());
            return false;
        }
    }

    public function create($name, $value) {
        try {
            $query = "INSERT INTO " . $this->table . " (name, value) VALUES (:name, :value)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':value', $value);
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch(PDOException $e) {
            error_log("Error creating option: " . $e->getMessage());
            return false;
        }
    }

    public function update($id, $name, $value) {
        try {
            $query = "UPDATE " . $this->table . " SET name = :name, value = :value WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':value', $value);
            
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch(PDOException $e) {
            error_log("Error updating option: " . $e->getMessage());
            return false;
        }
    }

    public function delete($id) {
        try {
            $query = "DELETE FROM " . $this->table . " WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch(PDOException $e) {
            error_log("Error deleting option: " . $e->getMessage());
            return false;
        }
    }

    public function validate($name, $value) {
        $errors = [];

        if (empty($name) || strlen(trim($name)) == 0) {
            $errors[] = "Поле 'name' обязательно для заполнения";
        }

        if (strlen($name) > 255) {
            $errors[] = "Поле 'name' не должно превышать 255 символов";
        }

        if ($value === null) {
            $errors[] = "Поле 'value' обязательно для заполнения";
        }

        return $errors;
    }
}
?>

