<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/images/spline-logo-white.svg">
    <img src=".github/images/spline-logo-black.svg" alt="Spline" width="400">
  </picture>
</p>

# Spline HTTP

[![CI](https://img.shields.io/github/actions/workflow/status/splinephp/http/ci.yml?branch=main&style=flat-square&label=CI)](https://github.com/splinephp/http/actions) [![License: MIT](https://img.shields.io/badge/License-MIT-brightgreen.svg?style=flat-square)](https://opensource.org/licenses/MIT) [![codecov](https://img.shields.io/codecov/c/github/splinephp/http?style=flat-square)](https://codecov.io/gh/splinephp/http)

PSR-7 HTTP message implementation with additional utilities for building HTTP applications.

Conformance is verified against the [php-http/psr7-integration-tests](https://github.com/php-http/psr7-integration-tests) suite in addition to this package's own tests.

## Installation

```bash
composer require spline/http
```

## Requirements

- PHP 8.2 or higher
- PSR-7 HTTP Message interfaces (`psr/http-message` ^2.0)
- PSR-17 HTTP Factory interfaces (`psr/http-factory` ^1.0)
- `ext-libxml` and `ext-simplexml` for parsing XML request bodies (enabled in
  almost every PHP build)

The package declares `psr/http-message-implementation` and
`psr/http-factory-implementation`, so it satisfies libraries that ask for any
PSR-7 or PSR-17 implementation.

## Features

This package provides a complete PSR-7 and PSR-17 implementation including:

- **Request/Response**: Full PSR-7 HTTP message implementation
- **Psr17Factory**: One class implementing every PSR-17 factory interface
- **ServerRequest**: Server-side request handling with superglobal parsing and automatic body parsing
- **Uri**: URI parsing and manipulation, with strict validation of hosts and schemes
- **Stream**: Stream implementation for request/response bodies
- **UploadedFile**: File upload handling with validation
- **Emitter**: Sends a response's status line, headers and body through PHP's SAPI
- **ServerRequestCreator**: Factory for creating ServerRequest from globals
- **ServerRequestCreatorFactory**: Static factory for creating ServerRequestCreator instances
- **Static Response Helpers**: Convenient methods for creating common HTTP responses (JSON, HTML, redirects, etc.)
- **Body Parsers**: Built-in parsers for JSON, XML, and form data with extensible parser registration
- **Start-line validation**: Methods, protocol versions and reason phrases that could break out of the start line (for example by containing CR or LF) are rejected

## Usage

### Using the PSR-17 factory

`Psr17Factory` implements all six PSR-17 factory interfaces, so one instance
can be passed wherever a request, response, server request, stream, uploaded
file or URI factory is expected:

```php
use Spline\Http\Factory\Psr17Factory;

$factory = new Psr17Factory();

$request  = $factory->createRequest('GET', 'https://example.com');
$response = $factory->createResponse(404);
$stream   = $factory->createStream('Hello World');
$uri      = $factory->createUri('https://example.com/path?q=1');
```

### Creating a Response

```php
use Spline\Http\Response;

$response = new Response(200, ['Content-Type' => 'application/json'], '{"message":"Hello"}');
```

### Creating a ServerRequest from globals

`ServerRequestCreator` takes the four PSR-17 factories it needs as constructor
arguments. `ServerRequestCreatorFactory` wires them up for you:

```php
use Spline\Http\Factory\ServerRequestCreatorFactory;

$creator = ServerRequestCreatorFactory::create();
$request = $creator->fromGlobals();
```

To supply your own factories, construct it directly:

```php
use Spline\Http\Factory\Psr17Factory;
use Spline\Http\ServerRequestCreator;

$psr17Factory = new Psr17Factory();

$creator = new ServerRequestCreator(
    $psr17Factory, // ServerRequestFactoryInterface
    $psr17Factory, // UriFactoryInterface
    $psr17Factory, // UploadedFileFactoryInterface
    $psr17Factory  // StreamFactoryInterface
);
```

### Working with Streams

```php
use Spline\Http\Stream;

$stream = Stream::create('Hello World');
echo $stream->getContents(); // "Hello World"
```

### Static Response Helpers

```php
use Spline\Http\Response;

// Create JSON responses
$response = Response::json(['message' => 'Hello World'], 200);

// Create HTML responses
$response = Response::html('<h1>Hello World</h1>');

// Create redirects
$response = Response::redirect('https://example.com', 302);

// Create an empty 204 response
$response = Response::empty();

// Create error responses
$response = Response::unauthorized('Invalid credentials');
$response = Response::unavailable('Down for maintenance');
$response = Response::tooManyRequests('Rate limit exceeded');
```

`Response::json()` accepts either an array to encode or a pre-encoded JSON
string, and throws `JsonException` if a string is not valid JSON.

## Body Parsing

`ServerRequest::getParsedBody()` parses the request body lazily, based on the
`Content-Type` header rather than the request method. Parsers ship for
`application/json`, `application/xml`, `text/xml` and
`application/x-www-form-urlencoded`. Media types with a structured syntax
suffix (RFC 6839) fall back to the parser for that suffix, so
`application/vnd.api+json` is handled by the JSON parser.

The JSON and form parsers return an array; the XML parsers return a
`SimpleXMLElement`.

```php
use Spline\Http\Factory\ServerRequestCreatorFactory;

$creator = ServerRequestCreatorFactory::create();
$request = $creator->fromGlobals();

$parsedBody = $request->getParsedBody();

// Content-Type helpers (not part of PSR-7)
$request->getContentType(); // "application/json; charset=utf-8"
$request->getMediaType();   // "application/json"
```

Reading the body to parse it rewinds the stream afterwards, so
`$request->getBody()->getContents()` still returns the full raw body.

A body set explicitly with `withParsedBody()` is always returned as-is and is
never re-parsed, including when it is `null` or an empty array.

### Errors

The JSON parser fails loud rather than returning `null`, so a body that
announces itself as JSON and then isn't can be told apart from an absent body:

| Condition | Result |
| --- | --- |
| Malformed JSON | throws `JsonException` |
| Nesting deeper than 50 levels | throws `JsonException` |
| Body larger than 1MB | throws `PayloadTooLargeException` |
| Empty or whitespace-only body | `null` |
| Valid JSON that is not an array (`5`, `"x"`) | `null` |

Handle these where you can turn them into a response:

```php
use Spline\Http\Exception\PayloadTooLargeException;
use Spline\Http\Response;

try {
    $data = $request->getParsedBody();
} catch (PayloadTooLargeException) {
    return Response::json(['error' => 'Payload too large'], 413);
} catch (\JsonException) {
    return Response::json(['error' => 'Malformed JSON'], 400);
}
```

The XML and form parsers stay fail-soft and return `null` on unparseable
input: libxml reports partial successes and recoverable errors in ways that do
not map cleanly onto a single "this was invalid" signal.

### Registering a custom parser

```php
$request->registerMediaTypeParser('text/csv', function (string $input): array {
    return array_map(
        static fn (string $line): array => str_getcsv($line, ',', '"', '\\'),
        explode("\n", trim($input))
    );
});

$rows = $request->getParsedBody();
```

Parsers must return an array, an object, or `null`; anything else raises a
`RuntimeException`. Registered parsers are carried over to requests derived
with `withHeader()`, `withAttribute()` and the other `with*()` methods.

Note that `registerMediaTypeParser()` mutates the request rather than
returning a modified copy.

### Emitting Responses

```php
use Spline\Http\Response;
use Spline\Http\Emitter;

$response = Response::json(['status' => 'success']);
$emitter = new Emitter();
$emitter->emit($response); // Sends headers and body to client
```

## Development

```bash
composer test           # run the test suite
composer test:coverage  # run with an HTML coverage report
composer stan           # run PHPStan
```

The test suite is split into two PHPUnit suites, which can be run
independently:

```bash
vendor/bin/phpunit --testsuite Http          # unit tests
vendor/bin/phpunit --testsuite Integration   # PSR-7 conformance tests
```

## Credits

Spline HTTP builds on the work of others, each under the MIT license:

- [nyholm/psr7](https://github.com/Nyholm/psr7) by Tobias Nyholm and Martijn
  van der Ven, with code from [guzzlehttp/psr7](https://github.com/guzzle/psr7):
  the PSR-7 messages, streams, URIs, uploaded files and the PSR-17 factory.
- [nyholm/psr7-server](https://github.com/Nyholm/psr7-server): the
  `ServerRequestCreator`.
- [slim-http](https://github.com/slimphp/Slim-Http) by the Slim Framework team:
  the media-type body parsing in `ServerRequest`.
- [http-interop/response-sender](https://github.com/http-interop/response-sender)
  by Woody Gilk: the `Emitter`.

Each ported file names its original authors and copyright holder.

## License

MIT. See [LICENSE](LICENSE).
