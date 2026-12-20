<?php

function newsletterSlugBase(string $title): string
{
    $converted = iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", $title);
    if ($converted === false) {
        throw new RuntimeException("No se pudo generar la URL del artículo.");
    }
    $slug = strtolower($converted);
    $slug = trim(preg_replace("/[^a-z0-9]+/", "-", $slug), "-");
    $slug = rtrim(substr($slug, 0, 150), "-");
    return $slug !== "" ? $slug : "articulo";
}

function newsletterCreateSlug(PDO $db, int $id, string $title): string
{
    $base = newsletterSlugBase($title);
    $query = $db->prepare("INSERT INTO newsletter_article_slugs (article_id, slug) VALUES (?, ?)");
    for ($suffix = 1; $suffix <= 10000; $suffix++) {
        $slug = $base . ($suffix === 1 ? "" : "-" . $suffix);
        try {
            $query->execute([$id, $slug]);
            return $slug;
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            $existing = $db->prepare("SELECT slug FROM newsletter_article_slugs WHERE article_id = ?");
            $existing->execute([$id]);
            $value = $existing->fetchColumn();
            if ($value !== false) {
                return $value;
            }
        }
    }
    throw new RuntimeException("No se pudo asignar una URL única al artículo.");
}

function newsletterArticleUrl(string $slug, string $locale): string
{
    return ($locale === "en" ? "/en/blog/" : "/blog/") . rawurlencode($slug);
}
