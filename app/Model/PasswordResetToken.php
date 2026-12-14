<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class PasswordResetToken
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function creer(int $utilisateurId, string $tokenHash, string $expiration): void
    {
        $sql = "
            INSERT INTO password_reset_tokens (
                utilisateur_id,
                token_hash,
                expires_at
            )
            VALUES (
                :utilisateur_id,
                :token_hash,
                :expires_at
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'utilisateur_id' => $utilisateurId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiration
        ]);
    }

    public function marquerCommeUtilise(int $id): void
{
    $sql = "
        UPDATE password_reset_tokens
        SET used_at = CURRENT_TIMESTAMP
        WHERE id = :id
          AND used_at IS NULL
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['id' => $id]);
}

public function trouverValide(string $tokenHash): ?array
{
    $sql = "
        SELECT id, utilisateur_id
        FROM password_reset_tokens
        WHERE token_hash = :token_hash
          AND used_at IS NULL
          AND expires_at > CURRENT_TIMESTAMP
        LIMIT 1
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute(['token_hash' => $tokenHash]);

    $token = $stmt->fetch(\PDO::FETCH_ASSOC);

    return $token ?: null;
}
}