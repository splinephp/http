<?php

declare(strict_types = 1);

namespace Spline\Http\Tests\Unit\Http;

use Spline\Http\Exception\PayloadTooLargeException;
use Spline\Http\ServerRequest;
use Spline\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class ServerRequestTest extends TestCase
{
    public function testUploadedFiles(): void
    {
        $request1 = new ServerRequest('GET', '/');

        $files = [
            'file' => new UploadedFile('test', 123, \UPLOAD_ERR_OK),
        ];

        $request2 = $request1->withUploadedFiles($files);

        $this->assertNotSame($request2, $request1);
        $this->assertSame([], $request1->getUploadedFiles());
        $this->assertSame($files, $request2->getUploadedFiles());
    }

    public function testServerParams(): void
    {
        $params = ['name' => 'value'];

        $request = new ServerRequest('GET', '/', [], null, '1.1', $params);
        $this->assertSame($params, $request->getServerParams());
    }

    public function testCookieParams(): void
    {
        $request1 = new ServerRequest('GET', '/');

        $params = ['name' => 'value'];

        $request2 = $request1->withCookieParams($params);

        $this->assertNotSame($request2, $request1);
        $this->assertEmpty($request1->getCookieParams());
        $this->assertSame($params, $request2->getCookieParams());
    }

    public function testQueryParams(): void
    {
        $request0 = new ServerRequest('GET', '/');
        $this->assertEmpty($request0->getQueryParams());

        $request1 = new ServerRequest('GET', '/?foo=bar');
        $params = ['name' => 'value'];
        $request2 = $request1->withQueryParams($params);

        $this->assertNotSame($request2, $request1);
        $this->assertSame($params, $request2->getQueryParams());
    }

    public function testParsedBody(): void
    {
        $request1 = new ServerRequest('GET', '/');

        $params = ['name' => 'value'];

        $request2 = $request1->withParsedBody($params);

        $this->assertNotSame($request2, $request1);
        $this->assertEmpty($request1->getParsedBody());
        $this->assertSame($params, $request2->getParsedBody());
    }

    public function testGetParsedBodyRewindsSoRawBodyStaysReadable(): void
    {
        $json = '{"name":"value"}';
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], $json);

        $this->assertSame(['name' => 'value'], $request->getParsedBody());

        // Regression: parsing the body read the stream to its end and left the
        // pointer there, so a later getContents() (as a controller does) saw an
        // empty string. getParsedBody() must rewind after reading.
        $this->assertSame($json, $request->getBody()->getContents());
    }

    public function testGetParsedBodyRewindsForStructuredJsonSuffix(): void
    {
        $json = '{"data":{"type":"contacts"}}';
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/vnd.api+json'], $json);

        // The +json suffix routes to the application/json parser; the rewind
        // must apply on that path too (this is the case that regressed in the
        // JSON:API controller).
        $this->assertSame(['data' => ['type' => 'contacts']], $request->getParsedBody());
        $this->assertSame($json, $request->getBody()->getContents());
    }

    public function testAttributes(): void
    {
        $request1 = new ServerRequest('GET', '/');

        $request2 = $request1->withAttribute('name', 'value');
        $request3 = $request2->withAttribute('other', 'otherValue');
        $request4 = $request3->withoutAttribute('other');
        $request5 = $request3->withoutAttribute('unknown');

        $this->assertNotSame($request2, $request1);
        $this->assertNotSame($request3, $request2);
        $this->assertNotSame($request4, $request3);
        $this->assertNotSame($request5, $request4);

        $this->assertEmpty($request1->getAttributes());
        $this->assertEmpty($request1->getAttribute('name'));
        $this->assertEquals(
            'something',
            $request1->getAttribute('name', 'something'),
            'Should return the default value'
        );

        $this->assertEquals('value', $request2->getAttribute('name'));
        $this->assertEquals(['name' => 'value'], $request2->getAttributes());
        $this->assertEquals(['name' => 'value', 'other' => 'otherValue'], $request3->getAttributes());
        $this->assertEquals(['name' => 'value'], $request4->getAttributes());
    }

    public function testNullAttribute(): void
    {
        $request = (new ServerRequest('GET', '/'))->withAttribute('name', null);

        $this->assertSame(['name' => null], $request->getAttributes());
        $this->assertNull($request->getAttribute('name', 'different-default'));

        $requestWithoutAttribute = $request->withoutAttribute('name');

        $this->assertSame([], $requestWithoutAttribute->getAttributes());
        $this->assertSame('different-default', $requestWithoutAttribute->getAttribute('name', 'different-default'));
    }

    public function testMalformedJsonThrows(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '{"name":');

        // A body that announces itself as JSON and then isn't is a client
        // error, not an absent body. Returning null here would make the two
        // indistinguishable to the controller, so the parser fails loud.
        $this->expectException(\JsonException::class);
        $request->getParsedBody();
    }

    public function testJsonExceedingDepthLimitThrows(): void
    {
        $deep = str_repeat('[', 60) . str_repeat(']', 60);
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], $deep);

        $this->expectException(\JsonException::class);
        $this->expectExceptionMessage('Maximum stack depth exceeded');
        $request->getParsedBody();
    }

    public function testJsonExceedingSizeLimitThrows(): void
    {
        $oversized = '{"a":"' . str_repeat('x', 1024 * 1024) . '"}';
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], $oversized);

        $this->expectException(PayloadTooLargeException::class);
        $request->getParsedBody();
    }

    public function testParseFailureIsNotCachedAndRethrows(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '{"name":');

        try {
            $request->getParsedBody();
            $this->fail('Expected a JsonException');
        } catch (\JsonException) {
            // Nothing is cached when the parser throws, so a second call must
            // behave identically rather than returning a half-written null.
        }

        $this->expectException(\JsonException::class);
        $request->getParsedBody();
    }

    public function testEmptyJsonBodyIsNull(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '   ');

        $this->assertNull($request->getParsedBody());
    }

    public function testScalarJsonBodyIsNull(): void
    {
        // Valid JSON, but PSR-7 only permits array|object|null as a parsed
        // body, so a top-level scalar cannot be represented.
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '5');

        $this->assertNull($request->getParsedBody());
    }

    public function testJsonBodyWithCharsetParameter(): void
    {
        $request = new ServerRequest(
            'POST',
            '/',
            ['Content-Type' => 'application/json; charset=utf-8'],
            '{"name":"value"}'
        );

        $this->assertSame(['name' => 'value'], $request->getParsedBody());
    }

    public function testXmlBodyIsParsed(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/xml'], '<root><a>1</a></root>');

        $parsed = $request->getParsedBody();

        $this->assertInstanceOf(\SimpleXMLElement::class, $parsed);
        $this->assertSame('1', (string) $parsed->a);
    }

    public function testXmlWithEmptyRootElementIsParsed(): void
    {
        // An empty SimpleXMLElement is falsy; it must still count as parsed.
        foreach (['<root/>', '<root></root>', '<root attr="x"/>'] as $xml) {
            $request = new ServerRequest('POST', '/', ['Content-Type' => 'application/xml'], $xml);

            $parsed = $request->getParsedBody();

            $this->assertInstanceOf(\SimpleXMLElement::class, $parsed, $xml);
            $this->assertSame('root', $parsed->getName(), $xml);
        }
    }

    public function testMalformedXmlIsNull(): void
    {
        // Unlike JSON, the XML parser stays fail-soft: libxml reports partial
        // successes and recoverable errors in ways that do not map cleanly
        // onto a single "this was invalid" signal.
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/xml'], '<root><a>');

        $this->assertNull($request->getParsedBody());
    }

    public function testUnknownMediaTypeIsNull(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/plain'], 'hello');

        $this->assertNull($request->getParsedBody());
    }

    public function testBodyWithoutContentTypeIsNull(): void
    {
        $request = new ServerRequest('POST', '/', [], '{"name":"value"}');

        $this->assertNull($request->getParsedBody());
    }

    public function testGetContentTypeAndMediaType(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'Application/JSON; charset=utf-8']);

        $this->assertSame('Application/JSON; charset=utf-8', $request->getContentType());
        $this->assertSame('application/json', $request->getMediaType());

        $bare = new ServerRequest('GET', '/');

        $this->assertNull($bare->getContentType());
        $this->assertNull($bare->getMediaType());
    }

    public function testRegisterMediaTypeParser(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/csv'], "a,b,c");
        $request->registerMediaTypeParser('text/csv', fn ($input) => explode(',', $input));

        $this->assertSame(['a', 'b', 'c'], $request->getParsedBody());
    }

    public function testRegisteredParserSurvivesClone(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/csv'], "a,b,c");
        $request->registerMediaTypeParser('text/csv', fn ($input) => explode(',', $input));

        // with*() clones rather than reconstructing, so custom parsers must
        // carry over to the derived request.
        $derived = $request->withAttribute('route', 'import');

        $this->assertSame(['a', 'b', 'c'], $derived->getParsedBody());
    }

    public function testParserReturningScalarThrows(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/csv'], 'a');
        $request->registerMediaTypeParser('text/csv', fn ($input) => 42);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must be an array, an object, or null');
        $request->getParsedBody();
    }

    public function testExplicitlySetNullParsedBodyIsNotReparsed(): void
    {
        $request = (new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '{"name":"value"}'))
            ->withParsedBody(null);

        // PSR-7: an explicitly set parsed body must be returned as-is.
        $this->assertNull($request->getParsedBody());
    }

    public function testExplicitlySetEmptyArrayParsedBodyIsNotReparsed(): void
    {
        $request = (new ServerRequest('POST', '/', ['Content-Type' => 'application/json'], '{"name":"value"}'))
            ->withParsedBody([]);

        $this->assertSame([], $request->getParsedBody());
    }

    public function testRegisteredParserIsReboundOnClone(): void
    {
        $request = new ServerRequest('POST', '/', ['Content-Type' => 'text/csv'], 'a');
        $request->registerMediaTypeParser('text/csv', function ($input) {
            return ['boundTo' => spl_object_id($this)];
        });

        $derived = $request->withHeader('X-Tag', 'derived');

        // The parser must run against the request it was invoked on, otherwise
        // anything it reads through $this (headers, attributes, the body) comes
        // from the pre-clone instance.
        $this->assertSame(['boundTo' => spl_object_id($derived)], $derived->getParsedBody());
        $this->assertSame(['boundTo' => spl_object_id($request)], $request->getParsedBody());
    }
}
