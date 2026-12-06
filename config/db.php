<?php
declare(strict_types=1);

// Load .env files if present (for local development or XAMPP)
$loadEnv = static function (string $filePath): void {
    if (!is_readable($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $separator = strpos($line, '=');
        if ($separator === false) {
            continue;
        }

        $key = trim(substr($line, 0, $separator));
        $value = trim(substr($line, $separator + 1));

        if ($key === '') {
            continue;
        }

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];

            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if (getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
};

$loadEnv(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '.env');
$loadEnv(__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . '.env');

// Sensible defaults for standard XAMPP environments
$defaults = [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'web_project_db',
    'DB_USER' => 'root',
    'DB_PASSWORD' => '',
];

$requiredVariables = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'];
$databaseConfig = [];
$missingVariables = [];

foreach ($requiredVariables as $variable) {
    $value = getenv($variable);

    if ($value === false && isset($_ENV[$variable])) {
        $value = (string) $_ENV[$variable];
    } elseif ($value === false && isset($_SERVER[$variable])) {
        $value = (string) $_SERVER[$variable];
    }

    if ($value === false) {
        $value = $defaults[$variable] ?? false;
    }

    if ($value === false) {
        $missingVariables[] = $variable;
        continue;
    }

    $databaseConfig[$variable] = (string) $value;
}

if ($missingVariables !== []) {
    throw new RuntimeException(
        'Database configuration is incomplete. Set these environment variables: '
        . implode(', ', $missingVariables)
        . '.'
    );
}

$port = filter_var($databaseConfig['DB_PORT'], FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);

if ($port === false) {
    throw new RuntimeException('DB_PORT must be a valid TCP port number.');
}

$hosts = array_unique(array_filter([
    $databaseConfig['DB_HOST'],
    '127.0.0.1',
    'localhost',
]));

$lastException = null;
foreach ($hosts as $hostCandidate) {
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $hostCandidate,
            $port,
            $databaseConfig['DB_NAME']
        );
        return new PDO($dsn, $databaseConfig['DB_USER'], $databaseConfig['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        $lastException = $exception;
    }
}

if ($lastException !== null) {
    error_log('Database connection failed: ' . $lastException->getMessage());
    throw new RuntimeException(
        'Could not connect to the database. Check the database environment variables and confirm that MySQL is running.',
        0,
        $lastException
    );
}
