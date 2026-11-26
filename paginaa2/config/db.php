<?php
/**
 * config/db.php
 * Conexión PDO centralizada a MySQL — portafolio_influencer
 *
 * Uso:
 *   require_once __DIR__ . '/../config/db.php';
 *   $stmt = $pdo->prepare('SELECT ...');
 */

declare(strict_types=1);

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'portafolio_influencer');
define('DB_USER', 'root');
define('DB_PASS', '');         // sin contraseña en entorno local
define('DB_CHAR', 'utf8mb4');

/**
 * Devuelve una instancia PDO (singleton de petición).
 * Lanza PDOException en caso de fallo — el llamador decide cómo manejarlo.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHAR
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // prepares reales en el servidor
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}
