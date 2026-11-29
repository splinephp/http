<?php

declare(strict_types = 1);

namespace Spline\Http\Factory;

use Spline\Http\ServerRequestCreator;
use Spline\Http\ServerRequestCreatorInterface;

/**
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class ServerRequestCreatorFactory
{
    public static function create(): ServerRequestCreatorInterface
    {
        $psr17Factory = new Psr17Factory();

        return new ServerRequestCreator(
            $psr17Factory, // ServerRequestFactory
            $psr17Factory, // UriFactory
            $psr17Factory, // UploadedFileFactory
            $psr17Factory  // StreamFactory
        );
    }

}
