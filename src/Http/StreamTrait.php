<?php

declare(strict_types = 1);

namespace Spline\Http;

/**
 * @author    Maarten Thiebou
 *
 * @see       https://github.com/Nyholm/psr7
 *
 * @copyright Tobias Nyholm
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
trait StreamTrait
{
    public function __toString(): string
    {
        if ($this->isSeekable()) {
            $this->seek(0);
        }

        return $this->getContents();
    }
}
