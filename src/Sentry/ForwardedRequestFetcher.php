<?php declare(strict_types=1);

namespace LogSentry\Sentry;

use Psr\Http\Message\ServerRequestInterface;
use Sentry\Integration\RequestFetcher;
use Sentry\Integration\RequestFetcherInterface;

/**
 * Get the public url of the request behind a reverse proxy.
 *
 * Else the url is built from the internal scheme and port of the server, for
 * example "http://example.org:9000/" instead of "https://example.org/".
 */
class ForwardedRequestFetcher implements RequestFetcherInterface
{
    protected RequestFetcherInterface $fetcher;

    public function __construct(?RequestFetcherInterface $fetcher = null)
    {
        $this->fetcher = $fetcher ?? new RequestFetcher();
    }

    public function fetchRequest(): ?ServerRequestInterface
    {
        $request = $this->fetcher->fetchRequest();
        if (!$request) {
            return null;
        }

        $scheme = strtolower($this->firstValue($request, 'X-Forwarded-Proto'));
        if ($scheme !== 'http' && $scheme !== 'https') {
            return $request;
        }

        $uri = $request->getUri()->withScheme($scheme);
        $host = $this->firstValue($request, 'X-Forwarded-Host');
        if ($host !== '') {
            $uri = $uri->withHost((string) preg_replace('~:\d+$~', '', $host));
        }
        // The default port of the scheme is removed from the url.
        $port = $this->firstValue($request, 'X-Forwarded-Port');
        $uri = $uri->withPort(ctype_digit($port) ? (int) $port : null);

        return $request->withUri($uri);
    }

    /**
     * Get the first value of a header, set by the nearest proxy.
     */
    protected function firstValue(ServerRequestInterface $request, string $header): string
    {
        return trim(explode(',', $request->getHeaderLine($header))[0]);
    }
}
