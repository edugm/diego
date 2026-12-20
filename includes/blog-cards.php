<?php foreach ($articles as $article):
    $articleUrl = htmlspecialchars(newsletterArticleUrl($article["slug"], $locale), ENT_QUOTES, "UTF-8");
    $title = htmlspecialchars($article["title"], ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
?>
    <article class="blog-card">
        <a class="blog-card__main" href="<?= $articleUrl ?>">
            <img src="/newsletter-image.php?id=<?= (int) $article["id"] ?>" alt="" loading="lazy" decoding="async">
            <h3><?= $title ?></h3>
        </a>
    </article>
<?php endforeach; ?>
