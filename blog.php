<?php

require_once __DIR__ . "/includes/newsletter-db.php";
require_once __DIR__ . "/includes/newsletter-slugs.php";
require_once __DIR__ . "/includes/phpmailer.php";

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if (!is_string($path) || !preg_match("~^/(en/)?blog/?$~D", $path, $matches)) {
    http_response_code(404);
    exit("Página no encontrada.");
}
$locale = ($matches[1] ?? "") === "en/" ? "en" : "es";
include __DIR__ . "/includes/locale.php";

try {
    $titleColumn = newsletterLocalizedColumn("title", $locale);
    $articles = newsletterDb()->query(
        "SELECT a.id, $titleColumn AS title, s.slug FROM newsletter_articles a
         JOIN newsletter_article_slugs s ON s.article_id = a.id
         WHERE a.published = 1
         ORDER BY a.created_at DESC, a.id DESC",
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException | RuntimeException $error) {
    error_log("Newsletter: error al cargar el listado público: " . $error->getMessage());
    http_response_code(503);
    exit($locale === "en" ? "Articles temporarily unavailable." : "Artículos temporalmente no disponibles.");
}

$canonical_url = "https://www.movent.com" . ($locale === "en" ? "/en/blog" : "/blog");
$t["site_title"] = "Blog | Movent";
$article_header = true;
include __DIR__ . "/includes/header.php";
?>
<main>
    <section class="blog-section blog-archive">
        <div class="section-heading">
            <h1>Blog</h1>
        </div>
        <div class="container">
            <?php if ($articles): ?>
                <div class="blog-list blog-list--archive">
                    <?php include __DIR__ . "/includes/blog-cards.php"; ?>
                </div>
            <?php else: ?>
                <p class="blog-archive__empty"><?= htmlspecialchars($t["blog_empty"], ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>
        </div>
    </section>
    <?php include __DIR__ . "/includes/contact.php"; ?>
    <?php include __DIR__ . "/includes/footer.php"; ?>
</main>
