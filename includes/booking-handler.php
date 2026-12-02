<?php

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

function processBookingSubmission(
    array $post,
    array $translations,
    array $messages,
    array $days,
): array {
    $email = is_string($post["email"] ?? null)
        ? trim($post["email"])
        : "";

    if (!empty($post["website"])) {
        return ["status" => "success", "message" => $messages["booking_ok"]];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [
            "status" => "error",
            "message" => $messages["booking_err_email"],
            "http_status" => 422,
        ];
    }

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

    $sent = sendBookingEmail([
        "class" => $spanish["booking_classes"][$class] ?? "-",
        "level" => $spanish["booking_levels"][$level] ?? "-",
        "day" => $dayText ?: "-",
        "slot" => isset($spanish["booking_slots"][$slot])
            ? implode(" ", $spanish["booking_slots"][$slot])
            : "-",
        "name" => mb_substr(trim(strip_tags($name)), 0, 100) ?: "-",
        "email" => $email,
    ]);

    return $sent
        ? ["status" => "success", "message" => $messages["booking_ok"]]
        : [
            "status" => "error",
            "message" => $messages["booking_err_send"],
            "http_status" => 502,
        ];
}
