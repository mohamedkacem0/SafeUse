<?php
namespace App\Models;

use App\Core\Images;
use App\Core\DB;
use PDO;

class OrderModel {
    public static function create(int $userId, string $address, string $status, float $total, string $paymentId): int {
        $pdo = DB::getInstance()->conn();
        $stmt = $pdo->prepare(
            'INSERT INTO pedidos ("ID_Usuario", "Fecha_Pedido", "Estado_Pedido", "Direccion_entrega", "Precio_total", stripe_payment_id)
             VALUES (?, NOW(), ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $status, $address, $total, $paymentId]);
        return (int)$pdo->lastInsertId();
    }

    // Id del pedido que ya se creó con este pago, o null
    public static function findIdByPayment(string $paymentId, int $userId): ?int {
        $stmt = DB::getInstance()->conn()->prepare(
            'SELECT "ID_Pedido" FROM pedidos WHERE stripe_payment_id = ? AND "ID_Usuario" = ?'
        );
        $stmt->execute([$paymentId, $userId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    // Resta el stock de un producto vendido. Devuelve false si no quedan suficientes.
    public static function takeStock(int $productId, int $quantity): bool {
        $stmt = DB::getInstance()->conn()->prepare(
            'UPDATE productos SET "Stock" = "Stock" - :qty WHERE "ID_Producto" = :id AND "Stock" >= :min_qty'
        );
        $stmt->execute(['qty' => $quantity, 'id' => $productId, 'min_qty' => $quantity]);
        return $stmt->rowCount() === 1;
    }

    public static function addDetail(int $orderId, int $productId, int $quantity, float $unitPrice, float $total): void {
        $stmt = DB::getInstance()->conn()->prepare(
            'INSERT INTO detalles_pedido ("ID_Pedido", "ID_Producto", "Cantidad", "Precio_Unitario", "Precio_total")
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$orderId, $productId, $quantity, $unitPrice, $total]);
    }

    public static function getOrdersByUserId(int $userId): array {
        $pdo = DB::getInstance()->conn();
        $ordersData = [];

        $sqlOrders = 'SELECT "ID_Pedido", "Fecha_Pedido", "Estado_Pedido", "Direccion_entrega", "Precio_total" AS "Total_Pedido" 
                  FROM pedidos 
                  WHERE "ID_Usuario" = :user_id 
                  ORDER BY "Fecha_Pedido" DESC, "ID_Pedido" DESC';
        
        $stmtOrders = $pdo->prepare($sqlOrders);
        $stmtOrders->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmtOrders->execute();
        $mainOrders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);

        if (empty($mainOrders)) {
            return []; 
        }
        $sqlDetails = 'SELECT dp."ID_Producto", dp."Cantidad", dp."Precio_Unitario", dp."Precio_total", 
                              p."Nombre" as "NombreProducto", ip.url_imagen as "ImagenProducto"
                       FROM detalles_pedido dp
                       JOIN productos p ON dp."ID_Producto" = p."ID_Producto"
                       LEFT JOIN imagenes_producto ip ON p."ID_Producto" = ip."ID_Producto" AND ip.numero_imagen = 1
                       WHERE dp."ID_Pedido" = :id_pedido';
        $stmtDetails = $pdo->prepare($sqlDetails);

        foreach ($mainOrders as $order) {
            $stmtDetails->bindParam(':id_pedido', $order['ID_Pedido'], PDO::PARAM_INT);
            $stmtDetails->execute();
            $detailsRaw = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);
            $detailsProcessed = [];

            foreach ($detailsRaw as $detail) {
                $processedDetail = $detail;
                $processedDetail['ImagenProducto'] = empty($detail['ImagenProducto'])
                    ? null
                    : Images::productUrl((int)$detail['ID_Producto'], $detail['ImagenProducto']);
                $detailsProcessed[] = $processedDetail;
            }
            
            $currentOrder = $order; 
            $currentOrder['detalles'] = $detailsProcessed;
            
            $ordersData[] = $currentOrder;
        }

        return $ordersData;
    }
}
