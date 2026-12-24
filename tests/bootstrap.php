<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

// Configuration comes from the container environment: compose.yaml and the CI
// workflow inject APP_ENV, APP_DEBUG, APP_SECRET and DATABASE_URL. The runtime
// loads no dotenv file (extra.runtime.disable_dotenv in composer.json), so
// nothing here reads one either.
$_SERVER['APP_ENV'] ??= 'test';
$_SERVER['APP_DEBUG'] ??= '1';

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
