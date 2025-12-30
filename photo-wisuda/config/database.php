<?php
session_start();

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "photo_wisuda";
    public $conn;

    public function __construct() {
        $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
        
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
    }

    public function escape_string($string) {
        return $this->conn->real_escape_string($string);
    }
}

// Global database instance
$db = new Database();

// Tentukan BASE_URL (web path ke root project), mis. /photo-wisuda/
$projectRootDir = realpath(__DIR__ . '/../');
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT']);
$baseUrl = str_replace('\\', '/', str_replace($documentRoot, '', $projectRootDir));
if ($baseUrl === '') {
    $baseUrl = '/';
} else {
    $baseUrl = $baseUrl . '/';
}
if (!defined('BASE_URL')) define('BASE_URL', $baseUrl);
?>