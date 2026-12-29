<?php

if (function_exists("curl_init")) {
    throw new RuntimeException(
        "Run this test with php -n tests/brevo_booking.php.",
    );
}

define("CURLOPT_POST", 1);
define("CURLOPT_RETURNTRANSFER", 2);
define("CURLOPT_CONNECTTIMEOUT", 3);
define("CURLOPT_TIMEOUT", 4);
define("CURLOPT_HTTPHEADER", 5);
define("CURLOPT_POSTFIELDS", 6);
define("CURLINFO_HTTP_CODE", 7);

if (!function_exists("curl_init")) {
    function curl_init($url)
    {
        $GLOBALS["request_url"] = $url;
        return true;
    }

    function curl_setopt_array($curl, $options)
    {
        $GLOBALS["request_options"] = $options;
        return $GLOBALS["mock_configured"] ?? true;
    }

    function curl_exec($curl)
    {
        $GLOBALS["mock_calls"] = ($GLOBALS["mock_calls"] ?? 0) + 1;
        return $GLOBALS["mock_response"];
    }

    function curl_getinfo($curl, $option)
    {
        return $GLOBALS["mock_status"];
    }

    function curl_close($curl) {}
}

if (!function_exists("mb_substr")) {
    function mb_substr($string, $start, $length = null)
    {
        return substr($string, $start, $length);
    }
}

function check($condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

putenv("BREVO_CONTACT_API_KEY=test-key");
putenv("BREVO_CONTACT_FROM_EMAIL=sender@example.test");
putenv("BREVO_CONTACT_FROM_NAME=Test sender");
putenv("BREVO_CONTACT_RECIPIENT=recipient@example.test");
putenv("BREVO_CONTACT_SANDBOX=0");

require_once __DIR__ . "/../includes/booking-handler.php";

$data = [
    "class" => "Clase",
    "level" => "Nivel",
    "day" => "Día",
    "slot" => "Mañana",
    "name" => "Cliente",
    "email" => "client@example.test",
];
$GLOBALS["mock_status"] = 201;
$GLOBALS["mock_response"] = '{"messageId":"test-id"}';
check(sendBookingEmail($data), "A successful Brevo response should succeed.");
check(
    $GLOBALS["request_url"] === "https://api.brevo.com/v3/smtp/email",
    "Unexpected Brevo endpoint.",
);
$options = $GLOBALS["request_options"];
$payload = json_decode($options[CURLOPT_POSTFIELDS], true);
check(!isset($payload["headers"]), "Real sends should not enable sandbox.");
check(
    in_array("api-key: test-key", $options[CURLOPT_HTTPHEADER], true),
    "Missing API key header.",
);
check(
    $payload["sender"] === [
        "email" => "sender@example.test",
        "name" => "Test sender",
    ],
    "Unexpected sender.",
);
check(
    $payload["to"] === [["email" => "recipient@example.test"]],
    "Unexpected recipient.",
);
check(
    $payload["replyTo"] === [
        "email" => "client@example.test",
        "name" => "Cliente",
    ],
    "Unexpected reply-to.",
);
check(
    str_contains($payload["textContent"], "Clase: Clase\n"),
    "Missing booking details.",
);

putenv("BREVO_CONTACT_SANDBOX=1");
check(sendBookingEmail($data), "A sandbox request should succeed.");
$payload = json_decode($GLOBALS["request_options"][CURLOPT_POSTFIELDS], true);
check(
    $payload["headers"] === ["X-Sib-Sandbox" => "drop"],
    "Sandbox mode should be sent in the message headers.",
);
putenv("BREVO_CONTACT_SANDBOX=invalid");
$GLOBALS["request_options"] = null;
check(!sendBookingEmail($data), "Invalid sandbox configuration should fail.");
check(
    $GLOBALS["request_options"] === null,
    "Invalid configuration must not send a request.",
);
putenv("BREVO_CONTACT_SANDBOX=0");

$data["name"] = "-";
check(sendBookingEmail($data), "An unnamed booking should succeed.");
$payload = json_decode($GLOBALS["request_options"][CURLOPT_POSTFIELDS], true);
check(
    $payload["replyTo"] === ["email" => "client@example.test"],
    "Unexpected unnamed reply-to.",
);

$GLOBALS["mock_status"] = 401;
check(!sendBookingEmail($data), "A rejected request should fail.");
$GLOBALS["mock_status"] = 201;
$GLOBALS["mock_response"] = false;
check(!sendBookingEmail($data), "A connection failure should fail.");
$GLOBALS["mock_response"] = "{}";
check(!sendBookingEmail($data), "A response without a message ID should fail.");
$GLOBALS["mock_configured"] = false;
check(!sendBookingEmail($data), "A configuration failure should fail.");
$GLOBALS["mock_configured"] = true;

if (getenv("CONTACT_TEST_DB") !== "1") {
    echo "Brevo booking checks passed; contact database checks skipped.\n";
    exit();
}
if (!preg_match("/(?:test|prueba)/i", getenv("DB_NAME") ?: "")) {
    throw new RuntimeException(
        "Contact integration checks require a disposable test database.",
    );
}
$db = newsletterDb();
if (
    $db->query("SHOW TABLES LIKE 'contact_requests'")->fetchColumn() !== false
) {
    throw new RuntimeException(
        "The disposable database already contains contact_requests.",
    );
}
$db->exec(
    "CREATE TABLE contact_requests (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(254) NOT NULL,
        class_name VARCHAR(100) NULL,
        level VARCHAR(100) NULL,
        preferred_day DATE NULL,
        time_slot VARCHAR(100) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
);
$db->exec(
    "INSERT INTO contact_requests (name, email, class_name, level, preferred_day, time_slot)
     VALUES ('Test', 'test@example.test', 'Fuerza', 'Nivel', '2027-01-04', 'Mañana')",
);
$db->exec(
    file_get_contents(
        __DIR__ . "/../database/contact-requests-remove-personal-data.sql",
    ),
);
$columns = $db
    ->query("SHOW COLUMNS FROM contact_requests")
    ->fetchAll(PDO::FETCH_COLUMN);
check(
    !in_array("name", $columns, true) && !in_array("email", $columns, true),
    "Migration must remove personal data columns.",
);
$migrated = $db
    ->query(
        "SELECT class_name, level, preferred_day, time_slot FROM contact_requests",
    )
    ->fetch(PDO::FETCH_ASSOC);
check(
    $migrated === [
        "class_name" => "Fuerza",
        "level" => "Nivel",
        "preferred_day" => "2027-01-04",
        "time_slot" => "Mañana",
    ],
    "Migration must preserve the other contact fields.",
);
$db->exec("DROP TABLE contact_requests");
$db->exec(file_get_contents(__DIR__ . "/../database/contact-requests.sql"));

require __DIR__ . "/../includes/locale.php";
$days = bookingOpenDays();
$day = array_key_first($days);
$post = [
    "email" => "client@example.test",
    "name" => " <b>Cliente</b> ",
    "class" => "fuerza",
    "level" => "antes",
    "day" => $day,
    "slot" => "manana",
];
$expectedContact = [
    "class_name" => $translations["es"]["booking_classes"]["fuerza"],
    "level" => $translations["es"]["booking_levels"]["antes"],
    "preferred_day" => $day,
    "time_slot" => implode(" ", $translations["es"]["booking_slots"]["manana"]),
];
$GLOBALS["mock_response"] = '{"messageId":"test-id"}';
foreach (["es", "en"] as $language) {
    $result = processBookingSubmission(
        $post,
        $translations,
        $translations[$language],
        $days,
    );
    check(
        $result["status"] === "success",
        "A booking should succeed for $language.",
    );
    check(
        $result["message"] === $translations[$language]["booking_ok"],
        "Unexpected success message.",
    );
    $payload = json_decode(
        $GLOBALS["request_options"][CURLOPT_POSTFIELDS],
        true,
    );
    check(
        $payload["replyTo"] === [
            "email" => "client@example.test",
            "name" => "Cliente",
        ],
        "The email must still include the contact details.",
    );

    $GLOBALS["mock_status"] = 401;
    $result = processBookingSubmission(
        $post,
        $translations,
        $translations[$language],
        $days,
    );
    check(
        $result["status"] === "error" && $result["http_status"] === 502,
        "A rejected booking should fail.",
    );
    check(
        $result["message"] === $translations[$language]["booking_err_send"],
        "Unexpected failure message.",
    );
    $GLOBALS["mock_status"] = 201;
}

check(
    (int) $db->query("SELECT COUNT(*) FROM contact_requests")->fetchColumn() ===
        0,
    "Sending email must not save a contact.",
);
$calls = $GLOBALS["mock_calls"];
$result = saveBookingSubmission(
    $post,
    $translations,
    $translations["es"],
    $days,
);
check($result["status"] === "success", "Contact storage should succeed.");
$saved = $db
    ->query(
        "SELECT class_name, level, preferred_day, time_slot FROM contact_requests",
    )
    ->fetch(PDO::FETCH_ASSOC);
check($saved === $expectedContact, "Unexpected stored contact.");
check($GLOBALS["mock_calls"] === $calls, "Saving must not send email.");

$count = (int) $db
    ->query("SELECT COUNT(*) FROM contact_requests")
    ->fetchColumn();
$result = processBookingSubmission(
    ["email" => "bad"],
    $translations,
    $translations["es"],
    $days,
);
check($result["http_status"] === 422, "Invalid email must be rejected.");
$result = processBookingSubmission(
    ["website" => "spam"],
    $translations,
    $translations["es"],
    $days,
);
check(
    $result["status"] === "success",
    "The honeypot response should remain unchanged.",
);
saveBookingSubmission(
    ["email" => "bad"],
    $translations,
    $translations["es"],
    $days,
);
saveBookingSubmission(
    ["website" => "spam"],
    $translations,
    $translations["es"],
    $days,
);
check(
    (int) $db->query("SELECT COUNT(*) FROM contact_requests")->fetchColumn() ===
        $count && $GLOBALS["mock_calls"] === $calls,
    "Invalid and honeypot requests must not be stored or sent.",
);

$_SERVER["REQUEST_METHOD"] = "POST";
$_POST = $post + ["form" => "booking", "locale" => "es"];
$locale = "es";
$t = $translations["es"];
ob_start();
include __DIR__ . "/../includes/booking-submit.php";
$response = json_decode(ob_get_clean(), true);
check(
    $response === ["status" => "success", "message" => $t["booking_ok"]],
    "The JavaScript form should receive the success response.",
);

ob_start();
include __DIR__ . "/../includes/booking-save.php";
$response = json_decode(ob_get_clean(), true);
check($response["status"] === "success", "The save endpoint should succeed.");

$db->exec("DROP TABLE contact_requests");
$calls = $GLOBALS["mock_calls"];
$result = saveBookingSubmission(
    $post,
    $translations,
    $translations["es"],
    $days,
);
check($result["http_status"] === 503, "A database failure should be reported.");
check(
    $GLOBALS["mock_calls"] === $calls,
    "The save operation must not call Brevo.",
);
$result = processBookingSubmission(
    $post,
    $translations,
    $translations["es"],
    $days,
);
check(
    $result["status"] === "success",
    "Email must succeed when the database fails.",
);
check(
    $GLOBALS["mock_calls"] === $calls + 1,
    "Email must be attempted after a database failure.",
);

ob_start();
include __DIR__ . "/../includes/contact.php";
$html = ob_get_clean();
check(
    str_contains(
        $html,
        htmlspecialchars($t["booking_ok"], ENT_QUOTES, "UTF-8"),
    ),
    "The non-JavaScript form should show the email result when storage fails.",
);

echo "Brevo booking checks passed.\n";
