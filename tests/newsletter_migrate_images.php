<?php

// Run only against an empty, disposable database with the current schema.
require_once dirname(__DIR__) . "/includes/newsletter-db.php";
require_once dirname(__DIR__) . "/includes/newsletter-images.php";

function migrationTestCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function runMigration(): int
{
    $script = dirname(__DIR__) . "/scripts/newsletter-migrate-images.php";
    $command = escapeshellarg(PHP_BINARY) . " -d extension=gd " . escapeshellarg($script) . " 2>&1";
    exec($command, $output, $status);
    return $status;
}

if (getenv("NEWSLETTER_MIGRATION_TEST") !== "1") {
    throw new RuntimeException("Set NEWSLETTER_MIGRATION_TEST=1 for a disposable database.");
}
$db = newsletterDb();
$name = $db->query("SELECT DATABASE()")->fetchColumn();
migrationTestCheck(stripos($name, "test") !== false || stripos($name, "prueba") !== false, "Use a test database.");
migrationTestCheck((int) $db->query("SELECT COUNT(*) FROM newsletter_articles")->fetchColumn() === 0, "Database must be empty.");

$png = base64_decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC",
);
$db->exec(
    "ALTER TABLE newsletter_articles DROP COLUMN image_path, DROP COLUMN thumbnail_path,
     ADD COLUMN image_data MEDIUMBLOB NOT NULL, ADD COLUMN image_type VARCHAR(32) NOT NULL,
     ADD COLUMN thumbnail_data MEDIUMBLOB DEFAULT NULL",
);
$db->exec(
    "CREATE TABLE newsletter_image_chunks (
        article_id INT UNSIGNED NOT NULL,
        chunk_index SMALLINT UNSIGNED NOT NULL,
        data MEDIUMBLOB NOT NULL,
        PRIMARY KEY (article_id, chunk_index),
        FOREIGN KEY (article_id) REFERENCES newsletter_articles (id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
);

try {
    $query = $db->prepare(
        "INSERT INTO newsletter_articles (title, body, image_type, image_data, publication_date, updated_at)
         VALUES (?, 'test', 'image/png', ?, '2020-01-02', '2020-01-02 03:04:05')",
    );
    $query->execute(["migration-valid", substr($png, 0, 29)]);
    $firstId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO newsletter_image_chunks VALUES (?, 1, ?)")->execute([$firstId, substr($png, 29)]);
    $query->execute(["migration-invalid", "invalid"]);
    $secondId = (int) $db->lastInsertId();

    migrationTestCheck(runMigration() !== 0, "Invalid image must stop migration.");
    $rows = $db->query("SELECT * FROM newsletter_articles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    migrationTestCheck(isset($rows[0]["image_data"]) && $rows[0]["image_path"] !== null, "Original was not retained.");
    migrationTestCheck($rows[1]["image_path"] === null, "Invalid image was migrated.");
    migrationTestCheck(
        file_get_contents(newsletterImageFile($rows[0]["image_path"])) === $png,
        "Chunked original was not copied correctly.",
    );

    $db->prepare("UPDATE newsletter_articles SET image_data = ?, updated_at = updated_at WHERE id = ?")
        ->execute([$png, $secondId]);
    migrationTestCheck(runMigration() === 0, "Migration did not resume.");
    migrationTestCheck(runMigration() === 0, "Migration is not repeatable.");
    $rows = $db->query("SELECT * FROM newsletter_articles ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        migrationTestCheck(!array_key_exists("image_data", $row), "Binary column was not removed.");
        migrationTestCheck($row["updated_at"] === "2020-01-02 03:04:05", "Article timestamp changed.");
        migrationTestCheck(file_get_contents(newsletterImageFile($row["image_path"])) === $png, "Original changed.");
        $size = getimagesize(newsletterImageFile($row["thumbnail_path"]));
        migrationTestCheck($size[0] === 433 && $size[1] === 244, "Thumbnail dimensions are incorrect.");
    }
    $query = $db->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'newsletter_image_chunks'",
    );
    migrationTestCheck((int) $query->fetchColumn() === 0, "Legacy chunks were not removed.");
    echo "Image migration checks passed.\n";
} finally {
    $columns = $db->query("SHOW COLUMNS FROM newsletter_articles")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array("image_path", $columns, true) && in_array("thumbnail_path", $columns, true)) {
        $rows = $db->query("SELECT image_path, thumbnail_path FROM newsletter_articles")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $paths = array_values(array_filter([$row["image_path"], $row["thumbnail_path"]], "is_string"));
            if (!newsletterRemoveImages($paths)) {
                throw new RuntimeException("Could not remove test images.");
            }
        }
    }
    $db->exec("DELETE FROM newsletter_articles");
}
