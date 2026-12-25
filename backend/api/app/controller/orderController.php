<?php
namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\CartModel;
use App\Core\Config;
use App\Core\DB;
use App\Core\Response;

class OrderController {

    public static function create(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::json(['error' => 'Invalid request method'], 405);
            return;
        }

        session_start();
        if (empty($_SESSION['user']['ID_Usuario'])) {
            Response::json(['error' => 'User not authenticated'], 401);
            return;
        }
        $userId = (int)$_SESSION['user']['ID_Usuario'];

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            Response::json(['error' => 'Invalid JSON payload'], 400);
            return;
        }

        $address = trim($input['address'] ?? '');
        $city = trim($input['city'] ?? '');
        $postalCode = trim($input['postalCode'] ?? '');
        $paymentId = trim($input['paymentIntentId'] ?? '');

        if (empty($address) || empty($city) || empty($postalCode)) {
            Response::json(['error' => 'Missing delivery address details (address, city, postalCode)'], 400);
            return;
        }
        if (!preg_match('/^pi_\w+$/', $paymentId)) {
            Response::json(['error' => 'Missing payment'], 400);
            return;
        }

        $pdo = DB::getInstance()->conn();
        try {
            $pdo->beginTransaction();

            // Bloquea al usuario: si el navegador envía dos veces la misma petición,
            // la segunda espera y encuentra el pedido ya creado.
            $pdo->prepare('SELECT 1 FROM usuarios WHERE "ID_Usuario" = ? FOR UPDATE')->execute([$userId]);

            $orderId = OrderModel::findIdByPayment($paymentId, $userId);
            if ($orderId === null) {
                $paid = PaymentController::paidAmount($paymentId, $userId);
                if ($paid === null) {
                    $pdo->rollBack();
                    Response::json(['error' => 'The payment is not confirmed.'], 402);
                }
                $orderId = self::saveOrder($userId, "$address, $postalCode $city", $paymentId, $paid);
                if ($orderId === null) {
                    // Se ha cobrado, pero no se puede servir: se devuelve el dinero
                    PaymentController::refund($paymentId);
                    $pdo->rollBack();
                    Response::json(['error' => 'Your cart changed or a product sold out while you were paying. Your payment has been refunded.'], 409);
                }
            }

            $pdo->commit();
        } catch (\Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Order creation failed for payment $paymentId: " . $e->getMessage());
            Response::json(['error' => 'We could not save your order.'], 500);
        }
        Response::json(['success' => true, 'orderId' => $orderId, 'message' => 'Order created successfully.'], 201);
    }

    // Guarda el pedido, resta el stock y vacía el carrito. Se llama dentro de una transacción.
    // Devuelve null si el importe pagado no coincide con el carrito o si falta stock.
    private static function saveOrder(int $userId, string $address, string $paymentId, int $paid): ?int {
        $cartItems = CartModel::getByUser($userId);
        if (empty($cartItems) || Config::totalInCents($cartItems) !== $paid) {
            return null;
        }
        $orderId = OrderModel::create($userId, $address, 'processing', $paid / 100, $paymentId);
        foreach ($cartItems as $item) {
            if (!OrderModel::takeStock($item['product_id'], $item['quantity'])) {
                return null;
            }
            OrderModel::addDetail($orderId, $item['product_id'], $item['quantity'], $item['Precio'], $item['Precio'] * $item['quantity']);
        }
        CartModel::clearCartForOrder($userId);
        return $orderId;
    }

    public static function getUserOrders(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            Response::json(['error' => 'Invalid request method. Use GET.'], 405);
            return;
        }

        session_start();
        if (empty($_SESSION['user']['ID_Usuario'])) {
            Response::json(['error' => 'User not authenticated'], 401);
            return;
        }
        $userId = (int)$_SESSION['user']['ID_Usuario'];

        try {
            $orders = OrderModel::getOrdersByUserId($userId);
            if (empty($orders)) {
                Response::json(['message' => 'No orders found for this user.', 'orders' => []], 200);
                return;
            }
            Response::json(['success' => true, 'orders' => $orders], 200);
        } catch (\Exception $e) {
            error_log('Error fetching user orders: ' . $e->getMessage());
            Response::json(['error' => 'Failed to retrieve orders: ' . $e->getMessage()], 500);
        }
    }
}
