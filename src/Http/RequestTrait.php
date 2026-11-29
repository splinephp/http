<?php

declare(strict_types = 1);

namespace Spline\Http;

use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\UriInterface;

/**
 * @author    Michael Dowling and contributors to guzzlehttp/psr7
 * @author    Tobias Nyholm <tobias.nyholm@gmail.com>
 * @author    Martijn van der Ven <martijn@vanderven.se>
 * @author    Maarten Thiebou
 *
 * @see       https://github.com/Nyholm/psr7
 *
 * @copyright Tobias Nyholm
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
trait RequestTrait
{
    private string $method;
    private ?string $requestTarget = null;

    private ?UriInterface $uri = null;

    public function getRequestTarget(): string
    {
        if (null !== $this->requestTarget) {
            return $this->requestTarget;
        }

        if ('' === $target = $this->uri->getPath()) {
            $target = '/';
        }
        if ('' !== $this->uri->getQuery()) {
            $target .= '?' . $this->uri->getQuery();
        }

        return $target;
    }

    public function withRequestTarget(string $requestTarget): RequestInterface
    {

        if (\preg_match('#\s#', $requestTarget)) {
            throw new \InvalidArgumentException('Invalid request target provided; cannot contain whitespace');
        }

        $new = clone $this;
        $new->requestTarget = $requestTarget;

        return $new;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function withMethod(string $method): RequestInterface
    {
        $new = clone $this;
        $new->method = $this->filterMethod($method);

        return $new;
    }

    /**
     * A method is a token (RFC 9110 5.6.2) — non-empty and free of separators
     * and control characters. Without this an empty or whitespace-laden method
     * silently produces an unsendable request line.
     *
     * @throws \InvalidArgumentException
     */
    private function filterMethod(string $method): string
    {
        if ('' === $method) {
            throw new \InvalidArgumentException('HTTP method must not be empty');
        }

        if (1 !== \preg_match("/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/", $method)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid HTTP method', $method));
        }

        return $method;
    }

    public function getUri(): UriInterface
    {
        return $this->uri;
    }

    public function withUri(UriInterface $uri, $preserveHost = false): RequestInterface
    {
        if ($uri === $this->uri) {
            return $this;
        }

        $new = clone $this;
        $new->uri = $uri;

        if (!$preserveHost || !$this->hasHeader('Host')) {
            $new->updateHostFromUri();
        }

        return $new;
    }

    private function updateHostFromUri(): void
    {
        if ('' === $host = $this->uri->getHost()) {
            return;
        }

        if (null !== ($port = $this->uri->getPort())) {
            $host .= ':' . $port;
        }

        if (isset($this->headerNames['host'])) {
            $header = $this->headerNames['host'];
        } else {
            $this->headerNames['host'] = $header = 'Host';
        }

        // Ensure Host is the first header.
        // See: http://tools.ietf.org/html/rfc7230#section-5.4
        $this->headers = [$header => [$host]] + $this->headers;
    }
}
