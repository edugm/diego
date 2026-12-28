<?php

require_once dirname(__DIR__) . "/includes/newsletter-admin.php";
$db = adminStart();
if (!empty($_SESSION["user_id"])) {
    adminRedirect("index.php");
}

$error = "";
$email = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    adminCsrf();
    $email = is_string($_POST["email"] ?? null) ? trim($_POST["email"]) : "";
    $password = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || strlen($password) > 72) {
        $error = "Email o contraseña incorrectos.";
    } else {
        $email = strtolower($email);
        $key = hash("sha256", $email);
        $now = time();
        $query = $db->prepare("DELETE FROM newsletter_login_attempts WHERE first_attempt < ?");
        $query->execute([$now - 900]);
        $query = $db->prepare(
            "INSERT INTO newsletter_login_attempts (email_hash, attempts, first_attempt)
             VALUES (?, 1, ?)
             ON DUPLICATE KEY UPDATE
                attempts = IF(first_attempt < ?, 1, attempts + 1),
                first_attempt = IF(first_attempt < ?, VALUES(first_attempt), first_attempt)",
        );
        $query->execute([$key, $now, $now - 900, $now - 900]);
        $query = $db->prepare("SELECT attempts FROM newsletter_login_attempts WHERE email_hash = ?");
        $query->execute([$key]);
        if ((int) $query->fetchColumn() > 5) {
            http_response_code(429);
            $error = "Demasiados intentos. Espera 15 minutos desde el primer intento.";
        } else {
            $query = $db->prepare("SELECT id, password_hash FROM newsletter_users WHERE email = ?");
            $query->execute([$email]);
            $user = $query->fetch(PDO::FETCH_ASSOC);
            $hash = $user["password_hash"] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if ($user && password_verify($password, $hash)) {
                $query = $db->prepare("DELETE FROM newsletter_login_attempts WHERE email_hash = ?");
                $query->execute([$key]);
                session_regenerate_id(true);
                $_SESSION["user_id"] = (int) $user["id"];
                $_SESSION["csrf"] = bin2hex(random_bytes(32));
                adminRedirect("index.php");
            }
            if (!$user) {
                password_verify($password, $hash);
            }
            $error = "Email o contraseña incorrectos.";
        }
    }
}

adminHeader("Acceso");
?>
<section class="card login">
    <h1>Acceso al panel</h1>
    <p>Introduce tus credenciales para administrar los artículos.</p>
    <?php if ($error !== ""): ?><p class="notice error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="form">
        <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" maxlength="254" value="<?= h($email) ?>" autocomplete="username" required>
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="button" type="submit">Entrar</button>
    </form>
</section>
<?php adminFooter(); ?>
