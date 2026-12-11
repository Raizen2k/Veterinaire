-- Données de démonstration. À importer une seule fois après database/migrations/schema.sql sur une base neuve.
-- Comptes de démonstration (mot de passe commun : ChangeMoi123!) :
--   admin    → administrateur (gestionnaire)
--   paul     → vétérinaire
--   marie    → accueil
-- Les mots de passe sont stockés sous forme de hachage PHP, jamais en clair.

PRAGMA foreign_keys = ON;

INSERT INTO role (id, nom) VALUES
    (1, 'administrateur'),
    (2, 'veterinaire'),
    (3, 'accueil');

INSERT INTO utilisateur (id, nom_utilisateur, courriel, mot_de_passe, role_id) VALUES
    (1, 'admin', 'admin@clinique.test', '$2y$12$hIWFnOahwa6/67rXsjMiCO2Gvz8q4TqO9b9GMEfbIJvXAAjAoq9PK', 1),
    (2, 'paul', 'paul@clinique.test', '$2y$12$hIWFnOahwa6/67rXsjMiCO2Gvz8q4TqO9b9GMEfbIJvXAAjAoq9PK', 2),
    (3, 'marie', 'marie@clinique.test', '$2y$12$hIWFnOahwa6/67rXsjMiCO2Gvz8q4TqO9b9GMEfbIJvXAAjAoq9PK', 3);

INSERT INTO client (id, nom, prenom, telephone, courriel, adresse) VALUES
    (1, 'Rakoto', 'Miora', '0340000001', 'miora@example.test', 'Antananarivo'),
    (2, 'Rabe', 'Tiana', '0340000002', 'tiana@example.test', 'Antananarivo');

INSERT INTO animal (id, client_id, nom, espece, race, sexe) VALUES
    (1, 1, 'Milo', 'Chien', 'Caniche', 'male'),
    (2, 1, 'Luna', 'Chat', 'Européen', 'femelle'),
    (3, 2, 'Koto', 'Chien', 'Berger', 'inconnu');

INSERT INTO categorie (id, nom, description) VALUES
    (1, 'Consultations', 'Examens et soins vétérinaires'),
    (2, 'Alimentation', 'Nourriture pour animaux'),
    (3, 'Médicaments', 'Produits de pharmacie vétérinaire');

INSERT INTO produit (id, categorie_id, nom, type, description, prix_unitaire, quantite_stock, actif) VALUES
    (1, 1, 'Consultation générale', 'prestation', 'Consultation vétérinaire standard', 30000, 0, 1),
    (2, 2, 'Croquettes pour chien', 'produit', 'Sac de croquettes, 2 kg', 45000, 12, 1),
    (3, 3, 'Antiparasitaire', 'produit', 'Traitement antiparasitaire', 18000, 20, 1);

INSERT INTO facture (id, client_id, cree_par, date_creation, statut, notes) VALUES
    (1, 1, 1, '2026-07-12 09:00:00', 'payee', 'Exemple de facture de démonstration');

INSERT INTO ligne_facture (id, facture_id, produit_id, animal_id, quantite, prix_unitaire) VALUES
    (1, 1, 1, 1, 1, 30000),
    (2, 1, 3, 1, 1, 18000);
