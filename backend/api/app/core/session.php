<?php
namespace App\Core;

// Guarda las sesiones de PHP en la tabla "sessions".
// En Vercel el servidor se apaga cuando no se usa: con sesiones en archivos,
// todos los usuarios perderían el login.
class DbSession implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface {
    private const DAYS = 7;

    public static function register(): void {
        session_set_save_handler(new self(), true);
        ini_set('session.use_strict_mode', '1'); // no acepta ids inventados por el navegador
        ini_set('session.gc_maxlifetime', (string)(self::DAYS * 86400));
        session_set_cookie_params([
            'path'     => '/',
            'httponly' => true,  // JavaScript no puede leer la cookie
            'samesite' => 'Lax',
            'secure'   => ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
        ]);
    }

    private function run(string $sql, array $params = []): \PDOStatement {
        $stmt = DB::getInstance()->conn()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string {
        $data = $this->run('SELECT data FROM sessions WHERE id = ? AND expires_at > NOW()', [$id])->fetchColumn();
        return $data === false ? '' : $data;
    }

    public function write(string $id, string $data): bool {
        $this->run(
            "INSERT INTO sessions (id, data, expires_at) VALUES (?, ?, NOW() + INTERVAL '" . self::DAYS . " days')
             ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, expires_at = EXCLUDED.expires_at",
            [$id, $data]
        );
        return true;
    }

    public function destroy(string $id): bool {
        $this->run('DELETE FROM sessions WHERE id = ?', [$id]);
        return true;
    }

    // PHP la llama de vez en cuando para borrar las sesiones caducadas
    public function gc(int $max_lifetime): int|false {
        return $this->run('DELETE FROM sessions WHERE expires_at < NOW()')->rowCount();
    }

    public function validateId(string $id): bool {
        return $this->run('SELECT 1 FROM sessions WHERE id = ? AND expires_at > NOW()', [$id])->fetchColumn() !== false;
    }

    // Se llama en lugar de write() cuando los datos no han cambiado.
    // Es un UPDATE para no volver a crear una sesión que se acaba de cerrar.
    public function updateTimestamp(string $id, string $data): bool {
        $this->run("UPDATE sessions SET expires_at = NOW() + INTERVAL '" . self::DAYS . " days' WHERE id = ?", [$id]);
        return true;
    }
}
