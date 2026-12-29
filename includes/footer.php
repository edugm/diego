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

    <a class="whatsapp-link" href="https://wa.me/34679880933" target="_blank" rel="noopener noreferrer"
        aria-label="<?php echo htmlspecialchars($t["whatsapp_link"], ENT_QUOTES, "UTF-8"); ?>">
        <svg viewBox="0 0 32 32" aria-hidden="true" focusable="false">
            <path d="M25.5 15.5a9.5 9.5 0 0 1-14 8.4L6.5 25.5 8 20.6a9.5 9.5 0 1 1 17.5-5.1Z"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
            <path d="M11.5 10.5c-.7.4-1.1 1.1-1.1 1.8 0 3 5.3 8.3 8.4 8.3.8 0 1.5-.5 1.8-1.2l.5-1.1-3-1.5-1 1c-1.3-.6-2.7-2-3.3-3.3l.9-1-1.5-3-1.7.5Z"
                fill="currentColor" />
        </svg>
    </a>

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