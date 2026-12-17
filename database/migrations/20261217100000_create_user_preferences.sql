
CREATE TABLE IF NOT EXISTS user_preferences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL UNIQUE,
    langue TEXT NOT NULL DEFAULT 'fr'
        CHECK (langue IN ('fr', 'en')),
    notifications_activees INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_activees IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateur(id)
        ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_user_preferences_utilisateur
ON user_preferences(utilisateur_id);
