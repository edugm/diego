<?php
require_once __DIR__ . "/newsletter-db.php";
require_once __DIR__ . "/newsletter-slugs.php";

try {
    $titleColumn = newsletterLocalizedColumn("title", $locale);
    $bodyColumn = newsletterLocalizedColumn("body", $locale);
    $articles = newsletterDb()->query(
        "SELECT a.id, $titleColumn AS title, $bodyColumn AS body, s.slug FROM newsletter_articles a
         JOIN newsletter_article_slugs s ON s.article_id = a.id
         WHERE a.published = 1
         ORDER BY a.created_at DESC, a.id DESC LIMIT 3",
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException | RuntimeException $error) {
    error_log("Newsletter: error al cargar artículos públicos: " . $error->getMessage());
    $articles = [];
}

if ($articles): ?>
<section id="blog" class="blog-section">
    <div class="container">
        <div class="section-heading">
            <h2>Blog</h2>
        </div>
        <div class="blog-list" role="region" aria-label="Blog" tabindex="0">
            <?php $showArticleExcerpt = true; ?>
            <?php include __DIR__ . "/blog-cards.php"; ?>
        </div>
        <div class="blog-more">
            <a class="btn" href="<?= $locale === "en" ? "/en/blog" : "/blog" ?>"><?= htmlspecialchars($t["blog_view_all"], ENT_QUOTES, "UTF-8") ?></a>
        </div>
    </div>
</section>
<?php endif; ?>
