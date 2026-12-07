-- Schema SQLite de base pour une clinique veterinaire.
-- client = proprietaire, Animal = patient, Product = produit ou prestation,
-- Order = commande/facture et OrderLine = produit ou prestation facture(e).
-- Les rendez-vous et dossiers medicaux pourront etre ajoutes dans une evolution.

PRAGMA foreign_keys = ON;

CREATE TABLE role(
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lib TEXT 
);
CREATE TABLE users (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    username        TEXT NOT NULL COLLATE NOCASE UNIQUE,
    email           TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash   TEXT NOT NULL,
    role_id         INTEGER ,
    FOREIGN KEY (role_id) REFERENCES role(id)
);



CREATE TABLE clients (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nom      TEXT NOT NULL,
    prenom       TEXT NOT NULL,
    phone           TEXT,
    email           TEXT COLLATE NOCASE,
    address         TEXT
);

CREATE TABLE animaux (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id     INTEGER NOT NULL,
    name            TEXT NOT NULL,
    espece          TEXT NOT NULL,
    race            TEXT NOT NULL,
    sex             TEXT CHECK (sex IN ('male', 'female', 'unknown')),     
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
);

CREATE TABLE categories (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    name            TEXT NOT NULL COLLATE NOCASE UNIQUE,
    description     TEXT,
    created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id     INTEGER,
    name            TEXT NOT NULL,
    item_type       TEXT NOT NULL
                    CHECK (item_type IN ('product', 'service')),
    description     TEXT,
    unit_price      NUMERIC NOT NULL CHECK (unit_price >= 0),
    stock_quantity  INTEGER NOT NULL DEFAULT 0 CHECK (stock_quantity >= 0),
    is_active       INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE orders (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id     INTEGER NOT NULL,
    created_by      INTEGER NOT NULL,
    order_date      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status          TEXT NOT NULL DEFAULT 'draft'
                    CHECK (status IN ('draft', 'confirmed', 'completed', 'cancelled')),
    notes           TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

CREATE TABLE order_lines (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id        INTEGER NOT NULL,
    product_id      INTEGER NOT NULL,
    animal_id       INTEGER,
    quantity        INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    unit_price      NUMERIC NOT NULL CHECK (unit_price >= 0),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (animal_id) REFERENCES animaux(id) ON DELETE SET NULL
);

CREATE INDEX idx_animaux_client_id ON animaux(client_id);
CREATE INDEX idx_products_category_id ON products(category_id);
CREATE INDEX idx_orders_client_date ON orders(client_id, order_date);
CREATE INDEX idx_orders_created_by ON orders(created_by);
CREATE INDEX idx_order_lines_order_id ON order_lines(order_id);
CREATE INDEX idx_order_lines_product_id ON order_lines(product_id);
CREATE INDEX idx_order_lines_animal_id ON order_lines(animal_id);
