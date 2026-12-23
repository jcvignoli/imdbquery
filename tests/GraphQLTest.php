<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\Exception;
use Imdb\GraphQL;
use Imdb\Request;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Tests for GraphQL caching, Request reuse, PSR-16 key safety, and error handling.
 *
 * @see \Imdb\GraphQL
 */
class GraphQLTest extends TestCase
{
    /**
     * Create an in-memory PSR-16 cache double that records get/set calls.
     *
     * @return CacheInterface&object{gets: array<int, string>, sets: array<string, string>}
     */
    private function createMemoryCache(): CacheInterface
    {
        return new class () implements CacheInterface {
            /** @var array<int, string> */
            public array $gets = [];

            /** @var array<string, string> */
            public array $sets = [];

            public function get(string $key, mixed $default = null): mixed
            {
                $this->gets[] = $key;
                return $this->sets[$key] ?? $default;
            }

            public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
            {
                if (is_string($value)) {
                    $this->sets[$key] = $value;
                    return true;
                }
                return false;
            }

            public function delete(string $key): bool
            {
                unset($this->sets[$key]);
                return true;
            }

            public function clear(): bool
            {
                $this->sets = [];
                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                return [];
            }

            /**
             * @param iterable<mixed, mixed> $values
             */
            public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
            {
                return false;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                return false;
            }

            public function has(string $key): bool
            {
                return isset($this->sets[$key]);
            }
        };
    }

    /**
     * Create a fake Request stub returning preconfigured status and body responses.
     *
     * @param Config $config
     * @param array<int, array{status: int|null, body: string|false}> $responses
     * @return Request&object{postCalls: int, headers: array<int, string>}
     */
    private function createFakeRequest(Config $config, array $responses): Request
    {
        return new class ($config, $responses) extends Request {
            public int $postCalls = 0;

            /** @var array<int, string> */
            public array $headers = [];

            /** @var array<int, array{status: int|null, body: string|false}> */
            private array $queue;

            /** @var array{status: int|null, body: string|false} */
            private array $current = ['status' => 200, 'body' => '{"data":{}}'];

            /**
             * @param Config $config
             * @param array<int, array{status: int|null, body: string|false}> $responses
             */
            public function __construct(Config $config, array $responses)
            {
                parent::__construct('https://example.invalid/', $config);
                $this->queue = $responses;
            }

            public function addHeaderLine(string $name, string $value): void
            {
                $this->headers[] = "{$name}: {$value}";
            }

            public function post(string|array $content): bool
            {
                $this->postCalls++;
                $next = array_shift($this->queue);
                if ($next !== null) {
                    $this->current = $next;
                }
                return $this->current['body'] !== false;
            }

            public function getStatus(): ?int
            {
                return $this->current['status'];
            }

            public function getResponseBody(): string|false
            {
                return $this->current['body'];
            }

            public function getLastResponseHeaders(): array
            {
                return ['HTTP/1.1 ' . ($this->current['status'] ?? 0)];
            }
        };
    }

    /**
     * Verify L1 in-memory cache, Request reuse across queries, and PSR-16-safe cache keys.
     *
     * @return void
     */
    public function testMemoryCacheReuseRequestAndPsr16SafeKey(): void
    {
        $config = new Config();
        $cache = $this->createMemoryCache();
        $fakeRequest = $this->createFakeRequest($config, [
            ['status' => 200, 'body' => '{"data":{"title":{"id":"tt0133093"}}}'],
            ['status' => 200, 'body' => '{"data":{"name":{"id":"nm0000206"}}}'],
        ]);

        $factoryCalls = 0;
        $graphql = new GraphQL(
            $cache,
            new NullLogger(),
            $config,
            function () use (&$factoryCalls, $fakeRequest): Request {
                $factoryCalls++;
                return $fakeRequest;
            }
        );

        $first = $graphql->query('query { title(id: "tt0133093") { id } }', 'TitleQuery', ['id' => 'tt0133093']);
        $second = $graphql->query('query { title(id: "tt0133093") { id } }', 'TitleQuery', ['id' => 'tt0133093']);
        $third = $graphql->query('query { name(id: "nm0000206") { id } }', 'NameQuery', ['id' => 'nm0000206']);

        $this->assertSame('tt0133093', $first->title->id);
        $this->assertSame($first, $second);
        $this->assertSame('nm0000206', $third->name->id);

        // Request factory called once (connection/request reused across both HTTP queries)
        $this->assertSame(1, $factoryCalls);
        $this->assertSame(2, $fakeRequest->postCalls);

        // L1 memory cache prevented a second PSR-16 cache->get() on the repeated query
        $this->assertCount(2, $cache->gets);
        $this->assertCount(2, $cache->sets);

        // PSR-16 forbids {}()/\@: in keys
        foreach (array_keys($cache->sets) as $cacheKey) {
            $this->assertSame(0, preg_match('/[{}()\/\\\\@:]/', $cacheKey), "Unsafe PSR-16 key: {$cacheKey}");
        }
    }

    /**
     * Verify HTTP errors do not poison the cache and throw Exception when configured.
     *
     * @return void
     */
    public function testHttpErrorDoesNotCacheAndThrowsWhenEnabled(): void
    {
        $config = new Config();
        $config->throwHttpExceptions = true;
        $cache = $this->createMemoryCache();
        $fakeRequest = $this->createFakeRequest($config, [
            ['status' => 500, 'body' => 'Internal Server Error'],
        ]);

        $graphql = new GraphQL($cache, new NullLogger(), $config, fn(): Request => $fakeRequest);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Failed to retrieve query [TestQuery], IMDb id [tt0133093]');

        try {
            $graphql->query('query { title { id } }', 'TestQuery', ['id' => 'tt0133093']);
        } finally {
            $this->assertCount(0, $cache->sets);
        }
    }

    /**
     * Verify HTTP errors and GraphQL missing-data errors return empty stdClass without caching when exceptions are disabled.
     *
     * @return void
     */
    public function testFailedResponsesDoNotPoisonCache(): void
    {
        $config = new Config();
        $config->throwHttpExceptions = false;
        $cache = $this->createMemoryCache();
        $fakeRequest = $this->createFakeRequest($config, [
            ['status' => 503, 'body' => 'Service Unavailable'],
            ['status' => 200, 'body' => '{"errors":[{"message":"PersistedQueryNotFound"}]}'],
        ]);

        $graphql = new GraphQL($cache, new NullLogger(), $config, fn(): Request => $fakeRequest);

        $httpFail = $graphql->query('query { a }', 'QueryA');
        $gqlFail = $graphql->query('query { b }', 'QueryB');

        $this->assertSame([], get_object_vars($httpFail));
        $this->assertSame([], get_object_vars($gqlFail));
        $this->assertCount(0, $cache->sets);
    }

    /**
     * Verify partial GraphQL errors alongside valid data still return data and cache it.
     *
     * @return void
     */
    public function testPartialGraphQLErrorsStillReturnData(): void
    {
        $config = new Config();
        $cache = $this->createMemoryCache();
        $fakeRequest = $this->createFakeRequest($config, [
            ['status' => 200, 'body' => '{"data":{"title":{"id":"tt0133093"}},"errors":[{"message":"Minor field error"}]}'],
        ]);

        $graphql = new GraphQL($cache, new NullLogger(), $config, fn(): Request => $fakeRequest);
        $result = $graphql->query('query { title { id } }', 'PartialQuery');

        $this->assertSame('tt0133093', $result->title->id);
        $this->assertCount(1, $cache->sets);
    }
}
