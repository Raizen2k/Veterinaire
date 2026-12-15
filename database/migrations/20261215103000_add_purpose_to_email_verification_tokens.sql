ALTER TABLE email_verification_tokens
ADD COLUMN purpose TEXT NOT NULL DEFAULT 'registration';