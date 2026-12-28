<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . "/includes/newsletter-db.php";

if ($argc !== 2 || !filter_var($argv[1], FILTER_VALIDATE_EMAIL) || strlen($argv[1]) > 254) {
    fwrite(STDERR, "Uso: php scripts/newsletter-create-user.php email\n");
    exit(1);
}

fwrite(STDOUT, "Contraseña (mínimo 12 caracteres; se verá al escribirla): ");
$password = fgets(STDIN);
if ($password === false) {
    fwrite(STDERR, "No se pudo leer la contraseña.\n");
    exit(1);
}
$password = rtrim($password, "\r\n");
if (strlen($password) < 12 || strlen($password) > 72) {
    fwrite(STDERR, "La contraseña debe tener entre 12 y 72 bytes.\n");
    exit(1);
}

try {
    $query = newsletterDb()->prepare(
        "INSERT INTO newsletter_users (email, password_hash) VALUES (?, ?)",
    );
    $query->execute([strtolower($argv[1]), password_hash($password, PASSWORD_DEFAULT)]);
    fwrite(STDOUT, "Usuario creado.\n");
} catch (Throwable $error) {
    error_log("Newsletter: error al crear usuario: " . $error->getMessage());
    fwrite(STDERR, "No se pudo crear el usuario. Revisa la configuración y si el email ya existe.\n");
    exit(1);
}
