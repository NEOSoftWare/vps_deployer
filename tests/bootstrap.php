<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

$values = Dotenv\Dotenv::createArrayBacked(dirname(__DIR__), '.env.test')->load();

foreach ($values as $key => $value) {
    $_SERVER[$key] = $value;
    $_ENV[$key] = $value;
    putenv("{$key}={$value}");
}
