<?php
/**
 * Minimal .env loader (no Composer dependency).
 *
 * Reads key=value pairs from the project-root .env file and exposes them
 * through env(). Values are cached after the first load.
 *
 * Usage:
 *   require_once __DIR__ . '/env.php';
 *   $host = env('DB_HOST', 'localhost');
 */

function env_load($path = null)
{
    static $vars = null;

    if ($vars !== null) {
        return $vars;
    }

    $vars = [];
    $path = $path ?: dirname(__DIR__) . '/.env';

    if (!is_readable($path)) {
        return $vars;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        // Skip comments and malformed lines
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        // Strip surrounding quotes if present
        $len = strlen($value);
        if ($len >= 2) {
            $first = $value[0];
            $last  = $value[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $vars[$key] = $value;
    }

    return $vars;
}

function env($key, $default = null)
{
    $vars = env_load();
    return array_key_exists($key, $vars) ? $vars[$key] : $default;
}
