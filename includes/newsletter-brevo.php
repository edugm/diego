<?php

function newsletterBrevoConfig(): array
{
    $key = newsletterSetting("BREVO_NEWSLETTER_API_KEY");
    $sender = newsletterSetting(
        "BREVO_NEWSLETTER_FROM_EMAIL",
        newsletterSetting(
            "BREVO_CONTACT_FROM_EMAIL",
            "eduguillemmoreno@gmail.com",
        ),
    );
    $name = newsletterSetting("BREVO_NEWSLETTER_FROM_NAME", "Movent");
    if ($key === "" || str_contains($key, "\r") || str_contains($key, "\n")) {
        throw new RuntimeException(
            "La clave de Brevo para newsletter no está configurada o no es válida.",
        );
    }
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || $name === "") {
        throw new RuntimeException(
            "El remitente de la newsletter no es válido.",
        );
    }
    if (!function_exists("curl_init")) {
        throw new RuntimeException(
            "La extensión cURL es necesaria para la newsletter.",
        );
    }
    return ["key" => $key, "sender" => ["email" => $sender, "name" => $name]];
}

function newsletterBrevoRequest(
    array $config,
    string $method,
    string $path,
    ?array $payload = null,
): array {
    $curl = curl_init("https://api.brevo.com/v3" . $path);
    if ($curl === false) {
        throw new RuntimeException("No se pudo iniciar la conexión con Brevo.");
    }
    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => [
            "accept: application/json",
            "content-type: application/json",
            "api-key: " . $config["key"],
        ],
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode(
            $payload,
            JSON_THROW_ON_ERROR,
        );
    } elseif ($method === "POST") {
        $options[CURLOPT_POSTFIELDS] = "";
    }
    if (!curl_setopt_array($curl, $options)) {
        curl_close($curl);
        throw new RuntimeException(
            "No se pudo configurar la conexión con Brevo.",
        );
    }
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false) {
        throw new RuntimeException(
            "No se pudo completar una petición a Brevo; su resultado puede ser desconocido.",
        );
    }
    if ($response === "") {
        return [$status, null];
    }
    try {
        $body = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException(
            "Brevo devolvió una respuesta no válida.",
            0,
            $error,
        );
    }
    return [$status, $body];
}

function newsletterBrevoCall(
    callable $request,
    string $method,
    string $path,
    ?array $payload,
    array $expected,
): mixed {
    [$status, $body] = $request($method, $path, $payload);
    if (!in_array($status, $expected, true)) {
        throw new RuntimeException(
            "Brevo rechazó una petición (HTTP " . (int) $status . ").",
        );
    }
    return $body;
}

function newsletterBrevoLists(callable $request): array
{
    $names = ["es" => "Newsletter ES", "en" => "Newsletter EN"];
    $found = [];
    for ($offset = 0; ; $offset += 50) {
        $body = newsletterBrevoCall(
            $request,
            "GET",
            "/contacts/lists?limit=50&offset=" . $offset,
            null,
            [200],
        );
        if (!is_array($body) || !is_array($body["lists"] ?? null)) {
            throw new RuntimeException(
                "Brevo no devolvió las listas esperadas.",
            );
        }
        foreach ($body["lists"] as $list) {
            foreach ($names as $locale => $name) {
                if (($list["name"] ?? null) === $name) {
                    if (
                        isset($found[$locale]) ||
                        !is_int($list["id"] ?? null) ||
                        $list["id"] < 1
                    ) {
                        throw new RuntimeException(
                            "Hay listas de newsletter duplicadas o inválidas en Brevo.",
                        );
                    }
                    $found[$locale] = $list["id"];
                }
            }
        }
        if (count($body["lists"]) < 50) {
            break;
        }
    }
    if (!isset($found["es"], $found["en"]) || $found["es"] === $found["en"]) {
        throw new RuntimeException(
            "Faltan las listas Newsletter ES y Newsletter EN en Brevo.",
        );
    }
    return $found;
}

function newsletterBrevoContactActive(
    array $contact,
    int $target,
    array $lists,
): bool {
    if (
        !is_bool($contact["emailBlacklisted"] ?? null) ||
        !is_array($contact["listIds"] ?? null) ||
        (isset($contact["listUnsubscribed"]) &&
            !is_array($contact["listUnsubscribed"]))
    ) {
        throw new RuntimeException(
            "Brevo devolvió un estado de suscripción no válido.",
        );
    }
    foreach (
        array_merge($contact["listIds"], $contact["listUnsubscribed"] ?? [])
        as $id
    ) {
        if (!is_int($id)) {
            throw new RuntimeException(
                "Brevo devolvió un estado de suscripción no válido.",
            );
        }
    }
    if ($contact["emailBlacklisted"]) {
        return false;
    }
    $unsubscribed = array_intersect(
        $contact["listUnsubscribed"] ?? [],
        array_values($lists),
    );
    if ($unsubscribed) {
        if (
            in_array($target, $contact["listIds"], true) &&
            !in_array($target, $unsubscribed, true)
        ) {
            throw new RuntimeException(
                "Un contacto dado de baja figura activo en otra lista de newsletter; requiere revisión.",
            );
        }
        return false;
    }
    return true;
}

function newsletterBrevoPrepare(array $summaries, callable $request): array
{
    foreach ($summaries as $summary) {
        if (strlen($summary["html"]) >= 1000000) {
            throw new RuntimeException(
                "El resumen supera el tamaño permitido por Brevo.",
            );
        }
    }
    $lists = newsletterBrevoLists($request);
    $known = [];
    $active = [];
    foreach ($lists as $locale => $listId) {
        $allowed = array_fill_keys(
            $summaries[$locale]["recipients"] ?? [],
            true,
        );
        for ($offset = 0; ; $offset += 500) {
            $body = newsletterBrevoCall(
                $request,
                "GET",
                "/contacts/lists/" .
                    $listId .
                    "/contacts?limit=500&offset=" .
                    $offset,
                null,
                [200],
            );
            if (!is_array($body) || !is_array($body["contacts"] ?? null)) {
                throw new RuntimeException(
                    "Brevo no devolvió los contactos de la lista.",
                );
            }
            foreach ($body["contacts"] as $contact) {
                if (
                    !is_array($contact) ||
                    !is_string($contact["email"] ?? null)
                ) {
                    throw new RuntimeException(
                        "Brevo devolvió un contacto no válido.",
                    );
                }
                $email = strtolower($contact["email"]);
                if (!isset($allowed[$email]) || isset($known[$email])) {
                    throw new RuntimeException(
                        "Una lista de Brevo contiene contactos ajenos o duplicados; requiere revisión.",
                    );
                }
                $known[$email] = true;
                $isActive = newsletterBrevoContactActive(
                    $contact,
                    $listId,
                    $lists,
                );
                if (!in_array($listId, $contact["listIds"], true)) {
                    throw new RuntimeException(
                        "La lista de Brevo cambió durante la sincronización; vuelve a intentarlo.",
                    );
                }
                if ($isActive) {
                    $active[$locale] = true;
                }
            }
            if (count($body["contacts"]) < 500) {
                break;
            }
        }
    }
    foreach ($summaries as $locale => $summary) {
        $listId = $lists[$locale];
        foreach ($summary["recipients"] as $email) {
            if (isset($known[$email])) {
                continue;
            }
            [$status, $contact] = $request(
                "GET",
                "/contacts/" . rawurlencode($email),
                null,
            );
            if ($status === 404) {
                newsletterBrevoCall(
                    $request,
                    "POST",
                    "/contacts",
                    [
                        "email" => $email,
                        "listIds" => [$listId],
                        "updateEnabled" => false,
                    ],
                    [201],
                );
                $active[$locale] = true;
                continue;
            }
            if ($status !== 200 || !is_array($contact)) {
                throw new RuntimeException(
                    "No se pudo consultar un contacto en Brevo (HTTP " .
                        (int) $status .
                        ").",
                );
            }
            if (!newsletterBrevoContactActive($contact, $listId, $lists)) {
                continue;
            }
            if (in_array($listId, $contact["listIds"], true)) {
                throw new RuntimeException(
                    "La lista de Brevo cambió durante la sincronización; vuelve a intentarlo.",
                );
            }
            $result = newsletterBrevoCall(
                $request,
                "POST",
                "/contacts/lists/" . $listId . "/contacts/add",
                ["emails" => [$email]],
                [201],
            );
            $success =
                $result["success"] ?? ($result["contacts"]["success"] ?? null);
            $failure =
                $result["failure"] ?? ($result["contacts"]["failure"] ?? []);
            if (
                !is_array($success) ||
                !is_array($failure) ||
                $failure ||
                !in_array($email, $success, true)
            ) {
                throw new RuntimeException(
                    "Brevo no confirmó la incorporación de un suscriptor.",
                );
            }
            $verified = newsletterBrevoCall(
                $request,
                "GET",
                "/contacts/" . rawurlencode($email),
                null,
                [200],
            );
            if (
                !is_array($verified) ||
                !is_array($verified["listIds"] ?? null) ||
                !in_array($listId, $verified["listIds"], true)
            ) {
                throw new RuntimeException(
                    "Brevo no confirmó la lista de un suscriptor.",
                );
            }
            if (newsletterBrevoContactActive($verified, $listId, $lists)) {
                $active[$locale] = true;
            }
        }
    }
    return array_intersect_key($lists, $active);
}

function newsletterBrevoCreateCampaign(
    callable $request,
    array $config,
    string $date,
    string $locale,
    array $summary,
    int $listId,
): int {
    $body = newsletterBrevoCall(
        $request,
        "POST",
        "/emailCampaigns",
        [
            "name" => "Movent newsletter " . $date . " " . strtoupper($locale),
            "sender" => $config["sender"],
            "subject" => $summary["subject"],
            "htmlContent" => $summary["html"],
            "recipients" => ["listIds" => [$listId]],
        ],
        [201],
    );
    if (!is_array($body) || !is_int($body["id"] ?? null) || $body["id"] < 1) {
        throw new RuntimeException(
            "Brevo no devolvió un identificador de campaña válido.",
        );
    }
    return $body["id"];
}

function newsletterBrevoSendCampaign(callable $request, int $id): void
{
    newsletterBrevoCall(
        $request,
        "POST",
        "/emailCampaigns/" . $id . "/sendNow",
        null,
        [204],
    );
}

function newsletterBrevoCampaignStatus(callable $request, int $id): string
{
    $body = newsletterBrevoCall(
        $request,
        "GET",
        "/emailCampaigns/" . $id . "?excludeHtmlContent=true",
        null,
        [200],
    );
    if (!is_array($body) || !is_string($body["status"] ?? null)) {
        throw new RuntimeException(
            "Brevo no devolvió el estado de la campaña.",
        );
    }
    return $body["status"];
}
