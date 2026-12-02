<?php
$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);

$locale = str_starts_with($requestPath, "/en/") ? "en" : "es";

// $locale = isset($locale) ? $locale : "es";$baseUr

include __DIR__ . "/includes/locale.php";

include __DIR__ . "/includes/header.php";
?>

<main>
    <section id="hero" class="hero section philosophy">
        <div class="container hero-content">
            <p><?php echo $t["eyebrow_location"]; ?></p>
            <div>
                <h1 class="hero-title" aria-label="<?php echo htmlspecialchars(
                    $t["hero_title"],
                ); ?>">
                    <span class="hero-title" aria-live="polite">
                        <span class="hero-title__word"><?php echo $t[
                            "vital_capacity_philosophy_title"
                        ]; ?> ·</span>
                        <span class="hero-title__word"><?php echo $t[
                            "vital_capacity_philosophy_title_1"
                        ]; ?> ·</span>
                        <span class="hero-title__word"><?php echo $t[
                            "vital_capacity_philosophy_title_2"
                        ]; ?></span>
                    </span>
                </h1>
            </div>
            <div>
                <p class="hero-strap"><?php echo $t["hero_strap"]; ?></p>
                <p class="hero-strap"><?php echo $t["hero_strap_1"]; ?></p>
                <p class="hero-strap"><?php echo $t["hero_strap_2"]; ?></p>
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

    <section id="capacidad-vital-philosophy" class="section vital-capacity-section">
        <div class="container">
            <article class="vital-capacity-card-philosophy">
                <div>
                    <div class="section-heading">
                        <h2><?php echo $t["vital_capacity_title"]; ?></h2>
                    </div>
                    <p class="vital-capacity-card__lead"><?php echo $t[
                        "vital_capacity_intro"
                    ]; ?></p>
                    <p class="vital-capacity-card__lead"><?php echo $t[
                        "vital_capacity_demands"
                    ]; ?></p>
                    <p class="vital-capacity-card__lead"><?php echo $t[
                        "vital_capacity_text_1"
                    ]; ?></p>
                    <p class="vital-capacity-card__lead"><?php echo $t[
                        "vital_capacity_text_2"
                    ]; ?></p>
                </div>
            </article>
        </div>
    </section>
    <section id="respiracion" class="section breathing-section">
        <div class="container breathing-layout">
            <div class="breathing-copy">
                <h2><?php echo $t["breathing_title"]; ?></h2>
                <p class="breathing-copy__lead"><?php echo $t[
                    "breathing_intro"
                ]; ?></p>
                <p><?php echo $t["breathing_text_1"]; ?></p>
                <p><?php echo $t["breathing_text_2"]; ?></p>
                <p><?php echo $t["breathing_text_3"]; ?></p>
                <p><?php echo $t["breathing_text_4"]; ?></p>
            </div>
            <div class="breathing-image">
                <img src="https://images.unsplash.com/photo-1506126613408-eca07ce68773?auto=format&fit=crop&w=1200&q=85"
                    alt="Persona practicando respiración consciente">
            </div>
        </div>
    </section>



    <?php include __DIR__ . "/includes/footer.php"; ?>
</main>