<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\GraphQL;
use Imdb\Request;
use PHPUnit\Framework\TestCase;
use Exception;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Tests for GraphQL caching, Request reuse, PSR-16 key safety, and error handling.
 *
 * @see \Imdb\GraphQL
 */
class GraphQLTest extends TestCase
{
    /** @var resource|null */
    private static $serverProcess = null;

    private static string $serverUrl = '';
    private static string $routerFile = '';
    private static string $hitCountFile = '';

    /**
     * Start a local PHP built-in HTTP server for real Request + cURL testing without external network calls.
     *
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($socket === false) {
            self::fail("Unable to bind local test port: {$errstr} ({$errno})");
        }
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if (!is_string($address)) {
            self::fail('Unable to determine local test server address.');
        }

        self::$serverUrl = 'http://' . $address . '/';
        $tmpDir = sys_get_temp_dir();
        $hitTmp = tempnam($tmpDir, 'gql_hits_');
        self::$hitCountFile = $hitTmp !== false ? $hitTmp : ($tmpDir . '/gql_hits_' . uniqid());
        file_put_contents(self::$hitCountFile, '0');
        $routerTmp = tempnam($tmpDir, 'gql_router_');
        self::$routerFile = $routerTmp !== false ? $routerTmp : ($tmpDir . '/gql_router_' . uniqid() . '.php');

        $hitFileExport = var_export(self::$hitCountFile, true);
        $routerCode = <<<PHP
<?php
\$hitFile = {$hitFileExport};
\$count = (int) file_get_contents(\$hitFile);
file_put_contents(\$hitFile, (string) (\$count + 1));

\$raw = file_get_contents('php://input');
\$payload = is_string(\$raw) ? json_decode(\$raw, true) : [];
\$op = is_array(\$payload) ? (\$payload['operationName'] ?? '') : '';

switch (\$op) {
    case 'TitleQuery':
        http_response_code(200);
        header('Content-Type: application/json');
        echo '{"data":{"title":{"id":"tt0133093"}}}';
        break;
    case 'NameQuery':
        http_response_code(200);
        header('Content-Type: application/json');
        echo '{"data":{"name":{"id":"nm0000206"}}}';
        break;
    case 'TestQuery':
        http_response_code(500);
        echo 'Internal Server Error';
        break;
    case 'QueryA':
        http_response_code(503);
        echo 'Service Unavailable';
        break;
    case 'QueryB':
        http_response_code(200);
        header('Content-Type: application/json');
        echo '{"errors":[{"message":"PersistedQueryNotFound"}]}';
        break;
    case 'PartialQuery':
        http_response_code(200);
        header('Content-Type: application/json');
        echo '{"data":{"title":{"id":"tt0133093"}},"errors":[{"message":"Minor field error"}]}';
        break;
    case 'PaginateQuery':
        http_response_code(200);
        header('Content-Type: application/json');
        \$after = is_array(\$payload) && is_array(\$payload['variables'] ?? null) ? (\$payload['variables']['after'] ?? null) : null;
        if (\$after === null) {
            echo '{"data":{"title":{"items":{"edges":[{"node":{"id":"1"}},{"node":{"id":"2"}}],"pageInfo":{"hasNextPage":true,"endCursor":"cursor-2"}}}}}';
        } elseif (\$after === 'cursor-2') {
            echo '{"data":{"title":{"items":{"edges":[{"node":{"id":"3"}}],"pageInfo":{"hasNextPage":false,"endCursor":"cursor-3"}}}}}';
        } else {
            echo '{"data":{"title":{"items":{"edges":[],"pageInfo":{"hasNextPage":false,"endCursor":null}}}}}';
        }
        break;
    default:
        http_response_code(404);
        echo 'Unknown operation';
        break;
}
PHP;
        file_put_contents(self::$routerFile, $routerCode);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = proc_open([PHP_BINARY, '-S', $address, self::$routerFile], $descriptors, $pipes);
        if (!is_resource($proc)) {
            self::fail('Failed to start local PHP test server.');
        }
        self::$serverProcess = $proc;

        // Wait briefly until the local socket accepts connections
        $deadline = microtime(true) + 3.0;
        while (microtime(true) < $deadline) {
            $conn = @fsockopen('127.0.0.1', (int) explode(':', $address)[1], $e1, $e2, 0.1);
            if (is_resource($conn)) {
                fclose($conn);
                return;
            }
            usleep(20000);
        }

        self::fail('Local PHP test server did not become ready in time.');
    }

    /**
     * Stop the local PHP built-in HTTP server and remove temporary files.
     *
     * @return void
     */
    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$serverProcess)) {
            proc_terminate(self::$serverProcess);
            proc_close(self::$serverProcess);
            self::$serverProcess = null;
        }
        if (self::$routerFile !== '' && is_file(self::$routerFile)) {
            @unlink(self::$routerFile);
        }
        if (self::$hitCountFile !== '' && is_file(self::$hitCountFile)) {
            @unlink(self::$hitCountFile);
        }

        parent::tearDownAfterClass();
    }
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
     * Verify L1 in-memory cache, Request reuse across queries, and PSR-16-safe cache keys.
     *
     * @return void
     */
    public function testMemoryCacheReuseRequestAndPsr16SafeKey(): void
    {
        file_put_contents(self::$hitCountFile, '0');

        $config = new Config();
        $config->apiUrl = self::$serverUrl;
        $cache = $this->createMemoryCache();

        $factoryCalls = 0;
        $graphql = new GraphQL(
            $cache,
            new NullLogger(),
            $config,
            function (string $url, Config $cfg) use (&$factoryCalls): Request {
                $factoryCalls++;
                return new Request($url, $cfg);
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
        $this->assertSame('2', file_get_contents(self::$hitCountFile));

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
        $config->apiUrl = self::$serverUrl;
        $config->throwHttpExceptions = true;
        $cache = $this->createMemoryCache();

        $graphql = new GraphQL($cache, new NullLogger(), $config);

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
        $config->apiUrl = self::$serverUrl;
        $config->throwHttpExceptions = false;
        $cache = $this->createMemoryCache();

        $graphql = new GraphQL($cache, new NullLogger(), $config);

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
        $config->apiUrl = self::$serverUrl;
        $cache = $this->createMemoryCache();

        $graphql = new GraphQL($cache, new NullLogger(), $config);
        $result = $graphql->query('query { title { id } }', 'PartialQuery');

        $this->assertSame('tt0133093', $result->title->id);
        $this->assertCount(1, $cache->sets);
    }

    /**
     * Verify paginate() collects edges across multiple cursor pages and stops when hasNextPage is false.
     *
     * @return void
     */
    public function testPaginateCollectsAllPagesAndStopsCleanly(): void
    {
        $config = new Config();
        $config->apiUrl = self::$serverUrl;
        $cache = $this->createMemoryCache();

        $graphql = new GraphQL($cache, new NullLogger(), $config);
        $edges = $graphql->paginate(
            static fn (?string $cursor): array => [
                'query' => 'query Paginate($after: ID) { title { items(after: $after) { edges { node { id } } pageInfo { hasNextPage endCursor } } } }',
                'variables' => ['after' => $cursor],
            ],
            static fn (\stdClass $data): ?\stdClass => ($data->title->items ?? null) instanceof \stdClass
                ? $data->title->items
                : null,
            'PaginateQuery'
        );

        $this->assertCount(3, $edges);
        $this->assertSame('1', $edges[0]->node->id);
        $this->assertSame('2', $edges[1]->node->id);
        $this->assertSame('3', $edges[2]->node->id);
    }

    /**
     * Verify paginate() returns an empty list when the connection object is missing.
     *
     * @return void
     */
    public function testPaginateReturnsEmptyListWhenConnectionMissing(): void
    {
        $config = new Config();
        $config->apiUrl = self::$serverUrl;
        $cache = $this->createMemoryCache();

        $graphql = new GraphQL($cache, new NullLogger(), $config);
        $edges = $graphql->paginate(
            static fn (?string $cursor): array => [
                'query' => 'query { title { id } }',
                'variables' => ['after' => $cursor],
            ],
            static fn (\stdClass $data): ?\stdClass => null,
            'TitleQuery'
        );

        $this->assertSame([], $edges);
    }
}
