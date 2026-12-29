<?php

require_once dirname(__DIR__) . "/includes/newsletter-db.php";
require_once dirname(__DIR__) . "/includes/newsletter-daily.php";

function dailyCheck(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function dailyExpectFailure(callable $run, string $expected): void
{
    try {
        $run();
    } catch (RuntimeException $error) {
        dailyCheck(
            str_contains($error->getMessage(), $expected),
            "Unexpected failure: " . $error->getMessage(),
        );
        return;
    }
    throw new RuntimeException("Expected failure: " . $expected);
}

$db = newsletterDb();
$name = (string) $db->query("SELECT DATABASE()")->fetchColumn();
dailyCheck(
    stripos($name, "test") !== false || stripos($name, "prueba") !== false,
    "Use a disposable test database.",
);
foreach (
    ["newsletter_articles", "newsletter_subscribers", "newsletter_daily_runs"]
    as $table
) {
    dailyCheck(
        (int) $db->query("SELECT COUNT(*) FROM " . $table)->fetchColumn() === 0,
        "Test database must be empty.",
    );
}
$date = $db->query("SELECT CURRENT_DATE()")->fetchColumn();
$ids = [];
$subscriberIds = [];
$calls = [];
$statuses = [];
$prepare = static fn(array $summaries): array => ["es" => 11, "en" => 22];
$create = static function (
    string $runDate,
    string $locale,
    array $summary,
    int $listId,
) use (&$calls, $date): int {
    dailyCheck($runDate === $date, "Wrong run date.");
    dailyCheck(
        $summary["recipients"] === [$locale . "@example.test"],
        "Wrong recipients.",
    );
    dailyCheck(
        str_contains($summary["html"], "{{ unsubscribe }}"),
        "Missing unsubscribe link.",
    );
    foreach (["Ya publicado", "Ayer", "Mañana"] as $excluded) {
        dailyCheck(
            !str_contains($summary["html"], $excluded),
            "Ineligible article included.",
        );
    }
    if ($locale === "es") {
        dailyCheck(
            str_contains($summary["html"], "&lt;Hoy&gt;"),
            "Title not escaped.",
        );
    } else {
        dailyCheck(
            str_contains($summary["html"], "Today") &&
                str_contains($summary["html"], "Segundo"),
            "Translation or fallback missing.",
        );
    }
    $calls[] = "create-" . $locale;
    return $listId + 100;
};
$send = static function (int $id) use (&$calls, &$statuses, $db, &$ids): void {
    $query = $db->prepare(
        "SELECT published FROM newsletter_articles WHERE id = ?",
    );
    $query->execute([$ids[0]]);
    dailyCheck((int) $query->fetchColumn() === 0, "Published before sending.");
    $calls[] = "send-" . $id;
    $statuses[$id] = "queued";
};
$status = static function (int $id) use (&$statuses): string {
    return $statuses[$id] ?? "draft";
};

try {
    dailyCheck(
        newsletterRunDaily($db, $prepare, $create, $send, $status) ===
            "No hay artículos para hoy.",
        "Empty day failed.",
    );
    $insert = $db->prepare(
        "INSERT INTO newsletter_articles (title, title_en, body, body_en, image_path, thumbnail_path, publication_date, published)
         VALUES (?, ?, ?, ?, 'test.jpg', 'test-thumb.jpg', ?, ?)",
    );
    $dates = $db
        ->query(
            "SELECT CURRENT_DATE(), CURRENT_DATE() - INTERVAL 1 DAY, CURRENT_DATE() + INTERVAL 1 DAY",
        )
        ->fetch(PDO::FETCH_NUM);
    foreach (
        [
            ["<Hoy>", "Today", "<p>Texto</p>", "<p>English</p>", $dates[0], 0],
            ["Segundo", null, "<p>Segundo texto</p>", null, $dates[0], 0],
            ["Ya publicado", null, "<p>Publicado</p>", null, $dates[0], 1],
            ["Ayer", null, "<p>Ayer</p>", null, $dates[1], 0],
            ["Mañana", null, "<p>Mañana</p>", null, $dates[2], 0],
        ]
        as $values
    ) {
        $insert->execute($values);
        $ids[] = (int) $db->lastInsertId();
    }
    dailyExpectFailure(
        static fn() => newsletterRunDaily(
            $db,
            $prepare,
            $create,
            $send,
            $status,
        ),
        "No hay suscriptores",
    );
    $subscriber = $db->prepare(
        "INSERT INTO newsletter_subscribers (email, locale) VALUES (?, ?)",
    );
    foreach (
        [["es@example.test", "es"], ["en@example.test", "en"]]
        as $values
    ) {
        $subscriber->execute($values);
        $subscriberIds[] = (int) $db->lastInsertId();
    }

    $previousKey = getenv("BREVO_NEWSLETTER_API_KEY");
    $previousSender = getenv("BREVO_NEWSLETTER_FROM_EMAIL");
    putenv("BREVO_NEWSLETTER_API_KEY=test-key");
    putenv("BREVO_NEWSLETTER_FROM_EMAIL=invalid");
    try {
        $script = dirname(__DIR__) . "/scripts/newsletter-daily.php";
        exec(
            escapeshellarg(PHP_BINARY) .
                " " .
                escapeshellarg($script) .
                " 2>&1",
            $output,
            $exitCode,
        );
        dailyCheck(
            $exitCode !== 0,
            "Invalid sender must fail before any request.",
        );
    } finally {
        putenv(
            $previousKey === false
                ? "BREVO_NEWSLETTER_API_KEY"
                : "BREVO_NEWSLETTER_API_KEY=" . $previousKey,
        );
        putenv(
            $previousSender === false
                ? "BREVO_NEWSLETTER_FROM_EMAIL"
                : "BREVO_NEWSLETTER_FROM_EMAIL=" . $previousSender,
        );
    }
    dailyCheck(
        (int) $db
            ->query("SELECT COUNT(*) FROM newsletter_daily_runs")
            ->fetchColumn() === 0,
        "Invalid configuration created a run.",
    );

    $unavailable = static function (): array {
        throw new RuntimeException("Brevo no disponible.");
    };
    dailyExpectFailure(
        static fn() => newsletterRunDaily(
            $db,
            $unavailable,
            $create,
            $send,
            $status,
        ),
        "Brevo no disponible",
    );
    dailyCheck(
        (int) $db
            ->query("SELECT COUNT(*) FROM newsletter_daily_runs")
            ->fetchColumn() === 0,
        "Preflight failure created a run.",
    );

    $pending = newsletterRunDaily($db, $prepare, $create, $send, $status);
    dailyCheck(
        str_contains($pending, "pendientes"),
        "Queued campaigns must remain pending.",
    );
    dailyCheck(
        $calls === ["create-es", "create-en", "send-111", "send-122"],
        "Campaigns not created and scheduled once.",
    );
    $check = $db->prepare(
        "SELECT published FROM newsletter_articles WHERE id = ?",
    );
    $check->execute([$ids[0]]);
    dailyCheck(
        (int) $check->fetchColumn() === 0,
        "Scheduled campaign published an article.",
    );
    $statuses[111] = "sent";
    $statuses[122] = "in_process";
    dailyCheck(
        str_contains(
            newsletterRunDaily($db, $prepare, $create, $send, $status),
            "pendientes",
        ),
        "Partial completion was not pending.",
    );
    $statuses[122] = "sent";
    dailyCheck(
        newsletterRunDaily($db, $prepare, $create, $send, $status) ===
            "La newsletter de hoy ya se procesó.",
        "Completed campaign was not reconciled.",
    );
    foreach ($ids as $index => $id) {
        $check->execute([$id]);
        dailyCheck(
            (int) $check->fetchColumn() === ($index < 3 ? 1 : 0),
            "Incorrect publication state.",
        );
    }
    dailyCheck(count($calls) === 4, "A completed campaign was resent.");

    $db->prepare(
        "INSERT INTO newsletter_daily_runs (publication_date, status) VALUES (?, 'sending')",
    )->execute([$dates[1]]);
    $db->prepare(
        "INSERT INTO newsletter_daily_run_articles (publication_date, article_id) VALUES (?, ?)",
    )->execute([$dates[1], $ids[3]]);
    $db->prepare(
        "INSERT INTO newsletter_daily_campaigns (publication_date, locale, campaign_id, status) VALUES (?, 'es', 999, 'scheduled')",
    )->execute([$dates[1]]);
    $statuses[999] = "sent";
    newsletterRunDaily($db, $prepare, $create, $send, $status);
    $check->execute([$ids[3]]);
    dailyCheck(
        (int) $check->fetchColumn() === 1,
        "Previous day's sent campaign was not reconciled.",
    );
    $db->prepare(
        "DELETE FROM newsletter_daily_runs WHERE publication_date = ?",
    )->execute([$dates[1]]);

    $db->prepare(
        "DELETE FROM newsletter_daily_runs WHERE publication_date = ?",
    )->execute([$date]);
    $db->prepare(
        "UPDATE newsletter_articles SET published = 0 WHERE id IN (?, ?)",
    )->execute([$ids[0], $ids[1]]);
    $statuses = [];
    $failSend = static function (int $id) use (&$statuses): void {
        if ($id === 122) {
            throw new RuntimeException("Resultado incierto.");
        }
        $statuses[$id] = "sent";
    };
    dailyExpectFailure(
        static fn() => newsletterRunDaily(
            $db,
            $prepare,
            $create,
            $failSend,
            $status,
        ),
        "Resultado incierto",
    );
    dailyExpectFailure(
        static fn() => newsletterRunDaily(
            $db,
            $prepare,
            $create,
            $send,
            $status,
        ),
        "requiere revisión manual",
    );
    $check->execute([$ids[0]]);
    dailyCheck(
        (int) $check->fetchColumn() === 0,
        "A partially sent run published an article.",
    );
    echo "Daily newsletter checks passed.\n";
} finally {
    $db->prepare(
        "DELETE FROM newsletter_daily_runs WHERE publication_date = ?",
    )->execute([$date]);
    if (isset($dates[1])) {
        $db->prepare(
            "DELETE FROM newsletter_daily_runs WHERE publication_date = ?",
        )->execute([$dates[1]]);
    }
    $deleteArticle = $db->prepare(
        "DELETE FROM newsletter_articles WHERE id = ?",
    );
    foreach ($ids as $id) {
        $deleteArticle->execute([$id]);
    }
    $deleteSubscriber = $db->prepare(
        "DELETE FROM newsletter_subscribers WHERE id = ?",
    );
    foreach ($subscriberIds as $id) {
        $deleteSubscriber->execute([$id]);
    }
}
