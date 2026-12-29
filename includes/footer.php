    <footer class="main-footer">
        <div class="main-footer__inner">
            <div class="main-footer__grid">
                <div class="main-footer__brand">
                    <p class="main-footer__eyebrow">Fuerza · Movimiento · Atención</p>
                    <h2>MOVENT</h2>
                    <p>No necesitas convertir el entrenamiento en el centro de tu vida.</p>
                    <p>Nos movemos para que tengas capacidad para vivirla con más ganas.</p>
                </div>
                <div class="main-footer__contact">
                    <h3>Encuéntranos</h3>
                    <address>
                        <a href="https://www.google.com/maps/search/?api=1&amp;query=C.%20de%20Senija%2C%2003700%20D%C3%A9nia%2C%20Alicante"
                            target="_blank" rel="noopener noreferrer">
                            C. de Senija, 03700 Dénia, Alicante
                        </a>
                    </address>
                    <a href="tel:+34679880933">679 880 933</a>
                </div>
            </div>
            <div class="main-footer__bottom">
                <p>MOVE · STRONG · AWARE</p>
            </div>
        </div>
    </footer>

    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script src="/assets/vendor/flatpickr.min.js" defer></script>
    <?php
    $isDevelopment =
        isset($_SERVER["HTTP_HOST"]) &&
        in_array($_SERVER["HTTP_HOST"], ["localhost", "127.0.0.1"], true);
    $jsSrc = $isDevelopment ? "/assets/main.js" : "/assets/main.js?v=20261229-1";
    ?>
    <script src="<?php echo htmlspecialchars($jsSrc); ?>" defer></script>
    </body>

    </html>