<?php
namespace App\Controllers\Admin;

use App\Models\Admin\AdminProductModel;
use App\Core\Images;
use App\Core\Response;

class AdminProductController
{
    public static function index(): void
    {
        Response::requireAdmin();
        $products = AdminProductModel::getAll();
        Response::json($products);
    }

    public static function show(int $id): void
    {
        Response::requireAdmin();
        $product = AdminProductModel::getById($id);
        if ($product) {
            Response::json($product);
        } else {
            Response::json(['error' => 'Producto no encontrado'], 404);
        }
    }

    public static function store(): void
    {
        Response::requireAdmin();
        $data = $_POST;

        if (empty($data['Nombre']) || !isset($data['Precio']) || !isset($data['Stock']) || !isset($data['Descripcion'])) {
            Response::json(['error' => 'Faltan datos requeridos.'], 400);
            return;
        }

        if (!self::imagesAreValid()) {
            Response::json(['error' => 'Solo se permiten imágenes JPG, PNG, GIF o WEBP.'], 400);
            return;
        }

        $productId = AdminProductModel::create($data, []);
        if (!$productId) {
            Response::json(['error' => 'Error al crear el producto.'], 500);
            return;
        }

        $savedImageFilenames = [];
        if (!empty($_FILES['imagenes']['name'][0])) {
            $savedImageFilenames = self::handleImageUploads($productId, $_FILES['imagenes']);
            if ($savedImageFilenames === false) {
                Response::json(['error' => 'Error al procesar las imágenes.'], 500);
                return;
            }
        }

        if (!empty($savedImageFilenames)) {
            AdminProductModel::update($productId, $data, $savedImageFilenames);
        }

        $newProduct = AdminProductModel::getById($productId);
        Response::json(['message' => 'Producto creado con éxito', 'product' => $newProduct], 201);
    }

    public static function update(int $id): void
    {
        Response::requireAdmin();
        $data = $_POST;
        $newImageFilenames = null;

        if (!self::imagesAreValid()) {
            Response::json(['error' => 'Solo se permiten imágenes JPG, PNG, GIF o WEBP.'], 400);
            return;
        }

        if (isset($_FILES['imagenes']['name']) && !empty($_FILES['imagenes']['name'][0])) {
            $newImageFilenames = self::handleImageUploads($id, $_FILES['imagenes']);
            if ($newImageFilenames === false) {
                Response::json(['error' => 'Error al procesar las nuevas imágenes.'], 500);
                return;
            }
        }

        $success = AdminProductModel::update($id, $data, $newImageFilenames);
        if ($success) {
            $updatedProduct = AdminProductModel::getById($id);
            Response::json(['message' => 'Producto actualizado con éxito', 'product' => $updatedProduct]);
        } else {
            Response::json(['error' => 'Error al actualizar el producto.'], 500);
        }
    }

    public static function destroy(int $id): void
    {
        Response::requireAdmin();
        $success = AdminProductModel::delete($id);
        if ($success) {
            Response::json(['message' => 'Producto eliminado con éxito']);
        } else {
            Response::json(['error' => 'Error al eliminar el producto.'], 500);
        }
    }

    // Comprueba todas las imágenes antes de guardar ninguna
    private static function imagesAreValid(): bool
    {
        foreach ($_FILES['imagenes']['tmp_name'] ?? [] as $tmpFile) {
            if ($tmpFile !== '' && Images::extension($tmpFile) === null) {
                return false;
            }
        }
        return true;
    }

    private static function handleImageUploads(int $productId, array $files): array|false
    {
        $savedFilenames = [];
        foreach ($files['tmp_name'] as $key => $tmpFile) {
            if (empty($tmpFile) || $files['error'][$key] !== UPLOAD_ERR_OK) {
                continue;
            }
            $number = count($savedFilenames) + 1;
            $fileName = Images::save($tmpFile, "productos/p$productId", "p{$productId}_$number");
            if ($fileName === null) {
                return false;
            }
            $savedFilenames[] = $fileName;
        }
        return $savedFilenames;
    }
}
