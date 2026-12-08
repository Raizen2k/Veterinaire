<?php
declare(strict_types=1);

namespace App\models;

class Client
{
    public static function getAllClients(): array
    {
        $db = \Flight::db();
        $stmt = $db->query(
            'SELECT id, nom, prenom, telephone, courriel, adresse
             FROM client
             ORDER BY nom, prenom, id'
        );

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getClientById(int $id): ?array
    {
        $db = \Flight::db();
        $stmt = $db->prepare(
            'SELECT id, nom, prenom, telephone, courriel, adresse
             FROM client
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $client = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $client === false ? null : $client;
    }

    /**
     * @param array{nom: string, prenom: string, telephone?: ?string, courriel?: ?string, adresse?: ?string} $data
     */
    public static function createClient(array $data): int
    {
        $donnees = self::normaliserDonnees($data);
        $db = \Flight::db();
        $stmt = $db->prepare(
            'INSERT INTO client (nom, prenom, telephone, courriel, adresse)
             VALUES (:nom, :prenom, :telephone, :courriel, :adresse)'
        );
        $stmt->execute($donnees);

        return (int) $db->lastInsertId();
    }

    /**
     * @param array{nom: string, prenom: string, telephone?: ?string, courriel?: ?string, adresse?: ?string} $data
     */
    public static function updateClient(int $id, array $data): bool
    {
        $donnees = self::normaliserDonnees($data);
        $donnees['id'] = $id;
        $db = \Flight::db();
        $stmt = $db->prepare(
            'UPDATE client
             SET nom = :nom,
                 prenom = :prenom,
                 telephone = :telephone,
                 courriel = :courriel,
                 adresse = :adresse
             WHERE id = :id'
        );

        return $stmt->execute($donnees);
    }

    public static function deleteClient(int $id): bool
    {
        $db = \Flight::db();
        $stmt = $db->prepare('DELETE FROM client WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public static function searchClients(string $searchTerm): array
    {
        $terme = '%' . trim($searchTerm) . '%';
        $db = \Flight::db();
        $stmt = $db->prepare(
            'SELECT id, nom, prenom, telephone, courriel, adresse
             FROM client
             WHERE nom LIKE :nom
                OR prenom LIKE :prenom
                OR telephone LIKE :telephone
                OR courriel LIKE :courriel
             ORDER BY nom, prenom, id'
        );
        $stmt->execute([
            'nom' => $terme,
            'prenom' => $terme,
            'telephone' => $terme,
            'courriel' => $terme,
        ]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function getClientsWithPagination(int $limit, int $offset): array
    {
        if ($limit < 1 || $offset < 0) {
            throw new \InvalidArgumentException(
                'La limite doit être positive et le décalage ne peut pas être négatif.'
            );
        }

        $db = \Flight::db();
        $stmt = $db->prepare(
            'SELECT id, nom, prenom, telephone, courriel, adresse
             FROM client
             ORDER BY nom, prenom, id
             LIMIT :limite OFFSET :decalage'
        );
        $stmt->bindValue(':limite', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':decalage', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @param array{nom: string, prenom: string, telephone?: ?string, courriel?: ?string, adresse?: ?string} $data
     * @return array{nom: string, prenom: string, telephone: ?string, courriel: ?string, adresse: ?string}
     */
    private static function normaliserDonnees(array $data): array
    {
        foreach (['nom', 'prenom'] as $champ) {
            if (!isset($data[$champ]) || !is_string($data[$champ]) || trim($data[$champ]) === '') {
                throw new \InvalidArgumentException("Le champ « {$champ} » est obligatoire.");
            }
        }

        $donnees = [
            'nom' => trim($data['nom']),
            'prenom' => trim($data['prenom']),
            'telephone' => self::normaliserChampOptionnel($data['telephone'] ?? null),
            'courriel' => self::normaliserChampOptionnel($data['courriel'] ?? null),
            'adresse' => self::normaliserChampOptionnel($data['adresse'] ?? null),
        ];

        if ($donnees['courriel'] !== null && filter_var($donnees['courriel'], FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Le courriel fourni est invalide.');
        }

        return $donnees;
    }

    private static function normaliserChampOptionnel(?string $valeur): ?string
    {
        if ($valeur === null) {
            return null;
        }

        $valeur = trim($valeur);

        return $valeur === '' ? null : $valeur;
    }
}