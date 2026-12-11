ALTER TABLE client ADD COLUMN deleted_at DATETIME NULL;
ALTER TABLE produit ADD COLUMN deleted_at DATETIME NULL;

CREATE INDEX idx_client_deleted_at ON client (deleted_at);
CREATE INDEX idx_produit_deleted_at ON produit (deleted_at);
