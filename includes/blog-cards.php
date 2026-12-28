<?php foreach ($articles as $article):
    $articleUrl = htmlspecialchars(newsletterArticleUrl($article["slug"], $locale), ENT_QUOTES, "UTF-8");
    $title = htmlspecialchars($article["title"], ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    if (!empty($showArticleExcerpt)) {
        $body = preg_replace("~</(?:p|h[1-6]|li|blockquote|ul|ol)>|<br\\s*/?>~i", " ", $article["body"]);
        $excerpt = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, "UTF-8");
        $excerpt = trim(preg_replace("/\\s+/u", " ", $excerpt));
        if (mb_strlen($excerpt, "UTF-8") > 600) {
            $excerpt = mb_substr($excerpt, 0, 600, "UTF-8") . "…";
        }
    }
?>
    <article class="blog-card">
        <a class="blog-card__main" href="<?= $articleUrl ?>">
            <img src="/newsletter-image.php?id=<?= (int) $article["id"] ?>&amp;thumbnail=1" alt="" loading="lazy" decoding="async">
            <h3><?= $title ?></h3>
        </a>
        <?php if (!empty($showArticleExcerpt)): ?>
            <p class="blog-card__excerpt"><?= htmlspecialchars($excerpt, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?></p>
            <a class="blog-card__more" href="<?= $articleUrl ?>" aria-label="<?= htmlspecialchars($t["read_more"] . ": " . $article["title"], ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") ?>"><?= htmlspecialchars($t["read_more"], ENT_QUOTES, "UTF-8") ?> <span aria-hidden="true">→</span></a>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
