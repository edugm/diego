-- Apply once to an existing newsletter database.
CREATE TABLE newsletter_daily_runs (
    publication_date DATE NOT NULL PRIMARY KEY,
    status ENUM('sending', 'sent') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE newsletter_daily_run_articles (
    publication_date DATE NOT NULL,
    article_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (publication_date, article_id),
    FOREIGN KEY (publication_date) REFERENCES newsletter_daily_runs (publication_date) ON DELETE CASCADE,
    FOREIGN KEY (article_id) REFERENCES newsletter_articles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
