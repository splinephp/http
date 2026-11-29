<?php

declare(strict_types = 1);

namespace Spline\Http;

use Psr\Http\Message\ServerRequestInterface;

/**
 * @author    Tobias Nyholm <tobias.nyholm@gmail.com>
 * @author    Martijn van der Ven <martijn@vanderven.se>
 * @author    Maarten Thiebou
 *
 * @see       https://github.com/Nyholm/psr7-server
 *
 * @copyright Tobias Nyholm
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface ServerRequestCreatorInterface
{
    public function fromGlobals(): ServerRequestInterface;

    public function fromArrays(
        array $server,
        array $headers = [],
        array $cookie = [],
        array $get = [],
        ?array $post = null,
        array $files = [],
        $body = null
    ): ServerRequestInterface;

    public static function getHeadersFromServer(array $server): array;
}
