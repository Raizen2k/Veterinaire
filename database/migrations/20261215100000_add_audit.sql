CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INT NULL,
    action VARCHAR(255) NOT NULL,
    cible_type VARCHAR(255) NULL,
    cible_id INT NOT NULL,
    details TEXT NULL,
    cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_log_cree_le ON audit_log(cree_le);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action);
CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur ON audit_log(utilisateur_id);