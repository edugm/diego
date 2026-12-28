<section id="eventos" class="section events-section">

    <div class="container">
        <div class="section-heading">
            <h2><?= htmlspecialchars(
                $t["events_title"],
                ENT_QUOTES,
                "UTF-8",
            ) ?></h2>
        </div>
        <div class="events-layout">
            <article class="events-feature">
                <img src="/assets/images/events.webp" alt="<?= htmlspecialchars(
                    $t["events_image_alt"],
                    ENT_QUOTES,
                    "UTF-8",
                ) ?>" loading="lazy" decoding="async">
                <div class="events-copy">
                    <p class="events-intro"><?= htmlspecialchars(
                        $t["events_intro"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?></p>
                    <p class="events-description"><?= htmlspecialchars(
                        $t["events_description"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?></p>
                    <p class="events-topics-intro"><?= htmlspecialchars(
                        $t["events_label"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?></p>
                </div>
            </article>
            <aside id="newsletter" class="events-newsletter">
                <h3><?= htmlspecialchars(
                    $t["newsletter_title"],
                    ENT_QUOTES,
                    "UTF-8",
                ) ?></h3>
                <p><?= htmlspecialchars(
                    $t["newsletter_intro"],
                    ENT_QUOTES,
                    "UTF-8",
                ) ?></p>
                <form class="newsletter-form" action="/includes/newsletter-subscribe.php" method="post"
                    data-error-message="<?= htmlspecialchars(
                        $t["newsletter_error"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?>">
                    <input type="hidden" name="locale" value="<?= htmlspecialchars(
                        $locale,
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?>">

                    <label for="events-newsletter-email"><?= htmlspecialchars(
                        $t["newsletter_email"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?></label>
                    <label class="newsletter-form__consent">
                        <input type="checkbox" name="consent" value="yes" required>
                        <span><?= htmlspecialchars(
                            $t["newsletter_consent"],
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?></span>
                    </label>
                    <div class="newsletter-form__row">
                        <input id="events-newsletter-email" name="email" type="email" maxlength="254"
                            autocomplete="email" required>

                        <button class="btn hero-reserve-btn" type="submit" disabled>
                            <?= htmlspecialchars(
                                $t["newsletter_submit"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?>
                        </button>
                    </div>
                    <p class="form-message form-message--error" role="status" aria-live="polite">
                        <?= htmlspecialchars(
                            $t["newsletter_js_required"],
                            ENT_QUOTES,
                            "UTF-8",
                        ) ?>
                    </p>
                </form>
                <a class="btn btn--ghost events-contact-btn" href="#contacto">
                    <?= htmlspecialchars(
                        $t["nav_contact"],
                        ENT_QUOTES,
                        "UTF-8",
                    ) ?>
                </a>
            </aside>
        </div>
    </div>
</section>
<script src="/assets/newsletter-signup.js?v=20261210-2" defer></script>