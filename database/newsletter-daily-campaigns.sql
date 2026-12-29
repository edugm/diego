-- Apply once after newsletter-daily-runs.sql.
CREATE TABLE newsletter_daily_campaigns (
    publication_date DATE NOT NULL,
    locale CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    campaign_id BIGINT UNSIGNED NULL,
    status ENUM('creating', 'created', 'sending', 'scheduled', 'sent') NOT NULL,
    PRIMARY KEY (publication_date, locale),
    FOREIGN KEY (publication_date) REFERENCES newsletter_daily_runs (publication_date) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
