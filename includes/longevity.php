<section id="longevidad" class="section longevity-section">
    <div class="container longevity-layout">
        <div class="longevity-media">
            <img src="/assets/images/mov.webp" alt="<?php echo htmlspecialchars(
                $t["longevity_title"],
            ); ?>" loading="lazy">
        </div>

        <div class="longevity-panel">
            <div class="section-heading">
                <h2><?php echo htmlspecialchars($t["longevity_title"]); ?></h2>
            </div>
            <p class="longevity-intro"><?php echo htmlspecialchars(
                $t["longevity_intro"],
            ); ?></p>
            <p class="longevity-emphasis"><?php echo htmlspecialchars(
                $t["longevity_text_1"],
            ); ?></p>
            <p class="longevity-outro"><?php echo htmlspecialchars(
                $t["longevity_text_2"],
            ); ?></p>

            <div class="longevity-grid">
                <?php foreach ($t["longevity_items"] as $item): ?>
                <article class="longevity-card">
                    <h3><?php echo htmlspecialchars($item); ?></h3>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>