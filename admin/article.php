<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
require_once dirname(__DIR__) . "/includes/newsletter-slugs.php";
require_once dirname(__DIR__) . "/includes/newsletter-images.php";
$db = adminStart();
adminRequireLogin();

$rawId = $_GET["id"] ?? null;
$id = $rawId === null ? null : filter_var($rawId, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if ($rawId !== null && !$id) {
    http_response_code(400);
    exit("Artículo no válido.");
}
$article = null;
if ($id) {
    $query = $db->prepare("SELECT id, title, body, publication_date, published, DATE(created_at) AS creation_date FROM newsletter_articles WHERE id = ?");
    $query->execute([$id]);
    $article = $query->fetch(PDO::FETCH_ASSOC);
    if (!$article) {
        http_response_code(404);
        exit("Artículo no encontrado.");
    }
}

$minimumDate = $article["creation_date"] ?? $db->query("SELECT CURRENT_DATE()")->fetchColumn();
$title = $article["title"] ?? "";
$body = $article["body"] ?? "";
$publicationDate = $article["publication_date"] ?? $minimumDate;
$published = (bool) ($article["published"] ?? false);
$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        http_response_code(413);
        exit("El formulario es demasiado grande. Comprueba el tamaño de la imagen.");
    }
    adminCsrf();
    $title = is_string($_POST["title"] ?? null) ? trim($_POST["title"]) : "";
    $publicationDate = is_string($_POST["publication_date"] ?? null) ? $_POST["publication_date"] : "";
    $published = $id && ($_POST["published"] ?? null) === "1";
    if (!$id && array_key_exists("published", $_POST)) {
        $errors[] = "El estado de publicación solo se puede modificar al editar el artículo.";
    } elseif ($id && isset($_POST["published"]) && !$published) {
        $errors[] = "El estado de publicación no es válido.";
    }
    if (
        !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $publicationDate, $dateParts) ||
        (int) $dateParts[1] < 1000 ||
        !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])
    ) {
        $errors[] = "Selecciona una fecha de publicación válida.";
    } elseif ($publicationDate < $minimumDate) {
        $errors[] = $id
            ? "La fecha de publicación no puede ser anterior a la creación del artículo."
            : "La fecha de publicación no puede ser anterior a hoy.";
    }
    $rawBody = is_string($_POST["body"] ?? null) ? $_POST["body"] : "";
    if ($title === "" || mb_strlen($title, "UTF-8") > 200) {
        $errors[] = "El título es obligatorio y no puede superar los 200 caracteres.";
    }
    if (strlen($rawBody) > 200000) {
        $errors[] = "El texto no puede superar los 200 KB.";
        $body = "";
    } else {
        $body = newsletterPurify($rawBody);
        $plainText = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, "UTF-8");
        if (trim(str_replace("\u{00A0}", " ", $plainText)) === "") {
            $errors[] = "El texto es obligatorio.";
        }
    }

    $image = $_FILES["image"] ?? null;
    $imageData = null;
    $imageType = null;
    $thumbnailData = null;
    if ($image === null || (is_array($image) && ($image["error"] ?? null) === UPLOAD_ERR_NO_FILE)) {
        if (!$id) {
            $errors[] = "La imagen es obligatoria.";
        }
    } elseif (!is_array($image) || !isset($image["error"]) || is_array($image["error"])) {
        $errors[] = "No se pudo procesar la imagen.";
    } elseif ($image["error"] !== UPLOAD_ERR_OK) {
        $errors[] = "No se pudo subir la imagen. Comprueba que no supere los 4 MB.";
    } elseif ($image["size"] > 4 * 1024 * 1024 || $image["size"] === 0) {
        $errors[] = "La imagen debe ocupar entre 1 byte y 4 MB.";
    } else {
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($image["tmp_name"]);
        $dimensions = getimagesize($image["tmp_name"]);
        if (
            !in_array($type, ["image/jpeg", "image/png", "image/webp"], true) ||
            $dimensions === false ||
            $dimensions["mime"] !== $type ||
            $dimensions[0] * $dimensions[1] > 40000000
        ) {
            $errors[] = "Usa una imagen JPEG, PNG o WebP válida de hasta 40 megapíxeles.";
        } else {
            $imageData = file_get_contents($image["tmp_name"]);
            if ($imageData === false) {
                throw new RuntimeException("No se pudo leer la imagen subida.");
            }
            $imageType = $type;
            $thumbnailData = newsletterThumbnail($imageData);
            if ($thumbnailData === null) {
                $errors[] = "No se pudo procesar la imagen. Usa un archivo JPEG, PNG o WebP válido.";
            }
        }
    }

    if (!$errors) {
        $newPaths = [];
        $oldPaths = [];
        $commitAttempted = false;
        $db->beginTransaction();
        try {
            if ($id) {
                $query = $db->prepare("SELECT image_path, thumbnail_path FROM newsletter_articles WHERE id = ? FOR UPDATE");
                $query->execute([$id]);
                $oldImage = $query->fetch(PDO::FETCH_ASSOC);
                if (!$oldImage) {
                    $db->rollBack();
                    http_response_code(404);
                    exit("El artículo ya no existe.");
                }
            }

            if ($imageData !== null) {
                $newPaths = newsletterStoreImages($imageData, $imageType, $thumbnailData);
            }
            if ($id && $imageData === null) {
                $query = $db->prepare("UPDATE newsletter_articles SET title = ?, body = ?, publication_date = ?, published = ? WHERE id = ?");
                $query->execute([$title, $body, $publicationDate, (int) $published, $id]);
            } elseif ($id) {
                $query = $db->prepare(
                    "UPDATE newsletter_articles SET title = ?, body = ?, publication_date = ?, published = ?, image_path = ?, thumbnail_path = ? WHERE id = ?",
                );
                $query->execute([$title, $body, $publicationDate, (int) $published, $newPaths[0], $newPaths[1], $id]);
                $oldPaths = [$oldImage["image_path"], $oldImage["thumbnail_path"]];
            } else {
                $query = $db->prepare(
                    "INSERT INTO newsletter_articles (title, body, image_path, thumbnail_path, publication_date, published)
                     SELECT ?, ?, ?, ?, ?, ? = CURRENT_DATE() WHERE ? >= CURRENT_DATE()",
                );
                $query->execute([$title, $body, $newPaths[0], $newPaths[1], $publicationDate, $publicationDate, $publicationDate]);
                if ($query->rowCount() === 0) {
                    $db->rollBack();
                    if (!newsletterRemoveImages($newPaths)) {
                        throw new RuntimeException("No se pudieron eliminar las imágenes del artículo no guardado.");
                    }
                    $minimumDate = $db->query("SELECT CURRENT_DATE()")->fetchColumn();
                    $errors[] = "La fecha de publicación no puede ser anterior a hoy.";
                } else {
                    $newId = (int) $db->lastInsertId();
                    newsletterCreateSlug($db, $newId, $title);
                }
            }
            if (!$errors) {
                $commitAttempted = true;
                $db->commit();
            }
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if (!$commitAttempted && !newsletterRemoveImages($newPaths)) {
                error_log("Newsletter: quedaron imágenes nuevas sin eliminar tras un error.");
            }
            throw $error;
        }
        if (!$errors) {
            $_SESSION["message"] = $id ? "Artículo actualizado." : "Artículo creado.";
            if (!newsletterRemoveImages($oldPaths)) {
                $_SESSION["message"] .= " No se pudieron eliminar todas las imágenes anteriores; contacta con el administrador.";
            }
            adminRedirect("index.php");
        }
    }
    http_response_code(422);
}

adminHeader($id ? "Editar artículo" : "Nuevo artículo");
?>
<a class="back" href="index.php">← Volver a artículos</a>
<div class="page-heading"><div><p class="eyebrow">Newsletter</p><h1><?= $id ? "Editar artículo" : "Nuevo artículo" ?></h1></div></div>
<?php if ($errors): ?>
    <div class="notice error" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form class="card form article-form" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
    <label for="title">Título</label>
    <input id="title" name="title" type="text" maxlength="200" value="<?= h($title) ?>" required>

    <label for="publication_date">Fecha de publicación</label>
    <input id="publication_date" name="publication_date" type="date" min="<?= h($minimumDate) ?>" max="9999-12-31" value="<?= h($publicationDate) ?>" required>

    <?php if ($id): ?>
        <label class="checkbox-label" for="published"><input id="published" name="published" type="checkbox" value="1" <?= $published ? "checked" : "" ?>> Publicado</label>
    <?php else: ?>
        <p class="hint">Los artículos con fecha de hoy se publican al guardarlos. Los de fecha futura quedan sin publicar.</p>
    <?php endif; ?>

    <label for="image">Imagen <?= $id ? "(opcional para conservar la actual)" : "" ?></label>
    <?php if ($id): ?><img class="current-image" src="image.php?id=<?= (int) $id ?>" alt="Imagen actual del artículo"><?php endif; ?>
    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $id ? "" : "required" ?>>
    <p class="hint">JPEG, PNG o WebP. Máximo 4 MB y 40 megapíxeles.</p>

    <label for="body">Texto</label>
    <p class="hint">Puedes dar formato al texto con la barra de herramientas.</p>
    <div class="editor-toolbar" hidden aria-label="Formato del texto">
        <button type="button" data-command="bold" aria-label="Negrita"><strong>N</strong></button>
        <button type="button" data-command="italic" aria-label="Cursiva"><em>C</em></button>
        <button type="button" data-command="underline" aria-label="Subrayado"><u>S</u></button>
        <button type="button" data-command="insertUnorderedList">Lista</button>
        <button type="button" data-command="insertOrderedList">Lista numerada</button>
        <button type="button" data-command="formatBlock" data-value="h2">Título</button>
        <button type="button" data-command="formatBlock" data-value="blockquote">Cita</button>
        <button type="button" data-command="createLink">Enlace</button>
        <button type="button" data-command="removeFormat">Quitar formato</button>
    </div>
    <textarea id="body" name="body" rows="14" required><?= h($body) ?></textarea>
    <div class="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Texto del artículo" hidden></div>
    <div class="actions"><button class="button" type="submit">Guardar artículo</button><a class="button secondary" href="index.php">Cancelar</a></div>
</form>
<?php adminFooter(); ?>
