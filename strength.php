<?php
$requestPath = parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);

$locale = str_starts_with($requestPath, "/en/") ? "en" : "es";

// $locale = isset($locale) ? $locale : "es";$baseUr

include __DIR__ . "/includes/locale.php";

include __DIR__ . "/includes/header.php";
?>

<main>
    <section class="hero strength">
        <div class="container hero-content">
            <div>
                <p><?php echo $t["eyebrow_location"]; ?></p>
                <h1 class="hero-title" aria-label="<?php echo htmlspecialchars(
                    $t["hero_title"],
                ); ?>">
                    <span class="hero-title" aria-live="polite">
                        <span class="hero-title__word">Fuerza ·</span>
                        <span class="hero-title__word">Movimiento ·</span>
                        <span class="hero-title__word">Atención</span>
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
    <section id="clases" class="section">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow"><?php echo $t["classes_eyebrow"]; ?></p>
                <h2><?php echo $t["classes_title"]; ?></h2>
            </div>
            <div class="class-pillar-list">
                <article class="class-pillar-card">
                    <img src="<?php echo $baseUrl; ?>/assets/images/WEB/DSC05260.jpeg" alt="Clase de fuerza">
                    <div class="class-pillar-card__content">
                        <h3>Fuerza</h3>
                        <p class="class-pillar-card__lead">Construye recursos</p>
                        <div class="class-pillar-card__copy">
                            <p>La fuerza es una de las capacidades fundamentales para mantener nuestra autonomía a lo
                                largo de la vida</p>
                            <p>Entrenamos para desarrollar músculo, ser más capaz y construir un cuerpo más resistente.
                            </p>
                            <p>Pero no ganamos fuerza únicamente para levantar más peso.</p>
                            <p>Creamos <b>fuerza que puedas utilizar con más control</b>.</p>

                        </div>
                    </div>
                </article>
                <article class="class-pillar-card">
                    <img src="<?php echo $baseUrl; ?>/assets/images/WEB/DSC055733.jpg" alt="Clase de movimiento">
                    <div class="class-pillar-card__content">
                        <h3>MOVIMIENTO</h3>
                        <p class="class-pillar-card__lead">Amplía tus posibilidades</p>
                        <div class="class-pillar-card__copy">
                            <p>Un cuerpo capaz no solo necesita fuerza.</p>
                            <p>Necesita movilidad, coordinación, equilibrio y diferentes maneras de resolver una misma
                                situación.</p>
                            <p>Exploramos el movimiento para conservar y ampliar las posibilidades del cuerpo.</p>
                            <p>Porque envejecer bien no consiste únicamente en mantener músculo.</p>
                            <p>También consiste en <b>seguir teniendo capacidad de movimiento en diferentes
                                    contextos</b>.</p>

                        </div>
                    </div>
                </article>
                <article class="class-pillar-card">
                    <img src="<?php echo $baseUrl; ?>/assets/images/WEB/EB993017-8059-467C-BDB1-CD0100FFD5992.png"
                        alt="Práctica de handstand">
                    <div class="class-pillar-card__content">
                        <h3>ATENCIÓN</h3>
                        <p class="class-pillar-card__lead">Aprende a percibir para responder mejor</p>
                        <div class="class-pillar-card__copy">
                            <p>La atención conecta todo lo anterior.</p>
                            <p>Percibir tu respiración.</p>
                            <p>Tu tensión.</p>
                            <p>Tu posición.</p>
                            <p>Tu equilibrio.</p>
                            <p>Tu esfuerzo.</p>
                            <p>Tu fatiga.</p>
                            <p>Tu entorno.</p>
                            <p>Cuanta más información eres capaz de percibir, más precisa puede ser tu respuesta.</p>

                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
    <!-- <section class="hero method" style=" background: url(<?php echo $baseUrl; ?>/assets/images/mujerdominada.jpg)
      center center / cover no-repeat;">
        <div class="container hero-content method">
            <div>
                <p class=" eyebrow"><?php echo $t["eyebrow_location"]; ?></p>
                <h1 class="hero-title" aria-label="<?php echo htmlspecialchars(
                    "Nuestra forma de trabajar parte de tres pilares",
                ); ?>">Fuerza</h1>
                <p>Construye recursos</p>
            </div>
        </div>
    </section>
    <section>
        <div class="container">
            <article>
                <div>
                    <div>
                        <p>La fuerza es una de las capacidades fundamentales para mantener
                            nuestra
                            autonomía a lo largo de la vida.
                        </p>
                        <p>Entrenamos para desarrollar músculo, ser más capaz y construir un
                            cuerpo más resistente.</p>
                        <p>Pero no ganamos fuerza únicamente para levantar más peso.</p>
                        <p>Creamos fuerza que puedas utilizar con más control.</p>
                    </div>
                </div>

            </article>
        </div>
    </section>

    <section id="la-propuesta" class="section">
        <div class="container">

            <div class="pillar-list">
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
                    </div>
                </article>
            </div>
        </div>
    </section> -->



    <?php include __DIR__ . "/includes/footer.php"; ?>
</main>