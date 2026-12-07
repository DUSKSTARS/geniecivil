<?php
// Place le service PDO dans l'espace de noms du code natif.
namespace Native\Core;

// Fournit une connexion MySQL partagée et configurée pour les requêtes préparées.
final class Database
{
    // Conserve une seule connexion pendant la durée de la requête HTTP.
    private static ?\PDO $connection = null;

    // Retourne la connexion PDO ou la crée à partir de la configuration locale.
    public static function connection(): \PDO
    {
        if (self::$connection instanceof \PDO) {
            return self::$connection;
        }

        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '3306';
        $database = getenv('DB_DATABASE') ?: 'geniecivil';
        $charset = getenv('DB_CHARSET') ?: 'utf8mb4';
        $username = getenv('DB_USERNAME') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';
        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";

        self::$connection = new \PDO($dsn, $username, $password, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        return self::$connection;
    }
}
