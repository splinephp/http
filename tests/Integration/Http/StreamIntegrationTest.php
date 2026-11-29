<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Integration\Http;

use Http\Psr7Test\StreamIntegrationTest as BaseStreamIntegrationTest;
use Spline\Http\Stream;
use Psr\Http\Message\StreamInterface;

/**
 * Runs the php-http/psr7-integration-tests conformance suite against Stream.
 */
class StreamIntegrationTest extends BaseStreamIntegrationTest
{
    public function createStream($data): StreamInterface
    {
        return Stream::create($data);
    }
}
