<?php

require_once __DIR__ . "/includes/newsletter-db.php";
require_once __DIR__ . "/includes/newsletter-images.php";

header("Cache-Control: no-store");
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if (!$id) {
    http_response_code(400);
    exit("Imagen no válida.");
}

try {
    $image = newsletterImage(newsletterDb(), $id, ($_GET["thumbnail"] ?? null) === "1", true);
} catch (PDOException | RuntimeException $error) {
    error_log("Newsletter: error al cargar imagen pública: " . $error->getMessage());
    http_response_code(503);
    exit("No se puede cargar la imagen.");
}
if (!$image) {
    http_response_code(404);
    exit("Imagen no encontrada.");
}
newsletterSendImage($image);
