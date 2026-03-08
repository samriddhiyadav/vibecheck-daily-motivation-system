<?php
/**
 * Database Configuration for VibeCheck
 */
class DatabaseConfig {
    private $host;
    private $db_name;
    private $username;
    private $password;
    public $conn;

    public function __construct() {
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->db_name = getenv('DB_NAME') ?: 'vibecheck';
        $this->username = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASS') ?: '';
    }

    /**
     * @return array{status:bool,message:string,connection:?PDO}
     */
    public function getConnection() {
        $response = [
            'status' => false,
            'message' => '',
            'connection' => null
        ];

        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

            $response['status'] = true;
            $response['message'] = 'Database connection established';
            $response['connection'] = $this->conn;
        } catch (PDOException $e) {
            // Do not return sensitive DB details to callers.
            $response['message'] = 'Database connection failed';
            error_log('Database Error: ' . $e->getMessage());
        }

        return $response;
    }

    public function closeConnection() {
        $this->conn = null;
    }
}
?>
