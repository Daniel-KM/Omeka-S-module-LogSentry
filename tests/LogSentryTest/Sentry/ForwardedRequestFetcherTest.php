<?php declare(strict_types=1);

namespace LogSentryTest\Sentry;

use GuzzleHttp\Psr7\ServerRequest;
use LogSentry\Sentry\ForwardedRequestFetcher;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Sentry\Integration\RequestFetcherInterface;

class ForwardedRequestFetcherTest extends TestCase
{
    protected function fetch(?ServerRequestInterface $request): ?ServerRequestInterface
    {
        $fetcher = new class($request) implements RequestFetcherInterface {
            private ?ServerRequestInterface $request;

            public function __construct(?ServerRequestInterface $request)
            {
                $this->request = $request;
            }

            public function fetchRequest(): ?ServerRequestInterface
            {
                return $this->request;
            }
        };
        return (new ForwardedRequestFetcher($fetcher))->fetchRequest();
    }

    public function testUrlBehindProxyIsPublic(): void
    {
        $request = new ServerRequest('GET', 'http://example.org:9000/api/items?page=2', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'example.org',
            'X-Forwarded-Port' => '443',
        ]);
        $this->assertSame('https://example.org/api/items?page=2', (string) $this->fetch($request)->getUri());
    }

    public function testNearestProxyAndNonDefaultPort(): void
    {
        $request = new ServerRequest('GET', 'http://internal:9000/', [
            'X-Forwarded-Proto' => 'https, http',
            'X-Forwarded-Host' => 'example.org:8443, internal',
            'X-Forwarded-Port' => '8443',
        ]);
        $this->assertSame('https://example.org:8443/', (string) $this->fetch($request)->getUri());
    }

    public function testRequestWithoutProxyIsUnchanged(): void
    {
        $request = new ServerRequest('GET', 'http://example.org:9000/');
        $this->assertSame('http://example.org:9000/', (string) $this->fetch($request)->getUri());
    }

    public function testNoRequest(): void
    {
        $this->assertNull($this->fetch(null));
    }
}
