<?php
namespace App\Core;

// Todo lo relacionado con las imágenes subidas: dónde se guardan y qué URL tienen.
// - Las imágenes originales están en frontend/public/uploads.
// - Las nuevas van a Vercel Blob, porque el disco del servidor se borra al apagarse.
// - En local, sin BLOB_READ_WRITE_TOKEN, las nuevas también van a frontend/public/uploads.
class Images {
    private const BLOB_API = 'https://vercel.com/api/blob';

    // Tipos permitidos. La extensión sale de aquí, nunca del nombre que envía el navegador.
    private const TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    // Mira el contenido real del archivo. Devuelve null si no es una imagen permitida.
    public static function extension(string $tmpFile): ?string {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmpFile);
        return self::TYPES[$mime] ?? null;
    }

    // Guarda una imagen subida y devuelve su URL, o null si no es válida o no se pudo guardar.
    public static function save(string $tmpFile, string $folder, string $name): ?string {
        $extension = self::extension($tmpFile);
        if ($extension === null) {
            return null;
        }
        // El sufijo único evita que el navegador muestre una imagen antigua con el mismo nombre
        $path = "$folder/{$name}_" . uniqid() . ".$extension";

        if (Config::env('BLOB_READ_WRITE_TOKEN') !== '') {
            $response = self::blobRequest('PUT', '/?pathname=' . rawurlencode($path), file_get_contents($tmpFile), [
                'x-vercel-blob-access: public',
                'x-add-random-suffix: 0',
                'x-content-type: ' . array_search($extension, self::TYPES),
            ]);
            return $response['url'] ?? null;
        }

        $target = self::localDir() . '/' . $path;
        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0775, true)) {
            error_log('No se pudo crear la carpeta ' . dirname($target));
            return null;
        }
        return move_uploaded_file($tmpFile, $target) ? "/uploads/$path" : null;
    }

    // Borra una imagen a partir de la URL que devuelven productUrl() o substanceUrl()
    public static function delete(string $url): void {
        if (str_starts_with($url, 'https://')) {
            self::blobRequest('POST', '/delete', json_encode(['urls' => [$url]]), ['content-type: application/json']);
            return;
        }
        $file = self::localDir() . '/' . preg_replace('#^/uploads/#', '', $url);
        if (!str_contains($url, '..') && is_file($file)) {
            unlink($file);
        }
    }

    // Los productos originales se guardaron solo con el nombre y sin extensión (p1_1), y son .webp
    public static function productUrl(int $productId, string $file): string {
        if (self::isUrl($file)) {
            return $file;
        }
        if (pathinfo($file, PATHINFO_EXTENSION) === '') {
            $file .= '.webp';
        }
        return "/uploads/productos/p$productId/$file";
    }

    // Las sustancias originales están con y sin el prefijo uploads/sustancias/
    public static function substanceUrl(string $file): string {
        if ($file === '' || self::isUrl($file)) {
            return $file;
        }
        return '/uploads/sustancias/' . preg_replace('#^uploads/sustancias/#', '', trim($file));
    }

    private static function isUrl(string $file): bool {
        return str_starts_with($file, '/') || str_starts_with($file, 'https://');
    }

    private static function localDir(): string {
        return __DIR__ . '/../../../../frontend/public/uploads';
    }

    // Llamada a la API de Vercel Blob. Devuelve la respuesta o null si falla.
    private static function blobRequest(string $method, string $path, string $body, array $headers): ?array {
        $token = Config::env('BLOB_READ_WRITE_TOKEN');
        $curl = curl_init(self::BLOB_API . $path);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => array_merge($headers, [
                "authorization: Bearer $token",
                'x-vercel-blob-store-id: ' . (explode('_', $token)[3] ?? ''), // vercel_blob_rw_<id>_<secreto>
                'x-api-version: 13',
            ]),
        ]);
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($status !== 200) {
            error_log("Vercel Blob $method: HTTP $status " . ($response ?: curl_error($curl)));
            return null;
        }
        return json_decode($response, true) ?? [];
    }
}
