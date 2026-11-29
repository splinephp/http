<?php

declare(strict_types = 1);

require __DIR__ . '/../vendor/autoload.php';

// php-http/psr7-integration-tests discovers a PSR-17 factory through these
// constants; without them BaseTest falls back to probing for other vendors'
// implementations and skips or errors.
define('URI_FACTORY', \Spline\Http\Factory\Psr17Factory::class);
define('STREAM_FACTORY', \Spline\Http\Factory\Psr17Factory::class);
define('UPLOADED_FILE_FACTORY', \Spline\Http\Factory\Psr17Factory::class);
