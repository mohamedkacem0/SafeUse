<?php
namespace App\Core;

// Todo lo relacionado con las imágenes subidas: dónde se guardan y qué URL tienen.
class Images {
    // Tipos permitidos. La extensión sale de aquí, nunca del nombre que envía el navegador.
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    // Carpeta que sirve Apache
    public static function dir(): string {
        return rtrim(Config::env('UPLOAD_PATH', __DIR__ . '/../../public/uploads'), '/');
    }

    // Mira el contenido real del archivo. Devuelve null si no es una imagen permitida.
    public static function extension(string $tmpFile): ?string {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpFile);
        return self::TYPES[$mime] ?? null;
    }

    // Guarda una imagen subida y devuelve su nombre, o null si no es válida o no se pudo guardar.
    public static function save(string $tmpFile, string $folder, string $name): ?string {
        $extension = self::extension($tmpFile);
        if ($extension === null) {
            return null;
        }
        $targetDir = self::dir() . '/' . $folder;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
            error_log("No se pudo crear la carpeta $targetDir");
            return null;
        }
        $fileName = $name . '.' . $extension;
        return move_uploaded_file($tmpFile, "$targetDir/$fileName") ? $fileName : null;
    }

    // Los productos originales se guardaron sin extensión (p1_1) y son .webp
    public static function productUrl(int $productId, string $file): string {
        if (pathinfo($file, PATHINFO_EXTENSION) === '') {
            $file .= '.webp';
        }
        if (preg_match('#^https?://#', $file)) {
            return $file;
        }
        return Config::appUrl() . "/uploads/productos/p$productId/" . ltrim($file, '/');
    }

    // En la base de datos hay rutas con y sin el prefijo uploads/sustancias/
    public static function substancePath(string $file): string {
        return preg_replace('#^/?uploads/sustancias/#', '', trim($file));
    }

    public static function substanceUrl(string $file): string {
        return Config::appUrl() . '/uploads/sustancias/' . self::substancePath($file);
    }
}
