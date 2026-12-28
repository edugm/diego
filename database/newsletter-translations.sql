ALTER TABLE newsletter_articles
    ADD COLUMN title_en VARCHAR(200) NULL AFTER title,
    ADD COLUMN body_en MEDIUMTEXT NULL AFTER body;
