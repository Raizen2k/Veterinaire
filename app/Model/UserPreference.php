<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;

class UserPreference
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * Récupère les préférences ou crée les valeurs par défaut.
     *
     * @return array<string, mixed>|null
     */
    public function obtenirOuCreer(int $utilisateurId): ?array
    {
        $sql = "
            INSERT OR IGNORE INTO user_preferences (utilisateur_id)
            VALUES (:utilisateur_id)
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        $sql = "
            SELECT langue, notifications_activees
            FROM user_preferences
            WHERE utilisateur_id = :utilisateur_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        $preferences = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $preferences ?: null;
    }

    public function mettreAJour(
        int $utilisateurId,
        string $langue,
        bool $notificationsActivees
    ): bool {
        if (!in_array($langue, ['fr', 'en'], true)) {
            return false;
        }

        $sql = "
            UPDATE user_preferences
            SET langue = :langue,
                notifications_activees = :notifications,
                updated_at = CURRENT_TIMESTAMP
            WHERE utilisateur_id = :utilisateur_id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'langue' => $langue,
            'notifications' => $notificationsActivees ? 1 : 0,
            'utilisateur_id' => $utilisateurId
        ]);
    }
}
