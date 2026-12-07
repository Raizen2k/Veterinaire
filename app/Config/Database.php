<?php

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;

    /** Retourne la connexion SQLite partagée par l'application. */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $databasePath = dirname(__DIR__, 2) . '/database/clinique.sqlite';

            try {
                self::$connection = new PDO('sqlite:' . $databasePath);
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$connection->exec('PRAGMA foreign_keys = ON');
            } catch (PDOException $exception) {
                throw new RuntimeException(
                    'Impossible de se connecter à la base SQLite. Vérifiez le fichier database/clinique.sqlite et l’extension pdo_sqlite.',
                    0,
                    $exception
                );
            }
        }

        return self::$connection;
    }
}
