<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class Utilisateur
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByIdentifiant(string $id): ?array
    {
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
    ): int|false {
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

        if (
            !$stmt->execute([
                'nom' => $nomUtilisateur,
                'courriel' => $courriel,
                'mot_de_passe' => $motDePasseHash,
                'role_id' => $roleId
            ])
        ) {
            return false;
        }

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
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

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function searchUsers(array $filters, int $limit, int $offset): array
    {
        $allowedSort = [
            'nom_utilisateur' => 'u.nom_utilisateur',
            'courriel' => 'u.courriel',
            'role' => 'r.nom',
        ];
        $sort = isset($filters['sort']) && is_string($filters['sort']) && isset($allowedSort[$filters['sort']])
            ? $filters['sort']
            : 'nom_utilisateur';
        $dir = isset($filters['dir']) && strtoupper((string) $filters['dir']) === 'DESC' ? 'DESC' : 'ASC';
        $role = isset($filters['role']) ? trim((string) $filters['role']) : '';
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        $where = [];
        $params = [];
        if ($search !== '') {
            $where[] = '(u.nom_utilisateur LIKE :search OR u.courriel LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($role !== '') {
            $where[] = 'r.nom = :role';
            $params['role'] = $role;
        }

        $sql = 'SELECT u.id, u.nom_utilisateur, u.courriel, u.role_id, r.nom AS role
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY ' . $allowedSort[$sort] . ' ' . $dir
            . ', u.id ' . $dir . ' LIMIT :limit OFFSET :offset';
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countUsers(array $filters): int
    {
        $role = isset($filters['role']) ? trim((string) $filters['role']) : '';
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(u.nom_utilisateur LIKE :search OR u.courriel LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($role !== '') {
            $where[] = 'r.nom = :role';
            $params['role'] = $role;
        }

        $sql = 'SELECT COUNT(*) AS total
            FROM utilisateur u
            LEFT JOIN role r ON r.id = u.role_id';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        return is_array($row) ? (int) ($row['total'] ?? 0) : 0;
    }


    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = "
       SELECT
    u.id,
    u.nom_utilisateur,
    u.courriel,
    u.pending_email,
    u.email_verified_at,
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

    public function updateProfile(int $id, string $nomUtilisateur, string $courriel): bool
    {
        $duplicate = $this->db->prepare(
            'SELECT id FROM utilisateur
         WHERE (nom_utilisateur = :nom OR courriel = :courriel) AND id <> :id
         LIMIT 1'
        );
        $duplicate->execute([
            'nom' => $nomUtilisateur,
            'courriel' => $courriel,
            'id' => $id,
        ]);

        if ($duplicate->fetch(\PDO::FETCH_ASSOC)) {
            return false;
        }

        $update = $this->db->prepare(
            'UPDATE utilisateur
         SET nom_utilisateur = :nom, courriel = :courriel
         WHERE id = :id'
        );

        return $update->execute([
            'nom' => $nomUtilisateur,
            'courriel' => $courriel,
            'id' => $id,
        ]);
    }
    public function updateUsername(int $id, string $nomUtilisateur): bool
    {
        $sql = "
        UPDATE utilisateur
        SET nom_utilisateur = :nom_utilisateur
        WHERE id = :id
          AND NOT EXISTS (
              SELECT 1
              FROM utilisateur
              WHERE nom_utilisateur = :nom_utilisateur
                AND id != :id
          )
    ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'nom_utilisateur' => $nomUtilisateur,
            'id' => $id
        ]);
    }

    public function courrielExistePourAutreUtilisateur(
        string $courriel,
        int $utilisateurId
    ): bool {
        $sql = "
        SELECT 1
        FROM utilisateur
        WHERE courriel = :courriel
          AND id != :id
        LIMIT 1
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'courriel' => $courriel,
            'id' => $utilisateurId
        ]);

        return $stmt->fetchColumn() !== false;
    }
    public function definirEmailEnAttente(int $id, string $nouvelEmail): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateur
         SET pending_email = :email
         WHERE id = :id'
        );

        return $stmt->execute([
            'email' => $nouvelEmail,
            'id' => $id,
        ]);
    }

public function updateRole(int $id, string $roleNom): bool
{
    $stmt = $this->db->prepare(
        'UPDATE utilisateur SET role_id = (SELECT id FROM role WHERE nom = :nom) WHERE id = :id'
    );
    return $stmt->execute([
        'nom' => $roleNom,
        'id' => $id,
    ]);
}
    public function confirmerNouvelEmail(int $id): bool
    {
        $sql = "
        UPDATE utilisateur
        SET courriel = pending_email,
            pending_email = NULL,
            email_verified_at = CURRENT_TIMESTAMP
        WHERE id = :id
          AND pending_email IS NOT NULL
          AND NOT EXISTS (
              SELECT 1
              FROM utilisateur AS autre
              WHERE autre.courriel = utilisateur.pending_email
                AND autre.id != utilisateur.id
          )
    ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id])
            && $stmt->rowCount() === 1;
    }


    public function findPasswordHashById(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT mot_de_passe FROM utilisateur WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) ? $hash : null;
    }

    public function updatePasswordHash(int $id, string $passwordHash): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE utilisateur SET mot_de_passe = :mot_de_passe WHERE id = :id'
        );

        return $stmt->execute([
            'mot_de_passe' => $passwordHash,
            'id' => $id,
        ]);
    }
    /** @return array<string, mixed>|null */
    public function findByCourriel(string $courriel): ?array
    {
        $sql = "
        SELECT id, courriel, email_verified_at
        FROM utilisateur
        WHERE courriel = :courriel
        LIMIT 1
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['courriel' => $courriel]);

        $utilisateur = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $utilisateur ?: null;
    }

    public function modifierMotDePasse(int $id, string $motDePasseHash): void
    {
        $sql = "
        UPDATE utilisateur
        SET mot_de_passe = :mot_de_passe
        WHERE id = :id
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'mot_de_passe' => $motDePasseHash,
            'id' => $id
        ]);
    }

    public function marquerEmailCommeVerifie(int $id): void
    {
        $sql = "
        UPDATE utilisateur
        SET email_verified_at = CURRENT_TIMESTAMP
        WHERE id = :id
          AND email_verified_at IS NULL
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
    }


}
