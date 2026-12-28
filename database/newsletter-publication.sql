-- Apply once to an existing installation before deploying the updated code.
ALTER TABLE newsletter_articles
    ADD COLUMN publication_date DATE NULL,
    ADD COLUMN published BOOLEAN NOT NULL DEFAULT FALSE;

UPDATE newsletter_articles
SET publication_date = DATE(created_at), published = TRUE, updated_at = updated_at;

ALTER TABLE newsletter_articles MODIFY publication_date DATE NOT NULL;
