<?php

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "status" => "error",
        "message" => "Method not allowed.",
    ]);
    exit;
}

$locale = is_string($_POST["locale"] ?? null) ? $_POST["locale"] : "es";
require_once __DIR__ . "/locale.php";
require_once __DIR__ . "/phpmailer.php";
require_once __DIR__ . "/booking-handler.php";

if (($_POST["form"] ?? "") !== "booking") {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Invalid form submission.",
    ]);
    exit;
}

$result = processBookingSubmission(
    $_POST,
    $translations,
    $t,
    bookingOpenDays(),
);
http_response_code($result["http_status"] ?? 200);
echo json_encode(
    ["status" => $result["status"], "message" => $result["message"]],
    JSON_UNESCAPED_UNICODE,
);
