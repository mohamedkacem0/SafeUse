<?php

namespace App\Controllers;
require_once __DIR__ . '/../../lib/stripe-php-17.3.0/init.php';

use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Exception\ApiErrorException;
use App\Core\Config;
use App\Core\Response;
use App\Models\CartModel; 

class PaymentController {

    public static function createPaymentIntent(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::json(['error' => 'Invalid request method'], 405);
            return;
        }

        session_start();
        if (empty($_SESSION['user']['ID_Usuario'])) {
            Response::json(['error' => 'Please log in to pay.'], 401);
            return;
        }

        // El importe se calcula con el carrito guardado, no con lo que envía el navegador
        $cartItems = CartModel::getByUser((int)$_SESSION['user']['ID_Usuario']);
        if (empty($cartItems)) {
            Response::json(['error' => 'Your cart is empty.'], 400);
            return;
        }
        $amount = (int)round(Config::totalWithVat($cartItems) * 100); // en céntimos

        $stripeSecretKey = Config::env('STRIPE_SECRET_KEY', 'sk_test_51RVEeLRsCw1rPgQ1qiyHOVPLgCTCVPcHWPEhdzpaI8t2zHNI1jAT16dzW3O2SsYzyklrZsqdaydOwQj3XgFcr6XV00nnZJVzUM');

        Stripe::setApiKey($stripeSecretKey);
        Stripe::setApiVersion('2024-04-10'); 

        try {
            $paymentIntent = PaymentIntent::create([
                'amount' => $amount,
                'currency' => 'eur',
                'payment_method_types' => ['card'],
            ]);

            Response::json(['clientSecret' => $paymentIntent->client_secret]);

        } catch (ApiErrorException $e) {
            error_log('Stripe API Error: ' . $e->getMessage());
            Response::json(['error' => 'Stripe API error: ' . $e->getMessage()], 500);
        } catch (\Exception $e) {
            error_log('General Error creating PaymentIntent: ' . $e->getMessage());
            Response::json(['error' => 'Could not create payment intent: ' . $e->getMessage()], 500);
        }
    }
}
