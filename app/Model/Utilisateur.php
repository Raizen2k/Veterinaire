<?php 

declare (strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class Utilisateur 
{
    private SimplePdo $db;

public function __construct(SimplePdo $db)
{
    $this->db = $db;
}

    public function findByIdentifiant(string $id): ?array{
         $sql = "
            SELECT
                u.id,
                u.nom_utilisateur,
                u.courriel,
                u.mot_de_passe,
                u.role_id,
                r.nom AS role
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id
            WHERE u.nom_utilisateur = :identifiant
               OR u.courriel = :identifiant
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['identifiant' => $id]);

        $utilisateur = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $utilisateur ?: null;

    }


public function creer(
    string $nomUtilisateur,
    string $courriel,
    string $motDePasseHash,
    int $roleId
): bool {
    // Vérifier si le nom d'utilisateur ou l'e-mail existe déjà
    $sql = "
        SELECT id
        FROM utilisateur
        WHERE nom_utilisateur = :nom
           OR courriel = :courriel
        LIMIT 1
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        'nom' => $nomUtilisateur,
        'courriel' => $courriel
    ]);

    if ($stmt->fetch(\PDO::FETCH_ASSOC)) {
        return false;
    }

    // Créer le compte
    $sql = "
        INSERT INTO utilisateur (
            nom_utilisateur,
            courriel,
            mot_de_passe,
            role_id
        ) VALUES (
            :nom,
            :courriel,
            :mot_de_passe,
            :role_id
        )
    ";

    $stmt = $this->db->prepare($sql);

    return $stmt->execute([
        'nom' => $nomUtilisateur,
        'courriel' => $courriel,
        'mot_de_passe' => $motDePasseHash,
        'role_id' => $roleId
    ]);
}

public function findAll(): array
{
    $sql = "
        SELECT
            u.id,
            u.nom_utilisateur,
            u.courriel,
            u.role_id,
            r.nom AS role
        FROM utilisateur u
        LEFT JOIN role r ON r.id = u.role_id
        ORDER BY u.id DESC
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(\PDO::FETCH_ASSOC);
}


public function findById(int $id): ?array
{
    $sql = "
        SELECT
            u.id,
            u.nom_utilisateur,
            u.courriel,
            u.role_id,
            r.nom AS role
        FROM utilisateur u
        LEFT JOIN role r ON r.id = u.role_id
        WHERE u.id = :id
        LIMIT 1
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $id]);

    $utilisateur = $stmt->fetch(\PDO::FETCH_ASSOC);

    return $utilisateur ?: null;
}



}