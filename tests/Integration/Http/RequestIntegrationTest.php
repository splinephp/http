<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Integration\Http;

use Http\Psr7Test\RequestIntegrationTest as BaseRequestIntegrationTest;
use Spline\Http\Request;
use Psr\Http\Message\RequestInterface;

/**
 * Runs the php-http/psr7-integration-tests conformance suite against Request.
 */
class RequestIntegrationTest extends BaseRequestIntegrationTest
{
    public function createSubject(): RequestInterface
    {
        return new Request('GET', '/');
    }
}
