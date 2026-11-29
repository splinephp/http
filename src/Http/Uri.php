<?php

declare(strict_types = 1);

namespace Spline\Http;

use Psr\Http\Message\UriInterface;

/**
 * PSR-7 URI implementation.
 *
 * @author    Michael Dowling
 * @author    Tobias Schultze
 * @author    Matthew Weier O'Phinney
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
class Uri implements UriInterface
{
    private const SCHEMES = ['http' => 80, 'https' => 443];

    private const CHAR_UNRESERVED = 'a-zA-Z0-9_\-\.~';

    private const CHAR_SUB_DELIMS = '!\$&\'\(\)\*\+,;=';

    private const CHAR_GEN_DELIMS = ':\/\?#\[\]@';

    private string $scheme = '';
    private string $userInfo = '';

    private string $host = '';

    private ?int $port = null;

    private string $path = '';

    private string $query = '';

    private string $fragment = '';

    public function __construct(string $uri = '')
    {
        if ('' !== $uri) {
            $encodedUri = \preg_replace_callback('/[^\x00-\x7F]++/', [__CLASS__, 'rawurlencodeMatchZero'], $uri);
            if (false === $parts = \parse_url($encodedUri)) {
                throw new \InvalidArgumentException(\sprintf('Unable to parse URI: "%s"', $uri));
            }

            // Apply parse_url parts to a URI.
            $this->scheme = isset($parts['scheme']) ? \strtr($parts['scheme'], 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz') : '';
            $this->userInfo = isset($parts['user']) ? \rawurldecode($parts['user']) : '';
            $host = isset($parts['host']) ? \rawurldecode($parts['host']) : '';
            $this->host = \strtr($host, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
            $this->port = isset($parts['port']) ? $this->filterPort($parts['port']) : null;
            $this->path = isset($parts['path']) ? $this->filterPath($parts['path']) : '';
            $this->query = isset($parts['query']) ? $this->filterQueryAndFragment($parts['query']) : '';
            $this->fragment = isset($parts['fragment']) ? $this->filterQueryAndFragment($parts['fragment']) : '';
            if (isset($parts['pass'])) {
                $this->userInfo .= ':' . \rawurldecode($parts['pass']);
            }
        }
    }

    public function __toString(): string
    {
        return self::createUriString($this->scheme, $this->getAuthority(), $this->path, $this->query, $this->fragment);
    }

    public function getScheme(): string
    {
        return $this->scheme;
    }

    public function getAuthority(): string
    {
        if ('' === $this->host) {
            return '';
        }

        $authority = $this->host;
        if ('' !== $this->userInfo) {
            $authority = $this->userInfo . '@' . $authority;
        }

        if (null !== $this->port) {
            $authority .= ':' . $this->port;
        }

        return $authority;
    }

    public function getUserInfo(): string
    {
        return $this->userInfo;
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function getPort(): ?int
    {
        return $this->port;
    }

    public function getPath(): string
    {
        $path = $this->path;

        if ('' !== $path && '/' !== $path[0]) {
            if ('' !== $this->host) {
                // If the path is rootless and an authority is present, the path MUST be prefixed by "/"
                $path = '/' . $path;
            }
        } elseif (isset($path[1]) && '/' === $path[1]) {
            // If the path is starting with more than one "/", the
            // starting slashes MUST be reduced to one.
            $path = '/' . \ltrim($path, '/');
        }

        return $path;
    }

    public function getQuery(): string
    {
        return $this->query;
    }

    public function getFragment(): string
    {
        return $this->fragment;
    }

    /**
     * A host is either a bracketed IPv6 literal or a reg-name (RFC 3986 3.2.2).
     * Neither may carry an authority delimiter, an embedded port, or unbalanced
     * brackets. Storing such a value verbatim makes getHost() disagree with the
     * host a consumer parses back out of the serialised URI, which is how an
     * allow-list check on getHost() gets bypassed. An empty string is
     * permitted: PSR-7 defines it as removing the host.
     *
     * @throws \InvalidArgumentException
     */
    private function filterHost(string $host): string
    {
        $host = \strtr($host, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');

        if ('' === $host) {
            return '';
        }

        if (\str_starts_with($host, '[') || \str_ends_with($host, ']')) {
            if (!\str_starts_with($host, '[') || !\str_ends_with($host, ']')) {
                throw new \InvalidArgumentException(
                    \sprintf('"%s" is not a valid URI host: unbalanced IPv6 brackets', $host)
                );
            }

            $literal = \substr($host, 1, -1);

            // A zone identifier (RFC 6874) is percent-encoded as %25 and is not
            // part of the address filter_var() validates.
            if (false !== $zone = \strpos($literal, '%25')) {
                $literal = \substr($literal, 0, $zone);
            }

            if (false === \filter_var($literal, \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV6)) {
                throw new \InvalidArgumentException(
                    \sprintf('"%s" is not a valid URI host: not an IPv6 address', $host)
                );
            }

            return $host;
        }

        // reg-name = *( unreserved / pct-encoded / sub-delims ). Excluding the
        // delimiters is the point: "/", "?", "#", "@", "\\" and ":" all let a
        // host smuggle another authority component past a naive check.
        // \x80-\xFF is outside reg-name, which is ASCII, but internationalised
        // hosts are routinely passed as UTF-8 rather than punycode and were
        // accepted before this validation existed.
        if (1 !== \preg_match('/^[a-z0-9\-._~%!$&\'()*+,;=\x80-\xFF]+$/D', $host)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid URI host', $host));
        }

        return $host;
    }

    /**
     * A scheme starts with a letter and continues with letters, digits, "+",
     * "-" or "." (RFC 3986 3.1). An empty string is permitted: PSR-7 defines
     * it as removing the scheme.
     *
     * @throws \InvalidArgumentException
     */
    private function filterScheme(string $scheme): string
    {
        $scheme = \strtr($scheme, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');

        if ('' === $scheme) {
            return '';
        }

        if (1 !== \preg_match('/^[a-z][a-z0-9+\-.]*$/', $scheme)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid URI scheme', $scheme));
        }

        return $scheme;
    }

    /**
     * @return static
     */
    public function withScheme(string $scheme): UriInterface
    {
        if ($this->scheme === $scheme = $this->filterScheme($scheme)) {
            return $this;
        }

        $new = clone $this;
        $new->scheme = $scheme;
        $new->port = $new->filterPort($new->port);

        return $new;
    }

    /**
     * @return static
     */
    public function withUserInfo(string $user, $password = null): UriInterface
    {
        $info = \preg_replace_callback('/[' . self::CHAR_GEN_DELIMS . self::CHAR_SUB_DELIMS . ']++/', [__CLASS__, 'rawurlencodeMatchZero'], $user);
        if (null !== $password && '' !== $password) {
            if (!\is_string($password)) {
                throw new \InvalidArgumentException('Password must be a string');
            }

            $info .= ':' . \preg_replace_callback('/[' . self::CHAR_GEN_DELIMS . self::CHAR_SUB_DELIMS . ']++/', [__CLASS__, 'rawurlencodeMatchZero'], $password);
        }

        if ($this->userInfo === $info) {
            return $this;
        }

        $new = clone $this;
        $new->userInfo = $info;

        return $new;
    }

    /**
     * @return static
     */
    public function withHost(string $host): UriInterface
    {
        if ($this->host === $host = $this->filterHost($host)) {
            return $this;
        }

        $new = clone $this;
        $new->host = $host;

        return $new;
    }

    /**
     * @return static
     */
    public function withPort($port): UriInterface
    {
        if ($this->port === $port = $this->filterPort($port)) {
            return $this;
        }

        $new = clone $this;
        $new->port = $port;

        return $new;
    }

    /**
     * @return static
     */
    public function withPath(string $path): UriInterface
    {
        if ($this->path === $path = $this->filterPath($path)) {
            return $this;
        }

        $new = clone $this;
        $new->path = $path;

        return $new;
    }

    /**
     * @return static
     */
    public function withQuery($query): UriInterface
    {
        if ($this->query === $query = $this->filterQueryAndFragment($query)) {
            return $this;
        }

        $new = clone $this;
        $new->query = $query;

        return $new;
    }

    /**
     * @return static
     */
    public function withFragment($fragment): UriInterface
    {
        if ($this->fragment === $fragment = $this->filterQueryAndFragment($fragment)) {
            return $this;
        }

        $new = clone $this;
        $new->fragment = $fragment;

        return $new;
    }

    /**
     * Create a URI string from its various parts.
     */
    private static function createUriString(string $scheme, string $authority, string $path, string $query, string $fragment): string
    {
        $uri = '';
        if ('' !== $scheme) {
            $uri .= $scheme . ':';
        }

        if ('' !== $authority) {
            $uri .= '//' . $authority;
        }

        if ('' !== $path) {
            if ('/' !== $path[0]) {
                if ('' !== $authority) {
                    // If the path is rootless and an authority is present, the path MUST be prefixed by "/"
                    $path = '/' . $path;
                }
            } elseif (isset($path[1]) && '/' === $path[1]) {
                if ('' === $authority) {
                    // If the path is starting with more than one "/" and no authority is present, the
                    // starting slashes MUST be reduced to one.
                    $path = '/' . \ltrim($path, '/');
                }
            }

            $uri .= $path;
        }

        if ('' !== $query) {
            $uri .= '?' . $query;
        }

        if ('' !== $fragment) {
            $uri .= '#' . $fragment;
        }

        return $uri;
    }

    /**
     * Is a given port non-standard for the current scheme?
     */
    private static function isNonStandardPort(string $scheme, int $port): bool
    {
        return !isset(self::SCHEMES[$scheme]) || $port !== self::SCHEMES[$scheme];
    }

    private function filterPort($port): ?int
    {
        if (null === $port) {
            return null;
        }

        $port = (int)$port;
        if (0 > $port || 0xFFFF < $port) {
            throw new \InvalidArgumentException(\sprintf('Invalid port: %d. Must be between 0 and 65535', $port));
        }

        return self::isNonStandardPort($this->scheme, $port) ? $port : null;
    }

    private function filterPath($path): string
    {
        if (!\is_string($path)) {
            throw new \InvalidArgumentException('Path must be a string');
        }

        return \preg_replace_callback(
            '/(?:[^' . self::CHAR_UNRESERVED . self::CHAR_SUB_DELIMS . '%:@\/]++|%(?![A-Fa-f0-9]{2}))/',
            [__CLASS__, 'rawurlencodeMatchZero'],
            $path
        );
    }

    private function filterQueryAndFragment($str): string
    {
        if (!\is_string($str)) {
            throw new \InvalidArgumentException('Query and fragment must be a string');
        }

        return \preg_replace_callback(
            '/(?:[^' . self::CHAR_UNRESERVED . self::CHAR_SUB_DELIMS . '%:@\/\?]++|%(?![A-Fa-f0-9]{2}))/',
            [__CLASS__, 'rawurlencodeMatchZero'],
            $str
        );
    }

    private static function rawurlencodeMatchZero(array $match): string
    {
        return \rawurlencode($match[0]);
    }
}
