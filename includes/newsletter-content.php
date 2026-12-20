<?php

function newsletterPurify(string $html): string
{
    $config = HTMLPurifier_Config::createDefault();
    $config->set("HTML.Allowed", "p,div,br,strong,b,em,i,u,s,ul,ol,li,blockquote,h2,h3,a[href|title]");
    $config->set("URI.AllowedSchemes", ["http" => true, "https" => true, "mailto" => true]);
    $config->set("Cache.SerializerPath", null);
    return (new HTMLPurifier($config))->purify($html);
}
