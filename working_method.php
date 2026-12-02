<?php
$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);

$locale = str_starts_with($requestPath, "/en/") ? "en" : "es";

// $locale = isset($locale) ? $locale : "es";

include __DIR__ . "/includes/locale.php";

include __DIR__ . "/includes/header.php";
?>

<main>
    <section class="hero method">
        <div class="container hero-content method">
            <p class="eyebrow"><?php echo $t["eyebrow_location"]; ?></p>
            <h1 class="hero-title" aria-label="<?php echo htmlspecialchars(
                "Nuestra forma de trabajar parte de tres pilares",
            ); ?>">Nuestra forma de trabajar parte de tres pilares</h1>
            <p class="hero-strap">
                <?php echo str_replace(
                    "energía",
                    '<span class="text-accent">energía</span>',
                    $t["hero_strap"],
                ); ?></p>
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

    <section id="la-propuesta" class="section">
        <div class="container method">
            <div class="section-heading">
                <p class="eyebrow"><?php echo $t["proposal_eyebrow"]; ?></p>

            </div>
            <article class="pillar-card">
                <article class="pillar-card">
                    <div class="pillar-card__content">
                        <div class="pillar-card__intro">
                            <img src="https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=1600&q=85"
                                alt="Entrenamiento de fuerza">
                            <h3><?php echo $t["proposal_card_1_title"]; ?></h3>
                            <p class="pillar-card__lead"><?php echo $t[
                                "proposal_card_1_lead"
                            ]; ?></p>
                        </div>
                        <div class="pillar-card__copy">
                            <p><?php echo $t["proposal_card_1_text_1"]; ?></p>
                            <p><?php echo $t["proposal_card_1_text_2"]; ?></p>
                            <p><?php echo $t["proposal_card_1_text_3"]; ?></p>
                            <p><?php echo $t["proposal_card_1_text_4"]; ?></p>
                        </div>
                    </div>
                </article>
            </article>

            <article class="pillar-card">
                <div class="pillar-card__content">
                    <div class="pillar-card__intro">
                        <img src="https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=1600&q=85"
                            alt="Práctica de movilidad y control corporal">
                        <h3><?php echo $t["proposal_card_2_title"]; ?></h3>
                        <p class="pillar-card__lead"><?php echo $t[
                            "proposal_card_2_lead"
                        ]; ?></p>
                    </div>
                    <div class="pillar-card__copy">
                        <p><?php echo $t["proposal_card_2_text_1"]; ?></p>
                        <p><?php echo $t["proposal_card_2_text_2"]; ?></p>
                        <p><?php echo $t["proposal_card_2_text_3"]; ?></p>
                        <p><?php echo $t["proposal_card_2_text_4"]; ?></p>
                        <p><?php echo $t["proposal_card_2_text_5"]; ?></p>
                    </div>
                </div>
            </article>
            <article class="pillar-card">
                <div class="pillar-card__content">
                    <div class="pillar-card__intro">
                        <img src="https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?auto=format&fit=crop&w=1600&q=85"
                            alt="Persona practicando atención corporal">
                        <h3><?php echo $t["proposal_card_3_title"]; ?></h3>
                        <p class="pillar-card__lead"><?php echo $t[
                            "proposal_card_3_lead"
                        ]; ?></p>
                    </div>
                    <div class="pillar-card__copy">
                        <p><?php echo $t["proposal_card_3_text_1"]; ?></p>
                        <p class="pillar-card__perception"><?php echo nl2br(
                            htmlspecialchars(
                                str_replace(
                                    '\\n',
                                    "\n",
                                    $t["proposal_card_3_text_2"],
                                ),
                            ),
                        ); ?></p>
                        <p><?php echo $t["proposal_card_3_text_3"]; ?></p>
                    </div>
                </div>
            </article>
            <!-- <div class="pillar-list">
                <article class="pillar-card">
                    <div class="pillar-card__content">
                        <div class="pillar-card__intro">
                            <img src="https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=1600&q=85"
                                alt="Entrenamiento de fuerza">
                            <h3><?php echo $t["proposal_card_1_title"]; ?></h3>
                            <p class="pillar-card__lead"><?php echo $t[
                                "proposal_card_1_lead"
                            ]; ?></p>
                        </div>
                        <div class="pillar-card__copy">
                            <p><?php echo $t["proposal_card_1_text_1"]; ?></p>
                            <p><?php echo $t["proposal_card_1_text_2"]; ?></p>
                            <p><?php echo $t["proposal_card_1_text_3"]; ?></p>
                            <p><?php echo $t["proposal_card_1_text_4"]; ?></p>
                        </div>
                    </div>
                </article>
                <article class="pillar-card">
                    <div class="pillar-card__content">
                        <div class="pillar-card__intro">
                            <img src="https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=1600&q=85"
                                alt="Práctica de movilidad y control corporal">
                            <h3><?php echo $t["proposal_card_2_title"]; ?></h3>
                            <p class="pillar-card__lead"><?php echo $t[
                                "proposal_card_2_lead"
                            ]; ?></p>
                        </div>
                        <div class="pillar-card__copy">
                            <p><?php echo $t["proposal_card_2_text_1"]; ?></p>
                            <p><?php echo $t["proposal_card_2_text_2"]; ?></p>
                            <p><?php echo $t["proposal_card_2_text_3"]; ?></p>
                            <p><?php echo $t["proposal_card_2_text_4"]; ?></p>
                            <p><?php echo $t["proposal_card_2_text_5"]; ?></p>
                        </div>
                    </div>
                </article>
                <article class="pillar-card">
                    <div class="pillar-card__content">
                        <div class="pillar-card__intro">
                            <img src="https://images.unsplash.com/photo-1544367567-0f2fcb009e0b?auto=format&fit=crop&w=1600&q=85"
                                alt="Persona practicando atención corporal">
                            <h3><?php echo $t["proposal_card_3_title"]; ?></h3>
                            <p class="pillar-card__lead"><?php echo $t[
                                "proposal_card_3_lead"
                            ]; ?></p>
                        </div>
                        <div class="pillar-card__copy">
                            <p><?php echo $t["proposal_card_3_text_1"]; ?></p>
                            <p class="pillar-card__perception"><?php echo nl2br(
                                htmlspecialchars(
                                    str_replace(
                                        '\\n',
                                        "\n",
                                        $t["proposal_card_3_text_2"],
                                    ),
                                ),
                            ); ?></p>
                            <p><?php echo $t["proposal_card_3_text_3"]; ?></p>
                        </div>
                    </div>
                </article>
            </div> -->
        </div>
    </section>
</main>