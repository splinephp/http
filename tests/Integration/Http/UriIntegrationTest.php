<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Integration\Http;

use Http\Psr7Test\UriIntegrationTest as BaseUriIntegrationTest;
use Spline\Http\Uri;
use Psr\Http\Message\UriInterface;

/**
 * Runs the php-http/psr7-integration-tests conformance suite against Uri.
 */
class UriIntegrationTest extends BaseUriIntegrationTest
{
    public function createUri($uri): UriInterface
    {
        return new Uri($uri);
    }
}
