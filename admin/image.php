<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
require_once dirname(__DIR__) . "/includes/newsletter-images.php";
$db = adminStart();
adminRequireLogin();
session_write_close();
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if (!$id) {
    http_response_code(400);
    exit("Imagen no válida.");
}
$image = newsletterImage($db, $id, ($_GET["thumbnail"] ?? null) === "1");
if (!$image) {
    http_response_code(404);
    exit("Imagen no encontrada.");
}
newsletterSendImage($image);
