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

// A Live Component signs its state with the application secret and refuses an empty one. The
// container entrypoint generates one at start, but `docker compose exec` does not go through it:
// do the same here (a fresh random value per run, nothing written down), and export it so that the
// web server Panther starts as a child process signs with the same one.
if ('' === ($_SERVER['APP_SECRET'] ?? '')) {
    $_SERVER['APP_SECRET'] = $_ENV['APP_SECRET'] = bin2hex(random_bytes(32));
    putenv('APP_SECRET=' . $_SERVER['APP_SECRET']);
}
