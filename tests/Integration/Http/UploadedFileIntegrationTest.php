<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Integration\Http;

use Http\Psr7Test\UploadedFileIntegrationTest as BaseUploadedFileIntegrationTest;
use Spline\Http\Stream;
use Spline\Http\UploadedFile;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Runs the php-http/psr7-integration-tests conformance suite against UploadedFile.
 */
class UploadedFileIntegrationTest extends BaseUploadedFileIntegrationTest
{
    public function createSubject(): UploadedFileInterface
    {
        $stream = Stream::create('writing to tempfile');

        return new UploadedFile($stream, $stream->getSize(), \UPLOAD_ERR_OK);
    }
}
