<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
adminStart();
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Método no permitido.");
}
adminCsrf();
$_SESSION = [];
session_destroy();
setcookie(session_name(), "", [
    "expires" => time() - 3600,
    "path" => "/admin",
    "secure" => session_get_cookie_params()["secure"],
    "httponly" => true,
    "samesite" => "Strict",
]);
adminRedirect("login.php");
