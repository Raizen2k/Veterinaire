<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class EmailVerificationToken
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function creer(
        int $utilisateurId,
        string $tokenHash,
        string $expiration,
        string $purpose = 'registration'
    ): void {
        $sql = "
        INSERT INTO email_verification_tokens (
            utilisateur_id,
            token_hash,
            expires_at,
            purpose
        )
        VALUES (
            :utilisateur_id,
            :token_hash,
            :expires_at,
            :purpose
        )
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'utilisateur_id' => $utilisateurId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiration,
            'purpose' => $purpose
        ]);
    }

    /** @return array<string, mixed>|null */
    public function trouverValide(string $tokenHash): ?array
    {
        $sql = "
        SELECT id, utilisateur_id, purpose
        FROM email_verification_tokens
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

    public function marquerCommeUtilise(int $id): void
    {
        $sql = "
            UPDATE email_verification_tokens
            SET used_at = CURRENT_TIMESTAMP
            WHERE id = :id
              AND used_at IS NULL
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
    }

    public function invaliderAnciensTokens(int $utilisateurId, string $purpose): void
{
    $sql = "
        UPDATE email_verification_tokens
        SET used_at = CURRENT_TIMESTAMP
        WHERE utilisateur_id = :utilisateur_id
          AND purpose = :purpose
          AND used_at IS NULL
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        'utilisateur_id' => $utilisateurId,
        'purpose' => $purpose
    ]);
}

    public function nettoyerAnciennesDemandes(): void
    {
        $sql = "
        DELETE FROM email_verification_requests
        WHERE requested_at < datetime('now', '-1 hour')
    ";

        $this->db->exec($sql);
    }

    public function compterDemandes(string $emailHash): int
    {
        $sql = "
        SELECT COUNT(*)
        FROM email_verification_requests
        WHERE email_hash = :email_hash
          AND requested_at > datetime('now', '-15 minutes')
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email_hash' => $emailHash]);

        return (int) $stmt->fetchColumn();
    }

    public function enregistrerDemande(string $emailHash): void
    {
        $sql = "
        INSERT INTO email_verification_requests (email_hash)
        VALUES (:email_hash)
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email_hash' => $emailHash]);
    }
}
