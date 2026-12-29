<?php

require_once __DIR__ . "/newsletter-db.php";
require_once __DIR__ . "/newsletter-session.php";
require_once __DIR__ . "/newsletter-content.php";
require_once dirname(__DIR__) . "/vendor/autoload.php";

set_exception_handler(static function (Throwable $error): void {
    error_log("Newsletter: " . $error);
    http_response_code(500);
    exit("No se ha podido completar la operación. Contacta con el administrador.");
});

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}

function adminStart(): PDO
{
    header("Cache-Control: no-store");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: no-referrer");
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
    $db = newsletterDb();
    session_set_save_handler(new NewsletterSessionHandler($db), true);
    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    session_name("newsletter_admin");
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/admin",
        "secure" => (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
            || newsletterSetting("NEWSLETTER_HTTPS") === "1",
        "httponly" => true,
        "samesite" => "Strict",
    ]);
    session_start();
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $db;
}

function adminCsrf(): void
{
    $token = $_POST["csrf"] ?? "";
    if (!is_string($token) || !hash_equals($_SESSION["csrf"], $token)) {
        http_response_code(403);
        exit("La sesión del formulario ha caducado. Recarga la página.");
    }
}

function adminRedirect(string $path): void
{
    header("Location: " . $path, true, 303);
    exit;
}

function adminRequireLogin(): void
{
    if (empty($_SESSION["user_id"])) {
        adminRedirect("login.php");
    }
    $query = newsletterDb()->prepare("SELECT 1 FROM newsletter_users WHERE id = ?");
    $query->execute([$_SESSION["user_id"]]);
    if (!$query->fetchColumn()) {
        $_SESSION = [];
        session_destroy();
        adminRedirect("login.php");
    }
}

function adminHeader(string $title): void
{
    ?><!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($title) ?> | Movent</title>
    <link rel="stylesheet" href="admin.css">
    <script src="editor.js" defer></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php">MOVENT <span>Administración</span></a>
    <?php if (!empty($_SESSION["user_id"])): ?>
        <nav class="admin-nav" aria-label="Administración">
            <a href="index.php">Artículos</a>
            <a href="contacts.php">Contactos</a>
        </nav>
        <form action="logout.php" method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
            <button class="link-button" type="submit">Cerrar sesión</button>
        </form>
    <?php endif; ?>
</header>
<main class="container">
<?php
}

function adminBodyField(string $name, string $label, string $value, bool $required): void
{
    ?>
    <div class="editor-field">
        <label for="<?= h($name) ?>"><?= h($label) ?></label>
        <p class="hint">Puedes dar formato al texto con la barra de herramientas.</p>
        <div class="editor-toolbar" hidden aria-label="Formato del <?= h(mb_strtolower($label, "UTF-8")) ?>">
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
        <textarea id="<?= h($name) ?>" name="<?= h($name) ?>" rows="14" <?= $required ? "required" : "" ?>><?= h($value) ?></textarea>
        <div class="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="<?= h($label) ?> del artículo" hidden></div>
    </div>
<?php
}

function adminFooter(): void
{
    echo "</main></body></html>";
}
