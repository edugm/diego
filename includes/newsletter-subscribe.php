<?php

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

$locale = is_string($_POST["locale"] ?? null) ? $_POST["locale"] : "es";
require_once __DIR__ . "/locale.php";
require_once __DIR__ . "/newsletter-db.php";

function newsletterResponse(int $code, string $status, string $message): void
{
    http_response_code($code);
    echo json_encode(["status" => $status, "message" => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    newsletterResponse(405, "error", $t["newsletter_error"]);
}

$email = is_string($_POST["email"] ?? null) ? trim($_POST["email"]) : "";
if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    newsletterResponse(422, "error", $t["newsletter_invalid_email"]);
}
if (($_POST["consent"] ?? null) !== "yes") {
    newsletterResponse(422, "error", $t["newsletter_consent_required"]);
}

try {
    $query = newsletterDb()->prepare(
        "INSERT INTO newsletter_subscribers (email, locale) VALUES (?, ?)",
    );
    $query->execute([strtolower($email), $locale]);
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) !== 1062) {
        error_log("Newsletter: error al registrar suscripción: " . $error->getMessage());
        newsletterResponse(503, "error", $t["newsletter_error"]);
    }
} catch (RuntimeException $error) {
    error_log("Newsletter: error al registrar suscripción: " . $error->getMessage());
    newsletterResponse(503, "error", $t["newsletter_error"]);
}
newsletterResponse(200, "success", $t["newsletter_success"]);
