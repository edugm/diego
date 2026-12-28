<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
require_once dirname(__DIR__) . "/includes/newsletter-images.php";
$db = adminStart();
adminRequireLogin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    adminCsrf();
    $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    if (!$id || ($_POST["action"] ?? "") !== "delete") {
        http_response_code(400);
        exit("Solicitud no válida.");
    }
    if (($_POST["confirm"] ?? "") !== "yes") {
        $query = $db->prepare("SELECT title FROM newsletter_articles WHERE id = ?");
        $query->execute([$id]);
        $title = $query->fetchColumn();
        if ($title === false) {
            http_response_code(404);
            exit("El artículo ya no existe.");
        }
        adminHeader("Eliminar artículo");
        ?>
        <section class="card">
            <h1>Eliminar artículo</h1>
            <p>¿Seguro que quieres eliminar «<?= h($title) ?>»? Esta acción no se puede deshacer.</p>
            <div class="actions">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="confirm" value="yes">
                    <input type="hidden" name="id" value="<?= (int) $id ?>">
                    <button class="button danger" type="submit">Sí, eliminar</button>
                </form>
                <a class="button secondary" href="index.php">Cancelar</a>
            </div>
        </section>
        <?php
        adminFooter();
        exit;
    }
    $db->beginTransaction();
    try {
        $query = $db->prepare("SELECT image_path, thumbnail_path FROM newsletter_articles WHERE id = ? FOR UPDATE");
        $query->execute([$id]);
        $image = $query->fetch(PDO::FETCH_ASSOC);
        if ($image) {
            $query = $db->prepare("DELETE FROM newsletter_articles WHERE id = ?");
            $query->execute([$id]);
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
    $_SESSION["message"] = $image ? "Artículo eliminado." : "El artículo ya no existe.";
    if ($image && !newsletterRemoveImages([$image["image_path"], $image["thumbnail_path"]])) {
        $_SESSION["message"] .= " No se pudieron eliminar todos los archivos de imagen; contacta con el administrador.";
    }
    adminRedirect("index.php");
}

$articles = $db->query(
    "SELECT id, title, publication_date, published, updated_at FROM newsletter_articles ORDER BY updated_at DESC, id DESC",
)->fetchAll(PDO::FETCH_ASSOC);
$message = $_SESSION["message"] ?? "";
unset($_SESSION["message"]);
adminHeader("Artículos");
?>
<div class="page-heading">
    <div><p class="eyebrow">Newsletter</p><h1>Artículos</h1></div>
    <a class="button" href="article.php">Nuevo artículo</a>
</div>
<?php if ($message !== ""): ?><p class="notice success" role="status"><?= h($message) ?></p><?php endif; ?>
<?php if (!$articles): ?>
    <div class="card empty"><h2>Todavía no hay artículos</h2><p>Crea el primero para empezar.</p></div>
<?php else: ?>
    <div class="article-list">
    <?php foreach ($articles as $article): ?>
        <article class="card article-row">
            <img src="image.php?id=<?= (int) $article["id"] ?>&amp;thumbnail=1" alt="" width="120" height="90">
            <div class="article-info">
                <h2><?= h($article["title"]) ?></h2>
                <p><?= $article["published"] ? "Publicado" : "Borrador" ?> · Fecha de publicación: <?= h($article["publication_date"]) ?></p>
                <p>Última modificación: <?= h($article["updated_at"]) ?></p>
            </div>
            <div class="actions">
                <a class="button secondary" href="article.php?id=<?= (int) $article["id"] ?>">Editar</a>
                <form method="post" class="delete-form">
                    <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $article["id"] ?>">
                    <button class="button danger" type="submit">Eliminar</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php adminFooter(); ?>
