<?php
namespace App\Controllers;
require_once __DIR__ . '/../../lib/stripe-php-17.3.0/init.php';

use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Refund;
use App\Core\Config;
use App\Core\Response;
use App\Models\CartModel; 

class PaymentController {

    public static function createPaymentIntent(): void {
        session_start();
        if (empty($_SESSION['user']['ID_Usuario'])) {
            Response::json(['error' => 'Please log in to pay.'], 401);
        }
        $userId = (int)$_SESSION['user']['ID_Usuario'];

        // El importe se calcula con el carrito guardado, no con lo que envía el navegador
        $cartItems = CartModel::getByUser($userId);
        if (empty($cartItems)) {
            Response::json(['error' => 'Your cart is empty.'], 400);
        }
        // Mejor avisar antes de cobrar que devolver el dinero después
        foreach ($cartItems as $item) {
            if ($item['Stock'] < $item['quantity']) {
                Response::json(['error' => "Not enough stock of {$item['Nombre']}. Please update your cart."], 409);
            }
        }

        try {
            self::setUpStripe();
            $paymentIntent = PaymentIntent::create([
                'amount' => Config::totalInCents($cartItems),
                'currency' => 'eur',
                'payment_method_types' => ['card'],
                'metadata' => ['user_id' => $userId], // para saber de quién es el pago al crear el pedido
            ]);
            Response::json(['clientSecret' => $paymentIntent->client_secret]);
        } catch (\Exception $e) {
            error_log('Error creating PaymentIntent: ' . $e->getMessage());
            Response::json(['error' => 'Could not start the payment. Please try again later.'], 500);
        }
    }

    // Pregunta a Stripe si el pago existe, es de este usuario, está cobrado y no se ha devuelto.
    // Devuelve el importe pagado en céntimos, o null si no vale.
    public static function paidAmount(string $paymentId, int $userId): ?int {
        self::setUpStripe();
        $payment = PaymentIntent::retrieve(['id' => $paymentId, 'expand' => ['latest_charge']]);

        $isValid = $payment->status === 'succeeded'
            && $payment->currency === 'eur'
            && (int)($payment->metadata['user_id'] ?? 0) === $userId
            && $payment->latest_charge->amount_refunded === 0;

        return $isValid ? $payment->amount_received : null;
    }

    public static function refund(string $paymentId): void {
        self::setUpStripe();
        Refund::create(['payment_intent' => $paymentId]);
    }

    private static function setUpStripe(): void {
        $key = Config::env('STRIPE_SECRET_KEY');
        // Es una tienda de demostración: nunca debe cobrar dinero real
        if (!preg_match('/^(sk|rk)_test_/', $key)) {
            throw new \Exception('STRIPE_SECRET_KEY is missing or is not a test key');
        }
        Stripe::setApiKey($key);
        Stripe::setApiVersion('2024-04-10');
    }
}
