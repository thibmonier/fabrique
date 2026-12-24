<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

// Configuration comes from the container environment: compose.yaml and the CI
// workflow both inject APP_ENV, DATABASE_URL and REFERENCE_DATE. The dotenv
// files are a local convenience only and are never committed, so boot them
// only when one is present.
$dotenv = dirname(__DIR__) . '/.env';

if (is_file($dotenv) || is_file($dotenv . '.local.php')) {
    (new Dotenv())->bootEnv($dotenv);
}

$_SERVER['APP_ENV'] ??= 'test';
$_SERVER['APP_DEBUG'] ??= '1';

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
