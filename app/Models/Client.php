<?php

namespace App\models;

use App\Config\Database;
use PDO;

class Client
{
    private static function db(): PDO
    {
        return Database::getConnection();
    }

    public static function getAllClients(): array
    {
        return self::db()->query('SELECT * FROM client ORDER BY nom, prenom')->fetchAll();
    }

    public static function getClientById(int $id): ?array
    {
        $query = self::db()->prepare('SELECT * FROM client WHERE id = ?');
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public static function createClient(array $data): int
    {
        $query = self::db()->prepare(
            'INSERT INTO client (nom, prenom, telephone, courriel, adresse) VALUES (?, ?, ?, ?, ?)'
        );
        $query->execute([
            $data['nom'],
            $data['prenom'],
            $data['telephone'] ?? null,
            $data['courriel'] ?? null,
            $data['adresse'] ?? null,
        ]);

        return (int) self::db()->lastInsertId();
    }

    public static function updateClient(int $id, array $data): bool
    {
        $query = self::db()->prepare(
            'UPDATE client SET nom = ?, prenom = ?, telephone = ?, courriel = ?, adresse = ? WHERE id = ?'
        );

        return $query->execute([
            $data['nom'],
            $data['prenom'],
            $data['telephone'] ?? null,
            $data['courriel'] ?? null,
            $data['adresse'] ?? null,
            $id,
        ]);
    }

    public static function deleteClient(int $id): bool
    {
        $query = self::db()->prepare('DELETE FROM client WHERE id = ?');
        return $query->execute([$id]);
    }

    public static function searchClients(string $term): array
    {
        $query = self::db()->prepare(
            'SELECT * FROM client
             WHERE nom LIKE ? OR prenom LIKE ? OR courriel LIKE ? OR telephone LIKE ?
             ORDER BY nom, prenom'
        );
        $like = '%' . $term . '%';
        $query->execute([$like, $like, $like, $like]);
        return $query->fetchAll();
    }

    public static function getClientsWithPagination(int $limit, int $offset): array
    {
        $query = self::db()->prepare(
            'SELECT * FROM client ORDER BY nom, prenom LIMIT ? OFFSET ?'
        );
        $query->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $query->bindValue(2, max(0, $offset), PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }
}
