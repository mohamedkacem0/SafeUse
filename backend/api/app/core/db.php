<?php
namespace App\Core;
use PDO, PDOException;

class DB {
    private static ?self $instance = null;
    private ?PDO $conn = null;

    private function __construct() {
        try {
            // DATABASE_URL = postgresql://usuario:contraseña@servidor:puerto/base?sslmode=require
            $url = parse_url(Config::env('DATABASE_URL'));
            if (empty($url['host'])) {
                throw new PDOException('Falta DATABASE_URL');
            }
            parse_str($url['query'] ?? '', $options);
            $dsn = sprintf(
                'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
                $url['host'],
                $url['port'] ?? 5432,
                ltrim($url['path'] ?? '', '/'),
                $options['sslmode'] ?? 'prefer'
            );
            $this->conn = new PDO($dsn, urldecode($url['user'] ?? ''), urldecode($url['pass'] ?? ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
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
