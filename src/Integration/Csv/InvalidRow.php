<?php

declare(strict_types=1);

namespace App\Integration\Csv;

/** A line that cannot be imported. The message is the reason shown to the user (French). */
class InvalidRow extends \RuntimeException {}
