<?php
$values = [
    [
        "number" => "01",
        "title" => $t["value_1_title"],
        "text" => $t["value_1_text"],
    ],
    [
        "number" => "02",
        "title" => $t["value_2_title"],
        "text" => $t["value_2_text"],
    ],
    [
        "number" => "03",
        "title" => $t["value_3_title"],
        "text" => $t["value_3_text"],
    ],
    [
        "number" => "04",
        "title" => $t["value_4_title"],
        "text" => $t["value_4_text"],
    ],
]; ?>

<section id="valores" class="section our-values">
    <div class="container">
        <div class="section-heading">
            <h2><?php echo htmlspecialchars($t["values_title"]); ?></h2>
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