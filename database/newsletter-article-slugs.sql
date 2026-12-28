CREATE TABLE newsletter_article_slugs (
    article_id INT UNSIGNED NOT NULL PRIMARY KEY,
    slug VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    FOREIGN KEY (article_id) REFERENCES newsletter_articles (id) ON DELETE CASCADE
) ENGINE=InnoDB;
