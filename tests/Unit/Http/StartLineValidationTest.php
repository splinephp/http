<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spline\Http\Request;
use Spline\Http\Response;
use Spline\Http\ServerRequest;

/**
 * The method, protocol version and reason phrase are written into the start
 * line of a message. Anything that could break out of that line must be
 * rejected, no matter which constructor or wither it comes through.
 */
class StartLineValidationTest extends TestCase
{
    public static function invalidReasonPhrases(): array
    {
        return [
            'CRLF injection' => ["OK\r\nX-Injected: 1"],
            'bare LF' => ["OK\nX-Injected: 1"],
            'bare CR' => ["OK\rX"],
            'NUL byte' => ["OK\0"],
        ];
    }

    #[DataProvider('invalidReasonPhrases')]
    public function testResponseConstructorRejectsInvalidReasonPhrase(string $reason): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Response(200, [], '', '1.1', $reason);
    }

    #[DataProvider('invalidReasonPhrases')]
    public function testWithStatusRejectsInvalidReasonPhrase(string $reason): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Response())->withStatus(200, $reason);
    }

    public function testValidReasonPhrasesAreAccepted(): void
    {
        $this->assertSame('All good', (new Response(200, [], '', '1.1', 'All good'))->getReasonPhrase());
        $this->assertSame("Tab\tand UTF-8 é", (new Response())->withStatus(200, "Tab\tand UTF-8 é")->getReasonPhrase());
    }

    public static function invalidProtocolVersions(): array
    {
        return [
            'CRLF injection' => ["1.1\r\nX-Injected: 1"],
            'not a number' => ['banana'],
            'empty' => [''],
            'leading v' => ['v1.1'],
            'three parts' => ['1.1.1'],
        ];
    }

    #[DataProvider('invalidProtocolVersions')]
    public function testWithProtocolVersionRejectsInvalidVersion(string $version): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Response())->withProtocolVersion($version);
    }

    #[DataProvider('invalidProtocolVersions')]
    public function testResponseConstructorRejectsInvalidVersion(string $version): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Response(200, [], '', $version);
    }

    #[DataProvider('invalidProtocolVersions')]
    public function testRequestConstructorRejectsInvalidVersion(string $version): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Request('GET', '/', [], null, $version);
    }

    #[DataProvider('invalidProtocolVersions')]
    public function testServerRequestConstructorRejectsInvalidVersion(string $version): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ServerRequest('GET', '/', [], null, $version);
    }

    public function testValidProtocolVersionsAreAccepted(): void
    {
        foreach (['1.0', '1.1', '2', '2.0', '3'] as $version) {
            $this->assertSame($version, (new Response())->withProtocolVersion($version)->getProtocolVersion());
            $this->assertSame($version, (new Request('GET', '/', [], null, $version))->getProtocolVersion());
        }
    }

    public static function invalidMethods(): array
    {
        return [
            'empty' => [''],
            'contains space' => ['GET /evil'],
            'CRLF injection' => ["GET\r\nX-Injected: 1"],
            'separator' => ['GET:'],
        ];
    }

    #[DataProvider('invalidMethods')]
    public function testRequestConstructorRejectsInvalidMethod(string $method): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Request($method, '/');
    }

    #[DataProvider('invalidMethods')]
    public function testServerRequestConstructorRejectsInvalidMethod(string $method): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ServerRequest($method, '/');
    }

    public function testTokenMethodsAreAccepted(): void
    {
        foreach (['GET', 'post', 'PATCH', 'M-SEARCH', 'PROPFIND'] as $method) {
            $this->assertSame($method, (new Request($method, '/'))->getMethod());
            $this->assertSame($method, (new ServerRequest($method, '/'))->getMethod());
        }
    }
}
