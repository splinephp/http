<?php

declare(strict_types = 1);

namespace Spline\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface EmitterInterface
{
    public function emit(ResponseInterface $response): void;

}
