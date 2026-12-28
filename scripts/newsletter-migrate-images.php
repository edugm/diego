<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . "/includes/newsletter-db.php";
require_once dirname(__DIR__) . "/includes/newsletter-images.php";

function migrationColumns(PDO $db): array
{
    $query = $db->query("SHOW COLUMNS FROM newsletter_articles");
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

function migrationHasChunks(PDO $db): bool
{
    $query = $db->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'newsletter_image_chunks'",
    );
    return (bool) $query->fetchColumn();
}

function migrationCheckFiles(string $originalPath, string $thumbnailPath, ?string $original = null): void
{
    $image = file_get_contents(newsletterImageFile($originalPath));
    $thumbnail = file_get_contents(newsletterImageFile($thumbnailPath));
    if ($image === false || $thumbnail === false || ($original !== null && $image !== $original)) {
        throw new RuntimeException("Los archivos guardados no coinciden con la imagen original.");
    }
    $size = getimagesizefromstring($thumbnail);
    if ($size === false || $size[0] !== 433 || $size[1] !== 244 || $size["mime"] !== "image/jpeg") {
        throw new RuntimeException("La miniatura guardada no es un JPEG de 433 × 244 píxeles.");
    }
}

try {
    $db = newsletterDb();
    $columns = migrationColumns($db);
    $hasOriginal = in_array("image_data", $columns, true);
    $hasChunks = migrationHasChunks($db);

    foreach (["image_path", "thumbnail_path"] as $column) {
        if (!in_array($column, $columns, true)) {
            $db->exec("ALTER TABLE newsletter_articles ADD COLUMN $column VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL");
        }
    }

    $ids = $db->query("SELECT id FROM newsletter_articles ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) {
        $db->beginTransaction();
        $newPaths = [];
        $commitAttempted = false;
        try {
            $query = $db->prepare(
                $hasOriginal
                    ? "SELECT image_data, image_type, image_path, thumbnail_path FROM newsletter_articles WHERE id = ? FOR UPDATE"
                    : "SELECT image_path, thumbnail_path FROM newsletter_articles WHERE id = ? FOR UPDATE",
            );
            $query->execute([$id]);
            $row = $query->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new RuntimeException("El artículo $id ha desaparecido durante la migración.");
            }
            $original = null;
            if ($hasOriginal) {
                $original = $row["image_data"];
                if ($hasChunks) {
                    $query = $db->prepare("SELECT data FROM newsletter_image_chunks WHERE article_id = ? ORDER BY chunk_index");
                    $query->execute([$id]);
                    while (($chunk = $query->fetchColumn()) !== false) {
                        $original .= $chunk;
                    }
                }
            }
            if ($row["image_path"] === null && $row["thumbnail_path"] === null && $hasOriginal) {
                $thumbnail = newsletterThumbnail($original);
                if ($thumbnail === null) {
                    throw new RuntimeException("No se puede crear la miniatura del artículo $id.");
                }
                $newPaths = newsletterStoreImages($original, $row["image_type"], $thumbnail);
                migrationCheckFiles($newPaths[0], $newPaths[1], $original);
                $query = $db->prepare(
                    "UPDATE newsletter_articles SET image_path = ?, thumbnail_path = ?, updated_at = updated_at WHERE id = ?",
                );
                $query->execute([$newPaths[0], $newPaths[1], $id]);
            } elseif ($row["image_path"] !== null && $row["thumbnail_path"] !== null) {
                migrationCheckFiles($row["image_path"], $row["thumbnail_path"], $original);
            } else {
                throw new RuntimeException("Faltan rutas de imagen en el artículo $id.");
            }
            $commitAttempted = true;
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if (!$commitAttempted && !newsletterRemoveImages($newPaths)) {
                error_log("Newsletter: quedaron archivos de migración sin eliminar.");
            }
            throw $error;
        }
    }

    $columns = migrationColumns($db);
    $changes = [
        "MODIFY image_path VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL",
        "MODIFY thumbnail_path VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL",
    ];
    foreach (["image_data", "image_type", "thumbnail_data"] as $column) {
        if (in_array($column, $columns, true)) {
            $changes[] = "DROP COLUMN $column";
        }
    }
    $db->exec("ALTER TABLE newsletter_articles " . implode(", ", $changes));
    if ($hasChunks) {
        $db->exec("DROP TABLE newsletter_image_chunks");
    }
    echo "Imágenes migradas y verificadas: " . count($ids) . ".\n";
} catch (Throwable $error) {
    error_log("Newsletter: error de migración de imágenes: " . $error->getMessage());
    fwrite(STDERR, "No se pudo completar la migración: " . $error->getMessage() . "\n");
    exit(1);
}
