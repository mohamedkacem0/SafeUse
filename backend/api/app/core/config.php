<?php
 
    
namespace App\Core;
class Config {
    // Database Configuration
    public const DB_HOST = 'bt8jynht5h0iztcpeayw-mysql.services.clever-cloud.com';
    public const DB_NAME = 'bt8jynht5h0iztcpeayw';
    public const DB_USER = 'u0kbjzesbwusdkke';
    public const DB_PASS = '3ZsvM4cYO62nNxW22Dbh';
    public const DSN     = 'mysql:host=bt8jynht5h0iztcpeayw-mysql.services.clever-cloud.com;port=3306;dbname=bt8jynht5h0iztcpeayw;charset=utf8mb4';

    // URL pública del backend y porcentaje de IVA que se cobra en el checkout
    public const APP_URL = 'https://safeuse-lkde.onrender.com';
    public const VAT     = 0.21;

    // Lee una variable de entorno; si no existe, usa el valor por defecto.
    // Así se puede cambiar de base de datos sin tocar el código.
    public static function env(string $name, string $default): string {
        $value = getenv($name);
        return $value === false || $value === '' ? $default : $value;
    }

    public static function appUrl(): string {
        return rtrim(self::env('APP_URL', self::APP_URL), '/');
    }

    // Total que paga el cliente: precio por cantidad de cada línea, más IVA
    public static function totalWithVat(array $cartItems): float {
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)$item['Precio'] * (int)$item['quantity'];
        }
        return round($subtotal * (1 + self::VAT), 2);
    }
}
