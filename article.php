<?php

require_once __DIR__ . "/includes/newsletter-db.php";
require_once __DIR__ . "/includes/newsletter-slugs.php";
require_once __DIR__ . "/includes/newsletter-content.php";
require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/includes/phpmailer.php";

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if (!is_string($path) || !preg_match("~^/(en/)?blog/([a-z0-9]+(?:-[a-z0-9]+)*)/?$~D", $path, $matches)) {
    http_response_code(404);
    exit("Página no encontrada.");
}
$locale = $matches[1] === "en/" ? "en" : "es";
include __DIR__ . "/includes/locale.php";

try {
    $titleColumn = newsletterLocalizedColumn("title", $locale);
    $bodyColumn = newsletterLocalizedColumn("body", $locale);
    $query = newsletterDb()->prepare(
        "SELECT a.id, $titleColumn AS title, $bodyColumn AS body, s.slug FROM newsletter_articles a
         JOIN newsletter_article_slugs s ON s.article_id = a.id WHERE s.slug = ? AND a.published = 1",
    );
    $query->execute([$matches[2]]);
    $article = $query->fetch(PDO::FETCH_ASSOC);
} catch (PDOException | RuntimeException $error) {
    error_log("Newsletter: error al cargar artículo: " . $error->getMessage());
    http_response_code(503);
    exit($locale === "en" ? "Article temporarily unavailable." : "Artículo temporalmente no disponible.");
}
if (!$article) {
    http_response_code(404);
    exit($locale === "en" ? "Article not found." : "Artículo no encontrado.");
}

$articleBody = newsletterPurify($article["body"]);
$canonical_url = "https://www.movent.com" . newsletterArticleUrl($article["slug"], $locale);
$t["site_title"] = $article["title"] . " | Movent";
$description = trim(preg_replace("/\s+/u", " ", strip_tags($articleBody)));
if ($description !== "") {
    $t["site_description"] = mb_substr($description, 0, 160, "UTF-8");
    $t["meta_description"] = $t["site_description"];
}
$article_header = true;
include __DIR__ . "/includes/header.php";
?>
<main>
    <article class="article-page">
        <div class="article-page__inner">
            <h1><?= htmlspecialchars($article["title"], ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?></h1>
            <img class="article-page__image" src="/newsletter-image.php?id=<?= (int) $article["id"] ?>" alt="">
            <div class="article-page__body"><?= $articleBody ?></div>
        </div>
    </article>
    <?php include __DIR__ . "/includes/contact.php"; ?>
    <?php include __DIR__ . "/includes/footer.php"; ?>
</main>
