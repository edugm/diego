<?php

$fakeCurl = !function_exists("curl_init");
if ($fakeCurl) {
    define("CURLOPT_CUSTOMREQUEST", 1);
    define("CURLOPT_RETURNTRANSFER", 2);
    define("CURLOPT_CONNECTTIMEOUT", 3);
    define("CURLOPT_TIMEOUT", 4);
    define("CURLOPT_HTTPHEADER", 5);
    define("CURLOPT_POSTFIELDS", 6);
    define("CURLINFO_HTTP_CODE", 7);
    function curl_init($url)
    {
        $GLOBALS["curl_test_url"] = $url;
        return true;
    }
    function curl_setopt_array($curl, $options)
    {
        $GLOBALS["curl_test_options"] = $options;
        return true;
    }
    function curl_exec($curl)
    {
        return $GLOBALS["curl_test_response"];
    }
    function curl_getinfo($curl, $option)
    {
        return $GLOBALS["curl_test_status"];
    }
    function curl_close($curl) {}
}

require_once dirname(__DIR__) . "/includes/newsletter-brevo.php";

function brevoCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function brevoExpectFailure(callable $run, string $message): void
{
    try {
        $run();
    } catch (RuntimeException $error) {
        brevoCheck(
            str_contains($error->getMessage(), $message),
            "Unexpected failure: " . $error->getMessage(),
        );
        return;
    }
    throw new RuntimeException("Expected a failure: " . $message);
}

$contacts = [
    "existing@example.test" => [
        "email" => "existing@example.test",
        "emailBlacklisted" => false,
        "listIds" => [],
    ],
    "blocked@example.test" => [
        "email" => "blocked@example.test",
        "emailBlacklisted" => true,
        "listIds" => [],
    ],
    "unsubscribed@example.test" => [
        "email" => "unsubscribed@example.test",
        "emailBlacklisted" => false,
        "listIds" => [],
        "listUnsubscribed" => [11],
    ],
];
$calls = [];
$request = static function (string $method, string $path, ?array $payload) use (
    &$contacts,
    &$calls,
): array {
    $calls[] = [$method, $path, $payload];
    if ($method === "GET" && $path === "/contacts/lists?limit=50&offset=0") {
        return [
            200,
            [
                "lists" => [
                    ["id" => 11, "name" => "Newsletter ES"],
                    ["id" => 22, "name" => "Newsletter EN"],
                ],
            ],
        ];
    }
    if (
        $method === "GET" &&
        preg_match(
            '~^/contacts/lists/(11|22)/contacts\?limit=500&offset=0$~',
            $path,
            $match,
        )
    ) {
        $id = (int) $match[1];
        return [
            200,
            [
                "contacts" => array_values(
                    array_filter(
                        $contacts,
                        static fn(array $contact): bool => in_array(
                            $id,
                            $contact["listIds"],
                            true,
                        ),
                    ),
                ),
            ],
        ];
    }
    if ($method === "GET" && str_starts_with($path, "/contacts/")) {
        $email = rawurldecode(substr($path, strlen("/contacts/")));
        return isset($contacts[$email])
            ? [200, $contacts[$email]]
            : [404, ["code" => "document_not_found"]];
    }
    if ($method === "POST" && $path === "/contacts") {
        brevoCheck(
            ($payload["updateEnabled"] ?? null) === false,
            "New contacts must not update existing contacts.",
        );
        brevoCheck(
            !array_key_exists("emailBlacklisted", $payload),
            "Must not reset blocklist state.",
        );
        $email = $payload["email"];
        $contacts[$email] = [
            "email" => $email,
            "emailBlacklisted" => false,
            "listIds" => $payload["listIds"],
        ];
        return [201, ["id" => 123]];
    }
    if (
        $method === "POST" &&
        preg_match('~^/contacts/lists/(11|22)/contacts/add$~', $path, $match)
    ) {
        $email = $payload["emails"][0];
        $contacts[$email]["listIds"][] = (int) $match[1];
        return [201, ["contacts" => ["success" => [$email], "failure" => []]]];
    }
    if ($method === "POST" && $path === "/emailCampaigns") {
        brevoCheck(
            $payload["recipients"] === ["listIds" => [11]],
            "Wrong campaign list.",
        );
        brevoCheck(
            $payload["sender"]["email"] === "sender@example.test",
            "Wrong sender.",
        );
        brevoCheck(
            str_contains($payload["htmlContent"], "{{ unsubscribe }}"),
            "Missing unsubscribe link.",
        );
        return [201, ["id" => 99]];
    }
    if ($method === "POST" && $path === "/emailCampaigns/99/sendNow") {
        return [204, null];
    }
    if (
        $method === "GET" &&
        $path === "/emailCampaigns/99?excludeHtmlContent=true"
    ) {
        return [200, ["status" => "sent"]];
    }
    throw new RuntimeException("Unexpected fake request.");
};
$summaries = [
    "es" => [
        "subject" => "Noticias",
        "html" => '<a href="{{ unsubscribe }}">Baja</a>',
        "recipients" => [
            "new@example.test",
            "blocked@example.test",
            "unsubscribed@example.test",
        ],
    ],
    "en" => [
        "subject" => "News",
        "html" => '<a href="{{ unsubscribe }}">Unsubscribe</a>',
        "recipients" => ["existing@example.test"],
    ],
];

$lists = newsletterBrevoPrepare($summaries, $request);
brevoCheck($lists === ["es" => 11, "en" => 22], "Wrong active lists.");
brevoCheck(
    $contacts["new@example.test"]["listIds"] === [11],
    "New subscriber was not added.",
);
brevoCheck(
    $contacts["existing@example.test"]["listIds"] === [22],
    "Existing subscriber was not added.",
);
brevoCheck(
    $contacts["blocked@example.test"]["listIds"] === [],
    "Blocked contact was reactivated.",
);
brevoCheck(
    $contacts["unsubscribed@example.test"]["listIds"] === [],
    "Unsubscribed contact was reactivated.",
);
$count = count($calls);
newsletterBrevoPrepare($summaries, $request);
foreach (array_slice($calls, $count) as $call) {
    brevoCheck(
        $call[0] !== "POST",
        "Repeated synchronization modified contacts.",
    );
}
$config = ["sender" => ["email" => "sender@example.test", "name" => "Movent"]];
$id = newsletterBrevoCreateCampaign(
    $request,
    $config,
    "2026-01-02",
    "es",
    $summaries["es"],
    11,
);
brevoCheck($id === 99, "Wrong campaign ID.");
newsletterBrevoSendCampaign($request, $id);
brevoCheck(
    newsletterBrevoCampaignStatus($request, $id) === "sent",
    "Wrong campaign status.",
);

$contacts["outsider@example.test"] = [
    "email" => "outsider@example.test",
    "emailBlacklisted" => false,
    "listIds" => [11],
];
brevoExpectFailure(
    static fn() => newsletterBrevoPrepare($summaries, $request),
    "contactos ajenos",
);
unset($contacts["outsider@example.test"]);
$contacts["existing@example.test"]["listUnsubscribed"] = [11];
brevoExpectFailure(
    static fn() => newsletterBrevoPrepare($summaries, $request),
    "dado de baja",
);

if ($fakeCurl) {
    $GLOBALS["curl_test_status"] = 201;
    $GLOBALS["curl_test_response"] = '{"id":99}';
    [$httpStatus, $body] = newsletterBrevoRequest(
        ["key" => "test-key"],
        "POST",
        "/emailCampaigns",
        ["subject" => "Test"],
    );
    brevoCheck(
        $httpStatus === 201 && $body === ["id" => 99],
        "Wrong HTTP response.",
    );
    brevoCheck(
        $GLOBALS["curl_test_url"] === "https://api.brevo.com/v3/emailCampaigns",
        "Wrong API host.",
    );
    $options = $GLOBALS["curl_test_options"];
    brevoCheck(
        $options[CURLOPT_CUSTOMREQUEST] === "POST",
        "Wrong HTTP method.",
    );
    brevoCheck(
        in_array("api-key: test-key", $options[CURLOPT_HTTPHEADER], true),
        "Missing API key.",
    );
    brevoCheck(
        json_decode($options[CURLOPT_POSTFIELDS], true) === [
            "subject" => "Test",
        ],
        "Wrong JSON payload.",
    );
    $GLOBALS["curl_test_status"] = 204;
    $GLOBALS["curl_test_response"] = "";
    brevoCheck(
        newsletterBrevoRequest(
            ["key" => "test-key"],
            "POST",
            "/emailCampaigns/99/sendNow",
        ) === [204, null],
        "Wrong empty response.",
    );
    brevoCheck(
        $GLOBALS["curl_test_options"][CURLOPT_POSTFIELDS] === "",
        "Missing empty POST body.",
    );
    $GLOBALS["curl_test_response"] = false;
    brevoExpectFailure(
        static fn() => newsletterBrevoRequest(
            ["key" => "test-key"],
            "GET",
            "/contacts",
            null,
        ),
        "resultado puede ser desconocido",
    );
}

echo "Brevo newsletter checks passed.\n";
