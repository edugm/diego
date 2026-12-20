<?php

function newsletterImage(PDO $db, int $id): ?array
{
    $db->beginTransaction();
    try {
        $query = $db->prepare(
            "SELECT image_data, image_type FROM newsletter_articles WHERE id = ? FOR UPDATE",
        );
        $query->execute([$id]);
        $image = $query->fetch(PDO::FETCH_ASSOC);
        if (!$image) {
            $db->commit();
            return null;
        }
        $query = $db->prepare(
            "SELECT data FROM newsletter_image_chunks WHERE article_id = ? ORDER BY chunk_index",
        );
        $query->execute([$id]);
        $image["chunks"] = $query->fetchAll(PDO::FETCH_COLUMN);
        $db->commit();
        return $image;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function newsletterSendImage(array $image): void
{
    header("Content-Type: " . $image["image_type"]);
    header("X-Content-Type-Options: nosniff");
    echo $image["image_data"];
    foreach ($image["chunks"] as $chunk) {
        echo $chunk;
    }
}
