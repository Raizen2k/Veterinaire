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