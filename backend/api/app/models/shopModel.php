<?php
namespace App\Models;

use App\Core\Images;
use App\Core\DB;
use PDO;

class ShopModel
{ 
    public static function getAll(): array
    {
        $pdo = DB::getInstance()->conn();
        $products = $pdo
            ->query('SELECT * FROM productos ORDER BY "ID_Producto"')
            ->fetchAll(PDO::FETCH_ASSOC);
        $images = $pdo
            ->query('SELECT "ID_Producto", numero_imagen, url_imagen FROM imagenes_producto ORDER BY "ID_Producto", numero_imagen')
            ->fetchAll(PDO::FETCH_ASSOC);
        $mapImgs = [];
        foreach ($images as $img) {
            $mapImgs[(int)$img['ID_Producto']][] = $img;
        }

        $out = [];
        foreach ($products as $prod) {
            $pid = (int)$prod['ID_Producto'];
            $imgs = $mapImgs[$pid] ?? [];

            $ordered = [];
            foreach ($imgs as $img) {
                $ordered[(int)$img['numero_imagen']] = Images::productUrl($pid, $img['url_imagen']);
            }
            ksort($ordered);
            $gallery = array_values($ordered);

            $principal = $gallery[0] ?? null;

            $out[] = [
                'ID_Producto'      => $pid,
                'Nombre'           => $prod['Nombre'],
                'Precio'           => (float)$prod['Precio'],
                'Stock'            => (int)$prod['Stock'],
                'Descripcion'      => $prod['Descripcion'],
                'Fecha_Creacion'   => $prod['Fecha_Creacion'],
                'Imagen_Principal' => $principal,
                'galeria'          => $gallery,
            ];
        }

        return $out;
    }
    public static function getById(int $id): ?array
    {
        $pdo = DB::getInstance()->conn();

        $stmt = $pdo->prepare('SELECT * FROM productos WHERE "ID_Producto" = ?');
        $stmt->execute([$id]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) {
            return null;
        }
        $stmt = $pdo->prepare(
            'SELECT numero_imagen, url_imagen FROM imagenes_producto WHERE "ID_Producto" = ? ORDER BY numero_imagen'
        );
        $stmt->execute([$id]);
        $imgs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $ordered = [];
        foreach ($imgs as $img) {
            $ordered[(int)$img['numero_imagen']] = Images::productUrl($id, $img['url_imagen']);
        }
        ksort($ordered);
        $gallery = array_values($ordered);
        $principal = $gallery[0] ?? null;

        return [
            'ID_Producto'      => (int)$prod['ID_Producto'],
            'Nombre'           => $prod['Nombre'],
            'Precio'           => (float)$prod['Precio'],
            'Stock'            => (int)$prod['Stock'],
            'Descripcion'      => $prod['Descripcion'],
            'Fecha_Creacion'   => $prod['Fecha_Creacion'],
            'Imagen_Principal' => $principal,
            'galeria'          => $gallery,
        ];
    }
}
