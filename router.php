<?php

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if (is_string($path) && preg_match("~^/(en/)?blog/?$~D", $path)) {
    require __DIR__ . "/blog.php";
    return true;
}
if (is_string($path) && preg_match("~^/(en/)?blog/[a-z0-9]+(?:-[a-z0-9]+)*/?$~D", $path)) {
    require __DIR__ . "/article.php";
    return true;
}
if (is_string($path) && preg_match("~(?:^|/)\.env(?:\.[^/]*)?$~i", $path)) {
    http_response_code(404);
    exit;
}
return false;
