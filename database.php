<?php
// config/database.php - Cấu hình kết nối database

class Database {
    private $host = "localhost";
    private $db_name = "news_website";
    private $username = "root";
    private $password = "";
    public $conn;

    // Kết nối database
    public function connect() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                )
            );
        } catch(PDOException $e) {
            echo "Lỗi kết nối: " . $e->getMessage();
        }

        return $this->conn;
    }
}

// Hàm helper để lấy connection
function getDB() {
    $database = new Database();
    return $database->connect();
}
?>
