<?php 

namespace App\Models;

class Client{
    public static function getAllClients(): array
    {
        $db = \Flight::db();
        $query = "SELECT * FROM clients";
        $stmt = $db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    public static function getClientById(int $id): ?array
    {
        $db = \Flight::db();
        $query = "SELECT * FROM clients WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id, \PDO::PARAM_INT);
        $stmt->execute();
        $client = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $client ?: null;
    }
    public static function createClient(array $data): int
    {
        $db = \Flight::db();
        $query = "INSERT INTO clients (name, email, phone) VALUES (:name, :email, :phone)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $data['name'], \PDO::PARAM_STR);
        $stmt->bindParam(':email', $data['email'], \PDO::PARAM_STR);
        $stmt->bindParam(':phone', $data['phone'], \PDO::PARAM_STR);
        $stmt->execute();
        return (int)$db->lastInsertId();
    }
    public static function updateClient(int $id, array $data): bool
    {
        $db = \Flight::db();
        $query = "UPDATE clients SET name = :name, email = :email, phone = :phone WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $data['name'], \PDO::PARAM_STR);
        $stmt->bindParam(':email', $data['email'], \PDO::PARAM_STR);
        $stmt->bindParam(':phone', $data['phone'], \PDO::PARAM_STR);
        $stmt->bindParam(':id', $id, \PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function deleteClient(int $id): bool
    {
        $db = \Flight::db();
        $query = "DELETE FROM clients WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id, \PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function searchClients(string $searchTerm): array
    {
        $db = \Flight::db();
        $query = "SELECT * FROM clients WHERE name LIKE :searchTerm OR email LIKE :searchTerm OR phone LIKE :searchTerm";
        $stmt = $db->prepare($query);
        $likeTerm = '%' . $searchTerm . '%';
        $stmt->bindParam(':searchTerm', $likeTerm, \PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public static function getClientsWithPagination(int $limit, int $offset): array
    {
        $db = \Flight::db();
        $query = "SELECT * FROM clients LIMIT :limit OFFSET :offset";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}