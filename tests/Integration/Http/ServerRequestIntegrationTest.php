<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Integration\Http;

use Http\Psr7Test\ServerRequestIntegrationTest as BaseServerRequestIntegrationTest;
use Spline\Http\ServerRequest;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Runs the php-http/psr7-integration-tests conformance suite against
 * ServerRequest, including the body-parsing extensions layered on top of it.
 */
class ServerRequestIntegrationTest extends BaseServerRequestIntegrationTest
{
    public function createSubject(): ServerRequestInterface
    {
        return new ServerRequest('GET', '/', [], null, '1.1', $_SERVER);
    }
}
