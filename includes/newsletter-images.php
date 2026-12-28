<?php

function newsletterThumbnail(string $data): ?string
{
    if (!extension_loaded("gd") || !function_exists("imagejpeg")) {
        throw new RuntimeException("La extensión GD de PHP con soporte JPEG es necesaria para crear miniaturas.");
    }

    $source = @imagecreatefromstring($data);
    if ($source === false) {
        return null;
    }
    $width = imagesx($source);
    $height = imagesy($source);
    $scale = max(433 / $width, 244 / $height);
    $cropWidth = 433 / $scale;
    $cropHeight = 244 / $scale;
    $thumbnail = imagecreatetruecolor(433, 244);
    if ($thumbnail === false) {
        throw new RuntimeException("No se pudo crear la miniatura.");
    }
    imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 255, 255, 255));
    if (!imagecopyresampled(
        $thumbnail,
        $source,
        0,
        0,
        (int) (($width - $cropWidth) / 2),
        (int) (($height - $cropHeight) / 2),
        433,
        244,
        (int) max(1, round($cropWidth)),
        (int) max(1, round($cropHeight)),
    )) {
        throw new RuntimeException("No se pudo redimensionar la imagen.");
    }

    ob_start();
    try {
        if (!imagejpeg($thumbnail, null, 85)) {
            throw new RuntimeException("No se pudo codificar la miniatura.");
        }
        $data = ob_get_contents();
        if ($data === false) {
            throw new RuntimeException("No se pudo leer la miniatura.");
        }
        return $data;
    } finally {
        ob_end_clean();
    }
}

function newsletterImageFile(string $path): string
{
    if (!preg_match('~\Auploads/newsletter/[a-f0-9]{32}(?:-thumbnail)?\.(?:jpg|png|webp)\z~D', $path)) {
        throw new RuntimeException("Ruta de imagen no válida.");
    }
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace("/", DIRECTORY_SEPARATOR, $path);
}

function newsletterRemoveImages(array $paths): bool
{
    $success = true;
    foreach ($paths as $path) {
        try {
            $file = newsletterImageFile($path);
            if (!is_file($file) || !unlink($file)) {
                throw new RuntimeException("No se pudo eliminar el archivo: " . $path);
            }
        } catch (RuntimeException $error) {
            error_log("Newsletter: " . $error->getMessage());
            $success = false;
        }
    }
    return $success;
}

function newsletterStoreImages(string $image, string $type, string $thumbnail): array
{
    $extensions = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    if (!isset($extensions[$type])) {
        throw new RuntimeException("Formato de imagen no válido.");
    }
    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . "uploads" . DIRECTORY_SEPARATOR . "newsletter";
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException("No se pudo crear el directorio de imágenes.");
    }
    $name = bin2hex(random_bytes(16));
    $paths = [
        "uploads/newsletter/" . $name . "." . $extensions[$type],
        "uploads/newsletter/" . $name . "-thumbnail.jpg",
    ];
    $created = [];
    try {
        foreach ([$image, $thumbnail] as $index => $data) {
            $file = fopen(newsletterImageFile($paths[$index]), "xb");
            if ($file === false) {
                throw new RuntimeException("No se pudo crear el archivo de imagen.");
            }
            $created[] = $paths[$index];
            try {
                $length = strlen($data);
                for ($written = 0; $written < $length; $written += $count) {
                    $count = fwrite($file, substr($data, $written));
                    if ($count === false || $count === 0) {
                        throw new RuntimeException("No se pudo guardar el archivo de imagen completo.");
                    }
                }
                if (!fflush($file)) {
                    throw new RuntimeException("No se pudo finalizar el archivo de imagen.");
                }
            } finally {
                fclose($file);
            }
        }
        return $paths;
    } catch (Throwable $error) {
        if (!newsletterRemoveImages($created)) {
            error_log("Newsletter: quedaron archivos de imagen sin eliminar tras un error.");
        }
        throw $error;
    }
}

function newsletterImage(PDO $db, int $id, bool $thumbnail = false, bool $publishedOnly = false): ?array
{
    $db->beginTransaction();
    try {
        $column = $thumbnail ? "thumbnail_path" : "image_path";
        $publishedCondition = $publishedOnly ? " AND published = 1" : "";
        $query = $db->prepare("SELECT $column AS path FROM newsletter_articles WHERE id = ?$publishedCondition FOR UPDATE");
        $query->execute([$id]);
        $image = $query->fetch(PDO::FETCH_ASSOC);
        if (!$image) {
            $db->commit();
            return null;
        }
        $file = newsletterImageFile($image["path"]);
        $data = file_get_contents($file);
        if ($data === false) {
            throw new RuntimeException("No se pudo leer la imagen: " . $image["path"]);
        }
        $types = ["jpg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
        $image = ["image_data" => $data, "image_type" => $types[pathinfo($file, PATHINFO_EXTENSION)]];
        $db->commit();
        return $image;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function newsletterSendImage(array $image): void
{
    header("Content-Type: " . $image["image_type"]);
    header("X-Content-Type-Options: nosniff");
    echo $image["image_data"];
}
