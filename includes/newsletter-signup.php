<section id="newsletter" class="newsletter-section">
    <div class="container">
        <div class="newsletter-panel">
            <div class="section-heading">
                <h2><?= htmlspecialchars($t["newsletter_title"], ENT_QUOTES, "UTF-8") ?></h2>
            </div>
            <p class="newsletter-intro"><?= htmlspecialchars($t["newsletter_intro"], ENT_QUOTES, "UTF-8") ?></p>
            <form class="newsletter-form" action="/includes/newsletter-subscribe.php" method="post"
                data-error-message="<?= htmlspecialchars($t["newsletter_error"], ENT_QUOTES, "UTF-8") ?>">
                <input type="hidden" name="locale" value="<?= htmlspecialchars($locale, ENT_QUOTES, "UTF-8") ?>">
                <label for="newsletter-email"><?= htmlspecialchars($t["newsletter_email"], ENT_QUOTES, "UTF-8") ?></label>
                <div class="newsletter-form__row">
                    <input id="newsletter-email" name="email" type="email" maxlength="254" autocomplete="email" required>
                    <button class="btn hero-reserve-btn" type="submit" disabled><?= htmlspecialchars($t["newsletter_submit"], ENT_QUOTES, "UTF-8") ?></button>
                </div>
                <label class="newsletter-form__consent">
                    <input type="checkbox" name="consent" value="yes" required>
                    <span><?= htmlspecialchars($t["newsletter_consent"], ENT_QUOTES, "UTF-8") ?></span>
                </label>
                <p class="form-message form-message--error" role="status" aria-live="polite"><?= htmlspecialchars($t["newsletter_js_required"], ENT_QUOTES, "UTF-8") ?></p>
            </form>
        </div>
    </div>
</section>
<script src="/assets/newsletter-signup.js?v=20261210-2" defer></script>
