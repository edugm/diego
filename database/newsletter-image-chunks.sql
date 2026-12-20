-- Apply once to an existing newsletter database before deploying the updated panel.
CREATE TABLE newsletter_image_chunks (
    article_id INT UNSIGNED NOT NULL,
    chunk_index SMALLINT UNSIGNED NOT NULL,
    data MEDIUMBLOB NOT NULL,
    PRIMARY KEY (article_id, chunk_index),
    FOREIGN KEY (article_id) REFERENCES newsletter_articles (id) ON DELETE CASCADE
) ENGINE=InnoDB;
