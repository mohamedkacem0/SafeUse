<?php
// Copia única del catálogo (productos, sustancias y consejos) de la web antigua a la base de datos nueva.
// Solo lee la API pública de la web antigua, que no tiene usuarios, pedidos ni mensajes.
// Se ejecuta con GET /api/import-catalogue?key=IMPORT_KEY y solo si las tablas están vacías.
// Borrar este archivo y su ruta cuando la copia esté hecha.

use App\Core\Config;
use App\Core\DB;
use App\Core\Response;

function readOldApi(string $route): array {
    $curl = curl_init("https://safeuse-lkde.onrender.com/?route=api/$route");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 200]); // Render tarda en despertar
    $rows = json_decode((string)curl_exec($curl), true);
    if (!is_array($rows) || !array_is_list($rows)) {
        throw new Exception("No se pudo leer $route");
    }
    return $rows;
}

function insertRow(PDO $pdo, string $table, array $row): void {
    // MySQL guardaba fechas vacías como 0000-00-00. Sin valor, PostgreSQL pone la fecha de hoy
    $row = array_filter($row, fn($value) => $value !== null && !str_starts_with((string)$value, '0000-00-00'));
    $columns = '"' . implode('", "', array_keys($row)) . '"';
    $marks = implode(', ', array_fill(0, count($row), '?'));
    $pdo->prepare("INSERT INTO $table ($columns) VALUES ($marks)")->execute(array_values($row));
}

function importCatalogue(): void {
    $key = Config::env('IMPORT_KEY');
    if ($key === '' || !hash_equals($key, $_GET['key'] ?? '')) {
        Response::json(['error' => 'Ruta no encontrada.'], 404);
    }
    set_time_limit(280);
    $pdo = DB::getInstance()->conn();
    foreach (['productos', 'sustancias', 'advice'] as $table) {
        if ($pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() > 0) {
            Response::json(['error' => "La tabla $table ya tiene datos"], 409);
        }
    }
    try {
        $products   = readOldApi('productos');
        $substances = readOldApi('sustancias');
        $details    = readOldApi('detalles_sustancias');
        $advice     = readOldApi('advices');

        $pdo->beginTransaction();
        $images = 0;
        foreach ($products as $p) {
            insertRow($pdo, 'productos', [
                'ID_Producto' => $p['ID_Producto'], 'Nombre' => $p['Nombre'], 'Precio' => $p['Precio'],
                'Stock' => max(0, $p['Stock']), 'Descripcion' => $p['Descripcion'], 'Fecha_Creacion' => $p['Fecha_Creacion'],
            ]);
            foreach ($p['galeria'] as $i => $url) {
                insertRow($pdo, 'imagenes_producto', [
                    'ID_Producto' => $p['ID_Producto'], 'url_imagen' => parse_url($url, PHP_URL_PATH), 'numero_imagen' => $i + 1,
                ]);
                $images++;
            }
        }
        foreach ($substances as $s) {
            insertRow($pdo, 'sustancias', [
                'ID_Sustancia' => $s['ID_Sustancia'], 'Nombre' => $s['Nombre'],
                'Imagen' => parse_url($s['Imagen'], PHP_URL_PATH), 'Titulo' => $s['Titulo'], 'Formula' => $s['Formula'],
            ]);
        }
        $ids = array_column($substances, 'ID_Sustancia');
        foreach ($details as $d) {
            if (in_array($d['ID_Sustancia'], $ids)) {
                insertRow($pdo, 'detalles_sustancia', $d);
            }
        }
        foreach ($advice as $a) {
            insertRow($pdo, 'advice', $a);
        }
        // Los ids se han copiado a mano: el contador tiene que seguir desde el más alto
        foreach (['productos' => 'ID_Producto', 'sustancias' => 'ID_Sustancia', 'advice' => 'ID_Advice'] as $table => $id) {
            $pdo->exec("SELECT setval(pg_get_serial_sequence('$table', '$id'), GREATEST((SELECT MAX(\"$id\") FROM $table), 1))");
        }
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        Response::json(['error' => $e->getMessage()], 500);
    }
    Response::json([
        'productos' => count($products), 'imagenes' => $images, 'sustancias' => count($substances),
        'detalles' => count($details), 'consejos' => count($advice),
    ]);
}
