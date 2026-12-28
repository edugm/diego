<!DOCTYPE html>
<html lang="<?php echo $locale === "en" ? "en" : "es"; ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="description" content="<?php echo htmlspecialchars(
        $t["site_description"],
    ); ?>">
    <meta name="keywords" content="movent, movimiento, fuerza, movilidad, atención corporal, energía, bienestar, Dénia">
    <meta name="author" content="Movent">
    <meta name="robots" content="index, follow">
    <meta property="og:title" content="<?php echo htmlspecialchars(
        $t["site_title"],
    ); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars(
        $t["meta_description"],
    ); ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars(
        $canonical_url,
    ); ?>">
    <meta property="og:site_name" content="Movent">
    <meta property="og:image"
        content="https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=1200&q=80">
    <meta property="og:image:alt" content="Persona practicando movimiento y fuerza con enfoque corporal">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo htmlspecialchars(
        $t["site_title"],
    ); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars(
        $t["meta_description"],
    ); ?>">
    <link rel="canonical" href="<?php echo htmlspecialchars(
        $canonical_url,
    ); ?>">
    <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
    <title><?php echo htmlspecialchars($t["site_title"]); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <?php
    $isDevelopment =
        isset($_SERVER["HTTP_HOST"]) &&
        in_array($_SERVER["HTTP_HOST"], ["localhost", "127.0.0.1"], true);
    $cssHref = $isDevelopment
        ? "/assets/style.css"
        : "/assets/style.css?v=20261228-2";
    ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($cssHref); ?>">
    <link rel="stylesheet" href="/assets/vendor/flatpickr.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@200..800&display=swap" rel="stylesheet">
    <script src="/assets/navigation.js?v=20261204" defer></script>
</head>


<?php
$scheme =
    !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off" ? "https" : "http";

$baseUrl = $scheme . "://" . $_SERVER["HTTP_HOST"];

$working_method_url =
    $locale === "en" ? "/en/working-method" : "/metodo-de-trabajo";
$section_url = !empty($is_home) ? "" : $home_url;
?>

<body>
    <header class="main-header">
        <div class="main-header__inner">
            <div class="logo">
                <a href="<?php echo $home_url; ?>">
                    <img src="/assets/images/logo-negro-texto.png" alt="Movent">
                </a>
            </div>
            <?php if (!empty($article_header)): ?>
            <nav class="article-nav" aria-label="<?php echo htmlspecialchars($t["nav_label"]); ?>">
                <a href="#contacto"><?php echo htmlspecialchars($t["nav_contact"]); ?></a>
            </nav>
            <?php else: ?>
            <button class="nav-toggle" type="button" aria-controls="main-nav" aria-expanded="false"
                aria-label="<?php echo htmlspecialchars($t["nav_open"]); ?>"
                data-open-label="<?php echo htmlspecialchars($t["nav_open"]); ?>"
                data-close-label="<?php echo htmlspecialchars($t["nav_close"]); ?>">
                <span class="hamburger" aria-hidden="true"></span>
            </button>
            <nav id="main-nav" class="main-nav" aria-label="<?php echo htmlspecialchars($t["nav_label"]); ?>">
                <ul>
                    <li><a href="<?php echo $section_url; ?>#clases"><?php echo $t["nav_classes"]; ?></a></li>
                    <li><a href="<?php echo $section_url; ?>#valores"><?php echo $t["nav_values"]; ?></a></li>
                    <li><a href="<?php echo $section_url; ?>#longevidad"><?php echo $t["nav_longevity"]; ?></a></li>
                    <li><a href="<?php echo $section_url; ?>#eventos"><?php echo $t["nav_events"]; ?></a></li>
                    <li><a href="<?php echo $section_url; ?>#contacto"><?php echo $t["nav_contact"]; ?></a></li>
                </ul>
            </nav>
            <?php endif; ?>
            <a class="header-language" href="<?php echo htmlspecialchars(
                $lang_switch_url,
                ENT_QUOTES,
                "UTF-8",
            ); ?>" hreflang="<?php echo $locale === "en" ? "es" : "en"; ?>">
                <?php echo htmlspecialchars(
                    $t["nav_lang"],
                    ENT_QUOTES,
                    "UTF-8",
                ); ?>
            </a>
        </div>
    </header>