<?php

if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit();
}

require_once dirname(__DIR__) . "/includes/newsletter-db.php";
require_once dirname(__DIR__) . "/includes/newsletter-daily.php";
require_once dirname(__DIR__) . "/includes/newsletter-brevo.php";

try {
    $config = newsletterBrevoConfig();
    $request = static fn(
        string $method,
        string $path,
        ?array $payload,
    ): array => newsletterBrevoRequest($config, $method, $path, $payload);
    $run = static fn(): string => newsletterRunDaily(
        newsletterDb(),
        static fn(array $summaries): array => newsletterBrevoPrepare(
            $summaries,
            $request,
        ),
        static fn(
            string $date,
            string $locale,
            array $summary,
            int $listId,
        ): int => newsletterBrevoCreateCampaign(
            $request,
            $config,
            $date,
            $locale,
            $summary,
            $listId,
        ),
        static fn(int $id) => newsletterBrevoSendCampaign($request, $id),
        static fn(int $id): string => newsletterBrevoCampaignStatus(
            $request,
            $id,
        ),
    );
    $message = $run();
    for (
        $attempt = 0;
        $message === NEWSLETTER_DAILY_PENDING && $attempt < 12;
        $attempt++
    ) {
        sleep(5);
        $message = $run();
    }
    fwrite(STDOUT, $message . PHP_EOL);
} catch (Throwable $error) {
    error_log("Newsletter diaria: " . $error->getMessage());
    fwrite(
        STDERR,
        "No se pudo procesar la newsletter. Revisa los registros." . PHP_EOL,
    );
    exit(1);
}
