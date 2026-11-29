# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
While the project is in the `0.x` series the public API is not considered stable:
behaviour may change in any minor release.

## [Unreleased]

## [0.1.0] - 2026-11-29

Initial public release.

### Added

- **PSR-7 messages and PSR-17 factories.** `Request`, `ServerRequest`,
  `Response`, `Stream`, `UploadedFile` and `Uri`, all created through
  `Factory\Psr17Factory`. Conformance is verified against the
  [php-http/psr7-integration-tests](https://github.com/php-http/psr7-integration-tests)
  suite.

- **Start-line validation.** The method, protocol version and reason phrase
  end up in the start line of a message, so every constructor and wither
  rejects values that could break out of it: a method must be an RFC 9110
  token, a protocol version a plain version number, and a reason phrase may
  not contain CR, LF or other control characters.

- **Strict URI hosts and schemes.** `Uri::withHost()` rejects authority
  delimiters, embedded ports and unbalanced IPv6 brackets, so `getHost()`
  always agrees with the host a consumer parses back out of the serialised
  URI. Schemes must follow RFC 3986.

- **Server requests from globals.** `ServerRequestCreator` (built by
  `Factory\ServerRequestCreatorFactory`) turns `$_SERVER`, `$_GET`, `$_POST`,
  `$_COOKIE`, `$_FILES` and `php://input` into a `ServerRequest`. A malformed
  `Host` or `X-Forwarded-Proto` header is ignored rather than failing request
  creation.

- **Lazy body parsing by media type.** `ServerRequest::getParsedBody()` parses
  JSON, XML and form-encoded bodies on first access. Custom parsers are added
  with `registerMediaTypeParser()`; `getContentType()` and `getMediaType()`
  expose the request's content type.

- **Response helpers.** `Response::json()`, `html()`, `redirect()`, `empty()`,
  `unauthorized()`, `unavailable()` and `tooManyRequests()`.

- **An SAPI emitter.** `Emitter` sends a response's status line, headers and
  body, and skips the header phase instead of raising warnings when output has
  already been sent.

### Credits

Classes ported from [nyholm/psr7](https://github.com/Nyholm/psr7),
[nyholm/psr7-server](https://github.com/Nyholm/psr7-server),
[slim-http](https://github.com/slimphp/Slim-Http) (the media-type body parsing
in `ServerRequest`) and
[http-interop/response-sender](https://github.com/http-interop/response-sender)
(`Emitter`) carry their original authors, a link to the source and its
copyright holder, next to the SplinePhp copyright and the MIT license.

[Unreleased]: https://github.com/splinephp/http/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/splinephp/http/releases/tag/v0.1.0
