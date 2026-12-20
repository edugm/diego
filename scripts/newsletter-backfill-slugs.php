<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . "/includes/newsletter-db.php";
require_once dirname(__DIR__) . "/includes/newsletter-slugs.php";

try {
    $db = newsletterDb();
    $articles = $db->query(
        "SELECT a.id, a.title FROM newsletter_articles a
         LEFT JOIN newsletter_article_slugs s ON s.article_id = a.id
         WHERE s.article_id IS NULL ORDER BY a.id",
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($articles as $article) {
        newsletterCreateSlug($db, (int) $article["id"], $article["title"]);
    }
    fwrite(STDOUT, "URLs creadas: " . count($articles) . PHP_EOL);
} catch (Throwable $error) {
    error_log("Newsletter: error al crear URLs: " . $error->getMessage());
    fwrite(STDERR, "No se pudieron crear las URLs. Revisa la configuración y los registros.\n");
    exit(1);
}
