<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$composerAutoload = dirname(__DIR__) . "/vendor/autoload.php";
if (!is_file($composerAutoload)) {
    throw new RuntimeException(
        "Composer dependencies are missing. Run composer install.",
    );
}
require_once $composerAutoload;

function mailSetting(string $name, string $default = ""): string
{
    static $localConfig;

    $environmentValue = getenv($name);
    if ($environmentValue !== false && $environmentValue !== "") {
        return $environmentValue;
    }

    if ($localConfig === null) {
        $localConfigPath = dirname(__DIR__) . "/.env.local";
        $localConfig = [];

        if (is_file($localConfigPath)) {
            $parsedConfig = parse_ini_file(
                $localConfigPath,
                false,
                INI_SCANNER_RAW,
            );
            if ($parsedConfig === false) {
                error_log("Unable to parse .env.local mail configuration.");
            } else {
                $localConfig = $parsedConfig;
            }
        }
    }

    $value = $localConfig[$name] ?? "";
    return is_string($value) && $value !== "" ? $value : $default;
}

function sendConfiguredEmail(
    string $subject,
    string $body,
    string $replyToEmail,
    string $replyToName = "",
): bool {
    $host = mailSetting("SMTP_HOST", "smtp.gmail.com");
    $username = mailSetting("SMTP_USERNAME", "eduguillemmoreno@gmail.com");
    $password = mailSetting("SMTP_PASSWORD");
    $port = filter_var(
        mailSetting("SMTP_PORT", "587"),
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1, "max_range" => 65535]],
    );
    $encryption = strtolower(mailSetting("SMTP_ENCRYPTION", "tls"));
    $senderEmail = mailSetting("MAIL_FROM_EMAIL", $username);
    $recipientEmail = mailSetting(
        "MAIL_RECIPIENT",
        "eduguillemmoreno@gmail.com",
    );

    if ($password === "") {
        error_log("Email delivery failed: SMTP_PASSWORD is not configured.");
        return false;
    }
    if ($port === false || !in_array($encryption, ["tls", "ssl"], true)) {
        error_log("Email delivery failed: invalid SMTP port or encryption.");
        return false;
    }
    if (
        !filter_var($username, FILTER_VALIDATE_EMAIL) ||
        !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) ||
        !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)
    ) {
        error_log("Email delivery failed: invalid mail address configuration.");
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->SMTPSecure =
            $encryption === "ssl"
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;
        $mail->CharSet = "UTF-8";
        $mail->setFrom($senderEmail, "Web Movent");
        $mail->addAddress($recipientEmail);
        $mail->addReplyTo($replyToEmail, $replyToName);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = $body;
        $mail->send();

        return true;
    } catch (Exception $e) {
        error_log("Email delivery failed: " . $e->getMessage());
        return false;
    }
}

function sendContactEmail(array $data): array
{
    $subject = "Nuevo mensaje web: " . ($data["subject"] ?? "Sin asunto");
    $body = "Nuevo mensaje recibido desde la web.\n\n";
    $body .= "Asunto: {$data["subject"]}\n";
    $body .= "Nombre: {$data["name"]}\n";
    $body .= "Teléfono: {$data["phone"]}\n";
    $body .= "Email: {$data["email"]}\n";
    $body .= "Día: {$data["class_date"]}\n";
    $body .= "Hora: {$data["class_time"]}\n";

    $sent = sendConfiguredEmail(
        $subject,
        $body,
        $data["email"],
        $data["name"],
    );

    return $sent
        ? [
            "success" => true,
            "message" =>
                "Tu mensaje se ha enviado correctamente. Te responderemos pronto.",
        ]
        : [
            "success" => false,
            "message" => "No se ha podido enviar el mensaje. Inténtalo de nuevo.",
        ];
}

function sendBookingEmail(array $data): bool
{
    $body = "Nueva solicitud de clase desde la web.\n\n";
    $body .= "Clase: {$data["class"]}\n";
    $body .= "Nivel: {$data["level"]}\n";
    $body .= "Día: {$data["day"]}\n";
    $body .= "Franja: {$data["slot"]}\n";
    $body .= "Nombre: {$data["name"]}\n";
    $body .= "Email: {$data["email"]}\n";

    return sendConfiguredEmail(
        "Nueva solicitud de clase",
        $body,
        $data["email"],
        $data["name"],
    );
}
