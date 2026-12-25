<?php
namespace App\Core;
use PDO, PDOException;

class DB {
    private static ?self $instance = null;
    private ?PDO $conn = null;
 
    private function __construct() {
        try {
            $this->conn = new PDO(
                Config::env('DB_DSN', Config::DSN),
                Config::env('DB_USER', Config::DB_USER),
                Config::env('DB_PASS', Config::DB_PASS),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            error_log('DB connection error: ' . $e->getMessage());
            Response::json(['error' => 'No se pudo conectar con la base de datos'], 500);
        }
    } 
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function conn(): PDO {
        return $this->conn;
    }
}
