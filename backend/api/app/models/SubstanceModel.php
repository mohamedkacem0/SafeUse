<?php
namespace App\Models;                       

use App\Core\DB;
use App\Core\Images;
use PDO;

class SubstanceModel
{
    public static function getAll(): array
{
    $pdo  = DB::getInstance()->conn();
    $stmt = $pdo->query(
        'SELECT "ID_Sustancia",
                "Nombre",
                "Imagen",
                "Titulo",
                "Formula"
         FROM sustancias
         ORDER BY "ID_Sustancia"'
    );
    
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($filas as &$fila) {
        $fila['Imagen'] = Images::substanceUrl($fila['Imagen'] ?? '');
    }

    return $filas;
}

}
