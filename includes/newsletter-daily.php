<?php

const NEWSLETTER_DAILY_PENDING = "Hay campañas pendientes de envío en Brevo; se comprobarán en la próxima ejecución.";

function newsletterDailySummaries(array $articles, array $subscribers): array
{
    $recipients = [];
    foreach ($subscribers as $subscriber) {
        $locale = $subscriber["locale"];
        if (!in_array($locale, ["es", "en"], true)) {
            throw new RuntimeException(
                "Hay suscriptores con un idioma no válido.",
            );
        }
        $recipients[$locale][] = $subscriber["email"];
    }

    $summaries = [];
    foreach ($recipients as $locale => $emails) {
        $heading =
            $locale === "en" ? "Movent newsletter" : "Newsletter de Movent";
        $unsubscribe = $locale === "en" ? "Unsubscribe" : "Darse de baja";
        $html =
            "<!doctype html><html lang=\"" .
            $locale .
            "\"><body><h1>" .
            $heading .
            "</h1>";
        foreach ($articles as $article) {
            $title =
                $locale === "en" && $article["title_en"] !== null
                    ? $article["title_en"]
                    : $article["title"];
            $body =
                $locale === "en" && $article["body_en"] !== null
                    ? $article["body_en"]
                    : $article["body"];
            $html .=
                "<h2>" .
                htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8") .
                "</h2>" .
                $body;
        }
        $html .=
            '<p><a href="{{ unsubscribe }}">' .
            $unsubscribe .
            "</a></p></body></html>";
        $summaries[$locale] = [
            "subject" => $heading,
            "html" => $html,
            "recipients" => $emails,
        ];
    }
    return $summaries;
}

function newsletterReconcileDaily(PDO $db, callable $campaignStatus): bool
{
    $dates = $db
        ->query(
            "SELECT publication_date FROM newsletter_daily_runs WHERE status = 'sending' ORDER BY publication_date",
        )
        ->fetchAll(PDO::FETCH_COLUMN);
    $pending = false;
    foreach ($dates as $date) {
        $query = $db->prepare(
            "SELECT locale, campaign_id, status FROM newsletter_daily_campaigns WHERE publication_date = ? ORDER BY locale",
        );
        $query->execute([$date]);
        $campaigns = $query->fetchAll(PDO::FETCH_ASSOC);
        if (!$campaigns) {
            throw new RuntimeException(
                "Hay un envío anterior sin campañas registradas; requiere revisión manual.",
            );
        }
        $allSent = true;
        foreach ($campaigns as $campaign) {
            if ($campaign["campaign_id"] === null) {
                throw new RuntimeException(
                    "Una campaña anterior tiene un resultado desconocido; requiere revisión manual.",
                );
            }
            if ($campaign["status"] === "sent") {
                continue;
            }
            $status = $campaignStatus((int) $campaign["campaign_id"]);
            if ($status === "sent") {
                $db->prepare(
                    "UPDATE newsletter_daily_campaigns SET status = 'sent' WHERE publication_date = ? AND locale = ?",
                )->execute([$date, $campaign["locale"]]);
            } elseif (
                in_array($status, ["queued", "in_process", "in_review"], true)
            ) {
                $allSent = false;
            } else {
                throw new RuntimeException(
                    "Una campaña anterior no está en curso ni enviada; requiere revisión manual.",
                );
            }
        }
        if (!$allSent) {
            $pending = true;
            continue;
        }
        $db->beginTransaction();
        try {
            $db->prepare(
                "UPDATE newsletter_articles a
                 INNER JOIN newsletter_daily_run_articles r ON r.article_id = a.id
                 SET a.published = 1
                 WHERE r.publication_date = ? AND a.publication_date = ?",
            )->execute([$date, $date]);
            $db->prepare(
                "UPDATE newsletter_daily_runs SET status = 'sent' WHERE publication_date = ?",
            )->execute([$date]);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }
    return !$pending;
}

function newsletterRunDaily(
    PDO $db,
    callable $prepareDelivery,
    callable $createCampaign,
    callable $sendCampaign,
    callable $campaignStatus,
): string {
    $lockName =
        "newsletter-daily-" .
        substr(
            hash(
                "sha256",
                (string) $db->query("SELECT DATABASE()")->fetchColumn(),
            ),
            0,
            32,
        );
    $lock = $db->prepare("SELECT GET_LOCK(?, 0)");
    $lock->execute([$lockName]);
    $acquired = $lock->fetchColumn();
    if ((int) $acquired !== 1) {
        throw new RuntimeException(
            "No se pudo obtener el bloqueo del envío diario.",
        );
    }

    try {
        $date = $db->query("SELECT CURRENT_DATE()")->fetchColumn();
        if (!newsletterReconcileDaily($db, $campaignStatus)) {
            return NEWSLETTER_DAILY_PENDING;
        }
        $existing = $db->prepare(
            "SELECT status FROM newsletter_daily_runs WHERE publication_date = ?",
        );
        $existing->execute([$date]);
        $status = $existing->fetchColumn();
        if ($status === "sent") {
            return "La newsletter de hoy ya se procesó.";
        }
        if ($status !== false) {
            throw new RuntimeException(
                "El envío anterior quedó pendiente de revisión; no se reintentará automáticamente.",
            );
        }

        $query = $db->prepare(
            "SELECT id, title, title_en, body, body_en FROM newsletter_articles
             WHERE publication_date = ? AND published = 0 ORDER BY id",
        );
        $query->execute([$date]);
        $articles = $query->fetchAll(PDO::FETCH_ASSOC);
        if (!$articles) {
            return "No hay artículos para hoy.";
        }

        $subscribers = $db
            ->query(
                "SELECT email, locale FROM newsletter_subscribers ORDER BY id",
            )
            ->fetchAll(PDO::FETCH_ASSOC);
        if (!$subscribers) {
            throw new RuntimeException(
                "No hay suscriptores; no se han enviado ni publicado artículos.",
            );
        }
        $summaries = newsletterDailySummaries($articles, $subscribers);
        $lists = $prepareDelivery($summaries);
        if (!is_array($lists) || !$lists) {
            throw new RuntimeException(
                "No hay suscriptores activos en Brevo; no se han enviado ni publicado artículos.",
            );
        }
        foreach ($lists as $locale => $listId) {
            if (
                !isset($summaries[$locale]) ||
                !is_int($listId) ||
                $listId < 1
            ) {
                throw new RuntimeException(
                    "Las listas de Brevo no son válidas.",
                );
            }
        }

        $db->beginTransaction();
        try {
            $db->prepare(
                "INSERT INTO newsletter_daily_runs (publication_date, status) VALUES (?, 'sending')",
            )->execute([$date]);
            $insert = $db->prepare(
                "INSERT INTO newsletter_daily_run_articles (publication_date, article_id) VALUES (?, ?)",
            );
            foreach ($articles as $article) {
                $insert->execute([$date, $article["id"]]);
            }
            $insertCampaign = $db->prepare(
                "INSERT INTO newsletter_daily_campaigns (publication_date, locale, status) VALUES (?, ?, 'creating')",
            );
            foreach ($lists as $locale => $listId) {
                $insertCampaign->execute([$date, $locale]);
            }
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        $campaigns = [];
        foreach ($lists as $locale => $listId) {
            $id = $createCampaign($date, $locale, $summaries[$locale], $listId);
            if (!is_int($id) || $id < 1) {
                throw new RuntimeException(
                    "Brevo no devolvió un identificador de campaña válido.",
                );
            }
            $db->prepare(
                "UPDATE newsletter_daily_campaigns SET campaign_id = ?, status = 'created' WHERE publication_date = ? AND locale = ?",
            )->execute([$id, $date, $locale]);
            $campaigns[$locale] = $id;
        }
        foreach ($campaigns as $locale => $id) {
            $db->prepare(
                "UPDATE newsletter_daily_campaigns SET status = 'sending' WHERE publication_date = ? AND locale = ?",
            )->execute([$date, $locale]);
            $sendCampaign($id);
            $db->prepare(
                "UPDATE newsletter_daily_campaigns SET status = 'scheduled' WHERE publication_date = ? AND locale = ?",
            )->execute([$date, $locale]);
        }
        return newsletterReconcileDaily($db, $campaignStatus)
            ? "Newsletter enviada y artículos publicados."
            : NEWSLETTER_DAILY_PENDING;
    } finally {
        $release = $db->prepare("SELECT RELEASE_LOCK(?)");
        $release->execute([$lockName]);
    }
}
