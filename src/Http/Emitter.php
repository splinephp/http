<?php

declare(strict_types = 1);

namespace Spline\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * @author    Woody Gilk
 * @author    Maarten Thiebou
 *
 * @see       https://github.com/http-interop/response-sender
 *
 * @copyright Woody Gilk
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class Emitter implements EmitterInterface
{
    public function emit(ResponseInterface $response): void
    {
        // Once any output has reached the client, PHP has already committed the
        // status line (200 by default) and header() is a warning-emitting no-op.
        // Skip the header phase entirely rather than cascade warnings — the body
        // is still emitted so the client at least receives the payload.
        if (!headers_sent()) {
            $http_line = sprintf(
                'HTTP/%s %s %s',
                $response->getProtocolVersion(),
                $response->getStatusCode(),
                $response->getReasonPhrase()
            );

            header($http_line, true, $response->getStatusCode());

            foreach ($response->getHeaders() as $name => $values) {
                foreach ($values as $value) {
                    header("$name: $value", false);
                }
            }
        }

        $stream = $response->getBody();

        if ($stream->isSeekable()) {
            $stream->rewind();
        }

        while (!$stream->eof()) {
            echo $stream->read(1024 * 8);
        }
    }
}
