<?php
namespace App\Core;

class Response {
    public static function json($data, int $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    // Corta la petición si quien la hace no es administrador
    public static function requireAdmin(): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (($_SESSION['user']['Tipo_Usuario'] ?? '') !== 'admin') {
            self::json(['error' => 'No autorizado'], 403);
        }
    }
}
