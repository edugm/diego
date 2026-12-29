<?php
$locale = isset($locale) ? $locale : "es";
include __DIR__ . "/includes/locale.php";

$is_home = true;
include __DIR__ . "/includes/header.php";
?>

<main>
    <section id="hero" class="hero hero--home section">
        <div class="hero-content">
            <div class="hero-home-main">
                <h1 class="hero-home-title">
                    <span class="hero-home-title-content">
                        <span class="hero-home-location">Dénia</span>
                        <span class="hero-home-word">Movent</span>
                        <span class="hero-home-word">Studio</span>
                        <span
                            class="hero-home-values"><?= htmlspecialchars(
                                $t["proposal_card_3_title"] .
                                    " _ " .
                                    $t["proposal_card_1_title"] .
                                    " _ " .
                                    $t["proposal_card_2_title"],
                                ENT_QUOTES,
                                "UTF-8",
                            ) ?></span>
                    </span>
                </h1>
                <div class="hero-home-logo" aria-hidden="true">
                    <?php include __DIR__ .
                        "/assets/logos/logo-blanco-vector.svg"; ?>
                </div>
            </div>
            <div class="hero-actions">
                <a href="#contacto" class="btn hero-reserve-btn"><?php echo $t[
                    "hero_cta_primary"
                ]; ?></a>
                <a href="#clases" class="btn btn--ghost"><?php echo $t[
                    "hero_cta_secondary"
                ]; ?></a>
            </div>
        </div>
    </section>

    <?php include __DIR__ . "/includes/classes.php"; ?>
    <?php include __DIR__ . "/includes/contact.php"; ?>
    <?php include __DIR__ . "/includes/our_values.php"; ?>
    <?php include __DIR__ . "/includes/longevity.php"; ?>
    <?php include __DIR__ . "/includes/events.php"; ?>
    <?php include __DIR__ . "/includes/blog.php"; ?>
    <?php include __DIR__ . "/includes/footer.php"; ?>
</main>