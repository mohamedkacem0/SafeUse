<?php
namespace App\Core;

class Config {
    // Porcentaje de IVA que se cobra en el checkout
    public const VAT = 0.21;

    // Lee una variable de entorno. Las contraseñas y claves nunca van en el código:
    // DATABASE_URL, STRIPE_SECRET_KEY y BLOB_READ_WRITE_TOKEN.
    public static function env(string $name, string $default = ''): string {
        $value = getenv($name);
        return $value === false || $value === '' ? $default : $value;
    }

    // Total que paga el cliente: precio por cantidad de cada línea, más IVA
    public static function totalWithVat(array $cartItems): float {
        $subtotal = 0;
        foreach ($cartItems as $item) {
            $subtotal += (float)$item['Precio'] * (int)$item['quantity'];
        }
        return round($subtotal * (1 + self::VAT), 2);
    }

    // El mismo total en céntimos, que es como trabaja Stripe
    public static function totalInCents(array $cartItems): int {
        return (int)round(self::totalWithVat($cartItems) * 100);
    }
}
