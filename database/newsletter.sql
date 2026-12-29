-- Import into an existing database using a MySQL account with CREATE privileges.
CREATE TABLE newsletter_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletter_articles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    title_en VARCHAR(200) NULL,
    body MEDIUMTEXT NOT NULL,
    body_en MEDIUMTEXT NULL,
    image_path VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    thumbnail_path VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    publication_date DATE NOT NULL,
    published BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE newsletter_article_slugs (
    article_id INT UNSIGNED NOT NULL PRIMARY KEY,
    slug VARCHAR(160) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    FOREIGN KEY (article_id) REFERENCES newsletter_articles (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE newsletter_sessions (
    id VARCHAR(128) NOT NULL PRIMARY KEY,
    data MEDIUMBLOB NOT NULL,
    updated_at INT UNSIGNED NOT NULL,
    INDEX (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;

CREATE TABLE newsletter_login_attempts (
    email_hash CHAR(64) NOT NULL PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL,
    first_attempt INT UNSIGNED NOT NULL,
    INDEX (first_attempt)
) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin;

CREATE TABLE newsletter_subscribers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL UNIQUE,
    locale CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subscribed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

CREATE TABLE newsletter_daily_campaigns (
    publication_date DATE NOT NULL,
    locale CHAR(2) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    campaign_id BIGINT UNSIGNED NULL,
    status ENUM('creating', 'created', 'sending', 'scheduled', 'sent') NOT NULL,
    PRIMARY KEY (publication_date, locale),
    FOREIGN KEY (publication_date) REFERENCES newsletter_daily_runs (publication_date) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE contact_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NULL,
    level VARCHAR(100) NULL,
    preferred_day DATE NULL,
    time_slot VARCHAR(100) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
