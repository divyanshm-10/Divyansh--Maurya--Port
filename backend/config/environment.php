<?php
declare(strict_types=1);

if (!defined('PORTFOLIO_APP')) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

/**
 * Loads key=value pairs from the project root .env file into an internal map
 * and $_ENV without overwriting existing process/server environment variables.
 *
 * @return array<string, string>
 */
function loadPortfolioEnvironment(?string $envFilePath = null): array
{
    static $cachedMap = null;
    static $cachedPath = null;

    $targetPath = $envFilePath ?? (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
    if ($cachedMap !== null && $cachedPath === $targetPath) {
        return $cachedMap;
    }

    $cachedPath = $targetPath;
    $cachedMap = [];

    if (!is_file($targetPath) || !is_readable($targetPath)) {
        return $cachedMap;
    }

    $lines = file($targetPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $cachedMap;
    }

    foreach ($lines as $rawLine) {
        $line = trim($rawLine);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }

        $eqPos = strpos($line, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $eqPos));
        if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
            continue;
        }

        $value = trim(substr($line, $eqPos + 1));
        $len = strlen($value);

        if ($len >= 2 && (
            ($value[0] === '"' && $value[$len - 1] === '"') ||
            ($value[0] === "'" && $value[$len - 1] === "'")
        )) {
            $quote = $value[0];
            $value = substr($value, 1, -1);
            if ($quote === '"') {
                $value = str_replace(['\\n', '\\r', '\\t', '\\"'], ["\n", "\r", "\t", '"'], $value);
            }
        } else {
            $commentPos = strpos($value, ' #');
            if ($commentPos !== false) {
                $value = trim(substr($value, 0, $commentPos));
            }
        }

        $cachedMap[$key] = $value;

        $existing = getenv($key);
        if ($existing === false && !array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
        }
    }

    return $cachedMap;
}

function portfolioEnvFileExists(?string $envFilePath = null): bool
{
    $targetPath = $envFilePath ?? (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
    return is_file($targetPath) && is_readable($targetPath);
}

function portfolioHasEnvKey(string $key, ?string $envFilePath = null): bool
{
    if (getenv($key) !== false || array_key_exists($key, $_SERVER) || array_key_exists($key, $_ENV)) {
        return true;
    }

    $loaded = loadPortfolioEnvironment($envFilePath);
    return array_key_exists($key, $loaded);
}

function portfolioEnv(string $key, mixed $default = null, ?string $envFilePath = null): mixed
{
    $loaded = loadPortfolioEnvironment($envFilePath);

    $sysVal = getenv($key);
    if ($sysVal !== false) {
        return $sysVal;
    }

    if (array_key_exists($key, $_SERVER)) {
        return $_SERVER[$key];
    }

    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }

    if (array_key_exists($key, $loaded)) {
        return $loaded[$key];
    }

    return $default;
}
