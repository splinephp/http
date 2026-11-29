<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Integration\Http;

use Http\Psr7Test\ResponseIntegrationTest as BaseResponseIntegrationTest;
use Spline\Http\Response;
use Psr\Http\Message\ResponseInterface;

/**
 * Runs the php-http/psr7-integration-tests conformance suite against Response.
 */
class ResponseIntegrationTest extends BaseResponseIntegrationTest
{
    public function createSubject(): ResponseInterface
    {
        return new Response();
    }
}
