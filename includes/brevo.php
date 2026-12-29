<?php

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

function sendBookingEmail(array $data): bool
{
    $body = "Nueva solicitud de clase desde la web.\n\n";
    $body .= "Clase: {$data["class"]}\n";
    $body .= "Nivel: {$data["level"]}\n";
    $body .= "Día: {$data["day"]}\n";
    $body .= "Franja: {$data["slot"]}\n";
    $body .= "Nombre: {$data["name"]}\n";
    $body .= "Email: {$data["email"]}\n";

    $apiKey = mailSetting("BREVO_CONTACT_API_KEY");
    $senderEmail = mailSetting(
        "BREVO_CONTACT_FROM_EMAIL",
        "eduguillemmoreno@gmail.com",
    );
    $senderName = mailSetting("BREVO_CONTACT_FROM_NAME", "Movent - Sanbox");
    $recipientEmail = mailSetting(
        "BREVO_CONTACT_RECIPIENT",
        "eduguillemmoreno@gmail.com",
    );
    $sandbox = mailSetting("BREVO_CONTACT_SANDBOX", "0");

    if ($apiKey === "") {
        error_log(
            "Booking email failed: BREVO_CONTACT_API_KEY is not configured.",
        );
        return false;
    }
    if (
        !filter_var($senderEmail, FILTER_VALIDATE_EMAIL) ||
        !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)
    ) {
        error_log("Booking email failed: invalid Brevo email configuration.");
        return false;
    }
    if (!in_array($sandbox, ["0", "1"], true)) {
        error_log(
            "Booking email failed: invalid BREVO_CONTACT_SANDBOX setting.",
        );
        return false;
    }

    $replyTo = ["email" => $data["email"]];
    if ($data["name"] !== "-") {
        $replyTo["name"] = $data["name"];
    }
    $message = [
        "sender" => ["email" => $senderEmail, "name" => $senderName],
        "to" => [["email" => $recipientEmail]],
        "replyTo" => $replyTo,
        "subject" => "Nueva solicitud de clase",
        "textContent" => $body,
    ];
    if ($sandbox === "1") {
        $message["headers"] = ["X-Sib-Sandbox" => "drop"];
    }
    $payload = json_encode($message);
    if ($payload === false) {
        error_log("Booking email failed: could not encode the Brevo request.");
        return false;
    }

    if (!function_exists("curl_init")) {
        error_log("Booking email failed: the cURL extension is not available.");
        return false;
    }
    $curl = curl_init("https://api.brevo.com/v3/smtp/email");
    if ($curl === false) {
        error_log("Booking email failed: could not initialize cURL.");
        return false;
    }
    $configured = curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            "accept: application/json",
            "content-type: application/json",
            "api-key: " . $apiKey,
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);
    if (!$configured) {
        curl_close($curl);
        error_log(
            "Booking email failed: could not configure the Brevo request.",
        );
        return false;
    }
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        error_log("Booking email failed: could not connect to Brevo.");
        return false;
    }
    if ($status < 200 || $status >= 300) {
        error_log("Booking email failed: Brevo returned HTTP " . $status . ".");
        return false;
    }

    $result = json_decode($response, true);
    if (
        !is_array($result) ||
        !is_string($result["messageId"] ?? null) ||
        $result["messageId"] === ""
    ) {
        error_log("Booking email failed: invalid Brevo response.");
        return false;
    }
    return true;
}
