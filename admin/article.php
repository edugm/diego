<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
require_once dirname(__DIR__) . "/includes/newsletter-slugs.php";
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
    $query = $db->prepare("SELECT id, title, body FROM newsletter_articles WHERE id = ?");
    $query->execute([$id]);
    $article = $query->fetch(PDO::FETCH_ASSOC);
    if (!$article) {
        http_response_code(404);
        exit("Artículo no encontrado.");
    }
}

$title = $article["title"] ?? "";
$body = $article["body"] ?? "";
$errors = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (empty($_POST) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
        http_response_code(413);
        exit("El formulario es demasiado grande. Comprueba el tamaño de la imagen.");
    }
    adminCsrf();
    $title = is_string($_POST["title"] ?? null) ? trim($_POST["title"]) : "";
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
        }
    }

    if (!$errors) {
        $packetLimit = (int) $db->query("SELECT @@SESSION.max_allowed_packet")->fetchColumn();
        $chunkSize = min(512 * 1024, $packetLimit - strlen($title) - strlen($body) - 16384);
        if ($chunkSize <= 0) {
            $errors[] = "El texto supera el límite configurado en la base de datos. Reduce el texto o contacta con el administrador.";
        }
    }

    if (!$errors) {
        $db->beginTransaction();
        try {
            if ($id) {
                $query = $db->prepare("SELECT id FROM newsletter_articles WHERE id = ? FOR UPDATE");
                $query->execute([$id]);
                if (!$query->fetchColumn()) {
                    $db->rollBack();
                    http_response_code(404);
                    exit("El artículo ya no existe.");
                }
            }

            if ($id && $imageData === null) {
                $query = $db->prepare("UPDATE newsletter_articles SET title = ?, body = ? WHERE id = ?");
                $query->execute([$title, $body, $id]);
            } elseif ($id) {
                $query = $db->prepare(
                    "UPDATE newsletter_articles SET title = ?, body = ?, image_data = ?, image_type = ? WHERE id = ?",
                );
                $query->execute([$title, $body, substr($imageData, 0, $chunkSize), $imageType, $id]);
                $query = $db->prepare("DELETE FROM newsletter_image_chunks WHERE article_id = ?");
                $query->execute([$id]);
            } else {
                $query = $db->prepare(
                    "INSERT INTO newsletter_articles (title, body, image_data, image_type) VALUES (?, ?, ?, ?)",
                );
                $query->execute([$title, $body, substr($imageData, 0, $chunkSize), $imageType]);
                $newId = (int) $db->lastInsertId();
                newsletterCreateSlug($db, $newId, $title);
            }
            if ($imageData !== null) {
                $query = $db->prepare(
                    "INSERT INTO newsletter_image_chunks (article_id, chunk_index, data) VALUES (?, ?, ?)",
                );
                for ($offset = $chunkSize, $index = 1; $offset < strlen($imageData); $offset += $chunkSize, $index++) {
                    $query->execute([$id ?? $newId, $index, substr($imageData, $offset, $chunkSize)]);
                }
            }
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
        $_SESSION["message"] = $id ? "Artículo actualizado." : "Artículo creado.";
        adminRedirect("index.php");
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
