<?php

require_once __DIR__ . "/brevo.php";
require_once __DIR__ . "/newsletter-db.php";

function bookingOpenDays(): array
{
    date_default_timezone_set("Europe/Madrid");

    $days = [];
    $date = new DateTimeImmutable("tomorrow");
    while (count($days) < 8) {
        if (in_array((int) $date->format("N"), [1, 2, 3, 5], true)) {
            $days[$date->format("Y-m-d")] = $date;
        }
        $date = $date->modify("+1 day");
    }

    return $days;
}

function bookingDayLabel(array $texts, DateTimeImmutable $date): array
{
    return [
        $texts["booking_weekdays"][(int) $date->format("N")] .
        " " .
        $date->format("j"),
        $texts["booking_months"][(int) $date->format("n")],
    ];
}

function bookingValidationResult(array $post, array $messages): ?array
{
    $email = is_string($post["email"] ?? null)
        ? trim($post["email"])
        : "";

    if (!empty($post["website"])) {
        return ["status" => "success", "message" => $messages["booking_ok"]];
    }

    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [
            "status" => "error",
            "message" => $messages["booking_err_email"],
            "http_status" => 422,
        ];
    }
    return null;
}

function bookingSubmissionData(array $post, array $translations, array $days): array
{
    $spanish = $translations["es"];
    $day = is_string($post["day"] ?? null) ? $post["day"] : "";
    $dayText = "";
    if (isset($days[$day])) {
        [$dayName, $month] = bookingDayLabel($spanish, $days[$day]);
        $dayText = "$dayName $month";
    }

    $class = is_string($post["class"] ?? null) ? $post["class"] : "";
    $level = is_string($post["level"] ?? null) ? $post["level"] : "";
    $slot = is_string($post["slot"] ?? null) ? $post["slot"] : "";
    $name = is_string($post["name"] ?? null) ? $post["name"] : "";

    return [
        "class" => $spanish["booking_classes"][$class] ?? null,
        "level" => $spanish["booking_levels"][$level] ?? null,
        "day" => $dayText ?: null,
        "preferred_day" => isset($days[$day]) ? $day : null,
        "slot" => isset($spanish["booking_slots"][$slot])
            ? implode(" ", $spanish["booking_slots"][$slot])
            : null,
        "name" => mb_substr(trim(strip_tags($name)), 0, 100),
        "email" => trim($post["email"]),
    ];
}

function saveBookingSubmission(
    array $post,
    array $translations,
    array $messages,
    array $days,
): array {
    $validation = bookingValidationResult($post, $messages);
    if ($validation !== null) {
        return $validation;
    }

    $data = bookingSubmissionData($post, $translations, $days);

    try {
        $query = newsletterDb()->prepare(
            "INSERT INTO contact_requests (name, email, class_name, level, preferred_day, time_slot)
             VALUES (?, ?, ?, ?, ?, ?)",
        );
        $query->execute([
            $data["name"],
            $data["email"],
            $data["class"],
            $data["level"],
            $data["preferred_day"],
            $data["slot"],
        ]);
    } catch (PDOException | RuntimeException $error) {
        error_log("Contact: no se ha podido guardar la solicitud: " . $error->getMessage());
        return [
            "status" => "error",
            "message" => $messages["booking_err_save"],
            "http_status" => 503,
        ];
    }
    return ["status" => "success", "message" => $messages["booking_ok"]];
}

function processBookingSubmission(
    array $post,
    array $translations,
    array $messages,
    array $days,
): array {
    $validation = bookingValidationResult($post, $messages);
    if ($validation !== null) {
        return $validation;
    }

    $data = bookingSubmissionData($post, $translations, $days);
    $sent = sendBookingEmail([
        "class" => $data["class"] ?? "-",
        "level" => $data["level"] ?? "-",
        "day" => $data["day"] ?? "-",
        "slot" => $data["slot"] ?? "-",
        "name" => $data["name"] ?: "-",
        "email" => $data["email"],
    ]);

    return $sent
        ? ["status" => "success", "message" => $messages["booking_ok"]]
        : [
            "status" => "error",
            "message" => $messages["booking_err_send"],
            "http_status" => 502,
        ];
}
