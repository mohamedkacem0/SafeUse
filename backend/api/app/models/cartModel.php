<?php
namespace App\Models;

use App\Core\Images;
use App\Core\DB;
use PDO;

class CartModel {
    public static function getByUser(int $userId): array {
        $pdo = DB::getInstance()->conn();
        $stmt = $pdo->prepare(
            'SELECT ci.product_id,
                    ci.quantity,
                    p."Nombre",
                    p."Precio",
                    p."Stock",
                    img.url_imagen
             FROM cart_items ci
             JOIN productos p ON ci.product_id = p."ID_Producto"
             LEFT JOIN imagenes_producto img
               ON img."ID_Producto" = p."ID_Producto" AND img.numero_imagen = 1
             WHERE ci.user_id = :uid
             ORDER BY p."Nombre"'
        );
        $stmt->execute(['uid' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $out = [];
        foreach ($rows as $r) {
            $ruta = $r['url_imagen'] ?? '';
            $imgUrl = $ruta === '' ? '' : Images::productUrl((int)$r['product_id'], $ruta);
            $out[] = [
                'product_id'       => (int)$r['product_id'],
                'quantity'         => (int)$r['quantity'],
                'Nombre'           => $r['Nombre'],
                'Precio'           => (float)$r['Precio'],
                'Stock'            => (int)$r['Stock'],
                'Imagen_Principal' => $imgUrl,
            ];
        }
        return $out;
    }

    // El carrito solo comprueba el stock. Se resta al comprar (OrderModel::takeStock),
    // así un carrito abandonado no deja productos bloqueados.
    private static function checkStock(int $productId, int $quantity): void {
        $stmt = DB::getInstance()->conn()->prepare('SELECT "Stock" FROM productos WHERE "ID_Producto" = ?');
        $stmt->execute([$productId]);
        $stock = $stmt->fetchColumn();
        if ($stock === false) {
            throw new \Exception("Product not found.");
        }
        if ((int)$stock < $quantity) {
            throw new \Exception("Not enough stock available.");
        }
    }

    private static function quantityInCart(int $userId, int $productId): int {
        $stmt = DB::getInstance()->conn()->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
        $stmt->execute([$userId, $productId]);
        return (int)$stmt->fetchColumn();
    }

    public static function addItem(int $userId, int $productId, int $qty = 1): bool {
        self::checkStock($productId, self::quantityInCart($userId, $productId) + $qty);
        $stmt = DB::getInstance()->conn()->prepare(
            'INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:uid, :pid, :qty)
             ON CONFLICT (user_id, product_id) DO UPDATE SET quantity = cart_items.quantity + EXCLUDED.quantity'
        );
        return $stmt->execute(['uid' => $userId, 'pid' => $productId, 'qty' => $qty]);
    }

    public static function updateItem(int $userId, int $productId, int $newQty): bool {
        if ($newQty <= 0) {
            return self::removeItem($userId, $productId);
        }
        $currentQty = self::quantityInCart($userId, $productId);
        if ($currentQty === 0) {
            throw new \Exception("Item not found in cart to update.");
        }
        // Bajar la cantidad siempre se permite, aunque ya no quede stock
        if ($newQty > $currentQty) {
            self::checkStock($productId, $newQty);
        }
        $stmt = DB::getInstance()->conn()->prepare(
            'UPDATE cart_items SET quantity = :qty WHERE user_id = :uid AND product_id = :pid'
        );
        return $stmt->execute(['qty' => $newQty, 'uid' => $userId, 'pid' => $productId]);
    }

    public static function removeItem(int $userId, int $productId): bool {
        $stmt = DB::getInstance()->conn()->prepare('DELETE FROM cart_items WHERE user_id = :uid AND product_id = :pid');
        return $stmt->execute(['uid' => $userId, 'pid' => $productId]);
    }

    public static function clearCartForOrder(int $userId): bool {
        $pdo = DB::getInstance()->conn();
        try {
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :uid');
            $stmt->execute(['uid' => $userId]);
            return $stmt->rowCount() >= 0; 
        } catch (\PDOException $e) {
            throw new \Exception("Database error while clearing cart: " . $e->getMessage());
        }
    }

    public static function getCartItemCountByUser(int $userId): int {
        $pdo = DB::getInstance()->conn();
        $stmt = $pdo->prepare(
            'SELECT SUM(quantity) as total_items FROM cart_items WHERE user_id = :uid'
        );
        $stmt->execute(['uid' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($result['total_items'] ?? 0);
    }
}
