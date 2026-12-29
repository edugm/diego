<?php

foreach (["es", "en"] as $locale) {
    include __DIR__ . "/../includes/locale.php";
    ob_start();
    include __DIR__ . "/../includes/events.php";
    $html = ob_get_clean();

    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($document);
    $controls = $xpath->query(
        '//form[contains(concat(" ", normalize-space(@class), " "), " newsletter-form ")]' .
            '//input[@name="email" or @name="consent"] | ' .
            '//form[contains(concat(" ", normalize-space(@class), " "), " newsletter-form ")]//button[@type="submit"]',
    );
    $order = [];
    foreach ($controls as $control) {
        $order[] = $control->getAttribute("name") ?: $control->tagName;
    }

    if ($order !== ["email", "consent", "button"]) {
        throw new RuntimeException("Unexpected newsletter control order for " . $locale);
    }

    if ($xpath->query('//aside[@id="newsletter"]//a[@href="#contacto"]')->length !== 0) {
        throw new RuntimeException("Unexpected newsletter contact link for " . $locale);
    }
}

echo "Newsletter control order checks passed.\n";
