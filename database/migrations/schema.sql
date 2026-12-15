CREATE TABLE IF NOT EXISTS role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS utilisateur (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom_utilisateur TEXT NOT NULL COLLATE NOCASE UNIQUE,
    courriel TEXT NOT NULL COLLATE NOCASE UNIQUE,
    mot_de_passe TEXT NOT NULL,
    role_id INTEGER,
    FOREIGN KEY (role_id) REFERENCES role(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS client (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    telephone TEXT,
    courriel TEXT COLLATE NOCASE,
    adresse TEXT,
    deleted_at TEXT NULL
);

CREATE TABLE IF NOT EXISTS animal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    nom TEXT NOT NULL,
    espece TEXT NOT NULL,
    race TEXT,
    sexe TEXT CHECK (sexe IN ('male', 'femelle', 'inconnu')),
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description TEXT
);

CREATE TABLE IF NOT EXISTS produit (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER,
    nom TEXT NOT NULL,
    type TEXT NOT NULL CHECK (type IN ('produit', 'prestation')),
    description TEXT,
    prix_unitaire NUMERIC NOT NULL CHECK (prix_unitaire >= 0),
    quantite_stock INTEGER NOT NULL DEFAULT 0 CHECK (quantite_stock >= 0),
    actif INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0, 1)),
    deleted_at TEXT NULL,
    FOREIGN KEY (categorie_id) REFERENCES categorie(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS facture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    cree_par INTEGER NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut TEXT NOT NULL DEFAULT 'brouillon'
        CHECK (statut IN ('brouillon', 'confirmee', 'payee', 'annulee')),
    notes TEXT,
    FOREIGN KEY (client_id) REFERENCES client(id) ON DELETE RESTRICT,
    FOREIGN KEY (cree_par) REFERENCES utilisateur(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS ligne_facture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    facture_id INTEGER NOT NULL,
    produit_id INTEGER NOT NULL,
    animal_id INTEGER,
    quantite INTEGER NOT NULL DEFAULT 1 CHECK (quantite > 0),
    prix_unitaire NUMERIC NOT NULL CHECK (prix_unitaire >= 0),
    FOREIGN KEY (facture_id) REFERENCES facture(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produit(id) ON DELETE RESTRICT,
    FOREIGN KEY (animal_id) REFERENCES animal(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_animal_client ON animal(client_id);
CREATE INDEX IF NOT EXISTS idx_produit_categorie ON produit(categorie_id);
CREATE INDEX IF NOT EXISTS idx_facture_client_date ON facture(client_id, date_creation);
CREATE INDEX IF NOT EXISTS idx_facture_utilisateur ON facture(cree_par);
CREATE INDEX IF NOT EXISTS idx_ligne_facture_facture ON ligne_facture(facture_id);
CREATE INDEX IF NOT EXISTS idx_ligne_facture_produit ON ligne_facture(produit_id);
CREATE INDEX IF NOT EXISTS idx_ligne_facture_animal ON ligne_facture(animal_id);
CREATE INDEX IF NOT EXISTS idx_client_deleted_at ON client(deleted_at);
CREATE INDEX IF NOT EXISTS idx_produit_deleted_at ON produit(deleted_at);

CREATE TABLE audit_log (
    id SERIAL PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INT NULL,
    action VARCHAR(255) NOT NULL,
    cible_type VARCHAR(255) NULL,
    cible_id INT NOT NULL,
    details TEXT NULL,
    cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_log_cree_le ON audit_log(cree_le);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action);
CREATE INDEX IF NOT EXISTS idx_audit_log_utilisateur ON audit_log(user_id);

CREATE TABLE IF NOT EXISTS historique_statut_facture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    facture_id INTEGER NOT NULL,
    ancien_statut TEXT NOT NULL,
    nouveau_statut TEXT NOT NULL,
    utilisateur_id INTEGER NULL,
    cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (facture_id) REFERENCES facture(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_hist_statut_facture
    ON historique_statut_facture(facture_id, cree_le);
