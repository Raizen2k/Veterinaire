ALTER TABLE client ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE produit ADD COLUMN deleted_at TEXT NULL;

CREATE INDEX IF NOT EXISTS idx_client_deleted_at ON client(deleted_at);
CREATE INDEX IF NOT EXISTS idx_produit_deleted_at ON produit(deleted_at);
