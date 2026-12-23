<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\Request;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Tests for Request header deduplication, O(1) response header parsing, redirect header reset, and error reporting.
 *
 * @see \Imdb\Request
 */
class RequestTest extends TestCase
{
    /**
     * Verify setHeader(), addHeaderLine(), and resetHeaders() deduplicate headers case-insensitively.
     *
     * @return void
     */
    public function testHeaderDeduplicationAndReset(): void
    {
        $config = new Config();
        $request = new Request('https://example.invalid/', $config);

        $request->addHeaderLine('Content-Type', 'text/plain');
        $request->setHeader('content-type', 'application/json');
        $request->addHeaderLine('X-Custom', 'value-1');

        $reflection = new ReflectionClass($request);
        $prop = $reflection->getProperty('requestHeaders');
        $headers = $prop->getValue($request);

        $this->assertSame([
            'content-type' => 'content-type: application/json',
            'x-custom' => 'X-Custom: value-1',
        ], $headers);

        $request->resetHeaders();
        $this->assertSame([], $prop->getValue($request));
    }

    /**
     * Verify response header callback indexes headers case-insensitively and resets on redirect status lines.
     *
     * @return void
     */
    public function testResponseHeaderParsingAndRedirectReset(): void
    {
        $config = new Config();
        $request = new Request('https://example.invalid/', $config);

        $reflection = new ReflectionClass($request);
        $callback = $reflection->getMethod('callbackCurlOptHeaderFunction');
        $ch = $reflection->getProperty('ch')->getValue($request);

        // Simulate a 302 redirect response followed by a 200 final response
        $callback->invoke($request, $ch, "HTTP/1.1 302 Found\r\n");
        $callback->invoke($request, $ch, "Location: https://example.invalid/final\r\n");
        $callback->invoke($request, $ch, "X-Redirect-Only: 1\r\n");
        $callback->invoke($request, $ch, "\r\n");
        $callback->invoke($request, $ch, "HTTP/2 200\r\n");
        $callback->invoke($request, $ch, "Content-Type: image/jpeg; charset=utf-8\r\n");
        $callback->invoke($request, $ch, "X-Cache: HIT\r\n");
        $callback->invoke($request, $ch, "\r\n");

        $this->assertSame('image/jpeg; charset=utf-8', $request->getResponseHeader('content-type'));
        $this->assertSame('image/jpeg; charset=utf-8', $request->getResponseHeader('Content-Type'));
        $this->assertSame('HIT', $request->getResponseHeader('x-cache'));
        $this->assertSame('', $request->getResponseHeader('X-Redirect-Only'));
        $this->assertSame('', $request->getResponseHeader('Missing-Header'));
        $this->assertCount(4, $request->getLastResponseHeaders());
    }

    /**
     * Verify initial state before sending a request.
     *
     * @return void
     */
    public function testInitialState(): void
    {
        $config = new Config();
        $request = new Request('https://example.invalid/', $config);

        $this->assertFalse($request->getResponseBody());
        $this->assertNull($request->getStatus());
        $this->assertSame('', $request->getError());
        $this->assertSame([], $request->getLastResponseHeaders());
    }
}
