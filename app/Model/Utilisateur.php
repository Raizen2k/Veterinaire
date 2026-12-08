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
}