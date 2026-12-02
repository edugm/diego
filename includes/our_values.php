<?php
$values = [
    [
        "number" => "01",
        "title" => "Práctica",
        "text" =>
            "La capacidad y el aprendizaje se construyen con la repetición. No buscamos acumular ejercicios, sino una práctica significativa para progresar con el tiempo.",
    ],
    [
        "number" => "02",
        "title" => "Feedback",
        "text" =>
            "Escuchar, observar y ajustar. La práctica semanal te permite obtener un feedback constante sobre tu proceso de cambio en tus capacidades físicas.",
    ],
    [
        "number" => "03",
        "title" => "Capacidad vital",
        "text" =>
            "Aumentar tu energía para afrontar las demandas de la vida. Disponer de más vitalidad para responder, adaptarte y recuperarte.",
    ],
    [
        "number" => "04",
        "title" => "Autonomía",
        "text" =>
            "Aprender a moverte y descubrir cómo entrenar de manera efectiva dentro y fuera de Movent.",
    ],
]; ?>

<section id="valores" class="section our-values">
    <div class="container">
        <div class="section-heading">
            <h2>Nuestros valores</h2>
        </div>

        <div class="values-grid">
            <?php foreach ($values as $value): ?>
                <article class="values-card">
                    <span class="values-card__number" aria-hidden="true"><?php echo htmlspecialchars(
                        $value["number"],
                    ); ?></span>
                    <h3><?php echo htmlspecialchars($value["title"]); ?></h3>
                    <p><?php echo htmlspecialchars($value["text"]); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>