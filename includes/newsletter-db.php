<?php

function newsletterSetting(string $name, string $default = ""): string
{
    static $config = null;
    $value = getenv($name);
    if ($value !== false && $value !== "") {
        return $value;
    }

    if ($config === null) {
        $config = [];
        $path = dirname(__DIR__) . "/.env.local";
        if (is_file($path)) {
            $config = parse_ini_file($path, false, INI_SCANNER_RAW);
            if ($config === false) {
                throw new RuntimeException("No se puede leer .env.local.");
            }
        }
    }

    $value = $config[$name] ?? $default;
    return is_string($value) ? $value : $default;
}

function newsletterDb(): PDO
{
    static $db = null;
    if ($db !== null) {
        return $db;
    }

    $name = newsletterSetting("DB_NAME");
    $user = newsletterSetting("DB_USER");
    $socket = newsletterSetting("DB_SOCKET");
    $host = newsletterSetting("DB_HOST", "127.0.0.1");
    $port = newsletterSetting("DB_PORT", "3306");
    if ($name === "" || $user === "" || !ctype_digit($port)) {
        throw new RuntimeException("Configuración de MySQL incompleta o inválida.");
    }

    $address = $socket !== ""
        ? "unix_socket=" . $socket
        : "host=" . $host . ";port=" . $port;
    $db = new PDO(
        "mysql:" . $address . ";dbname=" . $name . ";charset=utf8mb4",
        $user,
        newsletterSetting("DB_PASSWORD"),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    );
    return $db;
}
