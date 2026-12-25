<?php
$locale = isset($locale) ? $locale : "es";
include __DIR__ . "/includes/locale.php";

$formStatus = null;
$formMessage = "";
$recipientEmail = "paya.diego@gmail.com";

require_once __DIR__ . "/includes/phpmailer.php";

function sanitizeFormValue($value)
{
    return trim(strip_tags($value));
}

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["form"] ?? "") !== "booking"
) {
    $recaptchaResponse = $_POST["g-recaptcha-response"] ?? "";
    $secretKey = "6Lc830stAAAAALZRO8nb37va-4NRswrkqoeTXqJo";

    if (!$recaptchaResponse) {
        $formStatus = "error";
        $formMessage = "Completa el captcha antes de enviar el formulario.";
    } else {
        $verifyUrl = "https://www.google.com/recaptcha/api/siteverify";
        $data = http_build_query([
            "secret" => $secretKey,
            "response" => $recaptchaResponse,
            "remoteip" => $_SERVER["REMOTE_ADDR"] ?? "",
        ]);

        $options = [
            "http" => [
                "header" =>
                    "Content-type: application/x-www-form-urlencoded\r\n",
                "method" => "POST",
                "content" => $data,
                "timeout" => 10,
            ],
        ];

        $context = stream_context_create($options);
        $result = @file_get_contents($verifyUrl, false, $context);
        $response = $result ? json_decode($result, true) : null;

        if (!empty($response["success"])) {
            $name = sanitizeFormValue($_POST["name"] ?? "");
            $subject = sanitizeFormValue($_POST["subject"] ?? "");
            $phone = sanitizeFormValue($_POST["phone"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $classDate = sanitizeFormValue($_POST["class_date"] ?? "");
            $classTime = sanitizeFormValue($_POST["class_time"] ?? "");

            $errors = [];

            if ($name === "") {
                $errors[] = "El nombre es obligatorio.";
            }

            if ($subject === "") {
                $errors[] = "El asunto es obligatorio.";
            }

            if ($phone === "") {
                $errors[] = "El teléfono es obligatorio.";
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Introduce un email válido.";
            }

            if ($classDate === "") {
                $errors[] = "Selecciona un día para la clase.";
            }

            if ($classTime === "") {
                $errors[] = "Selecciona una hora para la clase.";
            }

            if ($errors) {
                $formStatus = "error";
                $formMessage = implode(" ", $errors);
            } else {
                $sendResult = sendContactEmail([
                    "subject" => $subject,
                    "name" => $name,
                    "phone" => $phone,
                    "email" => $email,
                    "class_date" => $classDate,
                    "class_time" => $classTime,
                ]);

                if ($sendResult["success"]) {
                    $formStatus = "success";
                    $formMessage = $sendResult["message"];
                } else {
                    $formStatus = "error";
                    $formMessage = $sendResult["message"];
                }
            }
        } else {
            $formStatus = "error";
            $formMessage =
                "Error en la verificación del captcha. Intenta de nuevo.";
        }
    }
}

$is_home = true;
include __DIR__ . "/includes/header.php";
?>

<main>
    <section id="hero" class="hero hero--home section">
        <div class="hero-content">
            <div class="hero-home-main">
                <h1 class="hero-home-title">
                    <span class="hero-home-title-content">
                        <span class="hero-home-location">Dénia</span>
                        <span class="hero-home-word">Movent</span>
                        <span class="hero-home-word">Studio</span>
                        <span
                            class="hero-home-values"><?= htmlspecialchars(
                                $t["proposal_card_3_title"] .
                                    " _ " .
                                    $t["proposal_card_1_title"] .
                                    " _ " .
                                    $t["proposal_card_2_title"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></span>
                    </span>
                </h1>
                <div class="hero-home-logo" aria-hidden="true">
                    <?php include __DIR__ .
                        "/assets/logos/logo-blanco-vector.svg"; ?>
                </div>
            </div>
            <div class="hero-actions">
                <a href="#contacto" class="btn hero-reserve-btn"><?php echo $t[
                    "hero_cta_primary"
                ]; ?></a>
                <a href="#clases" class="btn btn--ghost"><?php echo $t[
                    "hero_cta_secondary"
                ]; ?></a>
            </div>
        </div>
    </section>

    <?php include __DIR__ . "/includes/classes.php"; ?>
    <?php include __DIR__ . "/includes/our_values.php"; ?>
    <?php include __DIR__ . "/includes/longevity.php"; ?>
    <?php include __DIR__ . "/includes/events.php"; ?>
    <?php include __DIR__ . "/includes/contact.php"; ?>
    <?php include __DIR__ . "/includes/blog.php"; ?>
    <?php include __DIR__ . "/includes/footer.php"; ?>
</main>