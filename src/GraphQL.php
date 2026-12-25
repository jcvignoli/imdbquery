<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Closure;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Exception;
use stdClass;

/**
 * Accessing Movie information through GraphQL
 *
 * @see Cache
 * @see Request
 */
final class GraphQL
{
    /**
     * In-memory (L1) cache of decoded GraphQL responses for this instance.
     *
     * @var array<string, stdClass>
     */
    private array $memoryCache = [];

    /**
     * Reusable HTTP request instance for connection keep-alive.
     */
    private ?Request $request = null;

    /**
     * GraphQL constructor.
     *
     * @param CacheInterface $cache
     * @param LoggerInterface $logger
     * @param Config $config
     * @param null|(Closure(string, Config): Request) $requestFactory Optional factory for creating Request instances
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        private readonly Config $config,
        private readonly ?Closure $requestFactory = null
    ) {
    }

    /**
     * Execute a GraphQL query using L1 memory cache, PSR-16 cache, and HTTP fallback.
     *
     * @param string $query
     * @param string|null $qn
     * @param array<string, mixed> $variables
     * @return stdClass
     * @throws Exception When HTTP request fails and Config::$throwHttpExceptions is enabled
     */
    public function query(string $query, ?string $qn = null, array $variables = []): stdClass
    {
        $key = $this->buildCacheKey($query, $qn, $variables);

        if (isset($this->memoryCache[$key])) {
            return $this->memoryCache[$key];
        }

        $fromCache = $this->cache->get($key);
        if (is_string($fromCache)) {
            $decoded = json_decode($fromCache);
            if ($decoded instanceof stdClass) {
                $this->memoryCache[$key] = $decoded;
                return $decoded;
            }
        }

        // strip spaces from query due to hosters request limit
        $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));
        $result = $this->doRequest($fullQuery, $qn, $variables);
        if ($result === null) {
            return new stdClass();
        }

        $this->memoryCache[$key] = $result;

        if (!($this->cache instanceof Cache) || $this->config->cacheStore) {
            $encodedResult = json_encode($result);
            if ($encodedResult !== false) {
                $this->cache->set($key, $encodedResult);
            }
        }

        return $result;
    }

    /**
     * Execute a cursor-paginated GraphQL query until all edges are fetched.
     *
     * @param callable(?string): array{query: string, variables: array<string, mixed>} $requestBuilder Builds query and variables for a given cursor
     * @param callable(stdClass): ?stdClass $connectionExtractor Extracts the connection object (containing edges and pageInfo) from decoded response data
     * @param string|null $queryName GraphQL operation name
     * @return list<stdClass> List of edge objects
     * @throws Exception When HTTP request fails and Config::$throwHttpExceptions is enabled
     */
    public function paginate(callable $requestBuilder, callable $connectionExtractor, ?string $queryName = null): array
    {
        $edges = [];
        $cursor = null;
        $hasNextPage = true;

        while ($hasNextPage) {
            $request = $requestBuilder($cursor);
            $data = $this->query($request['query'], $queryName, $request['variables']);
            $connection = $connectionExtractor($data);

            if (!$connection instanceof stdClass || !isset($connection->edges) || !is_array($connection->edges)) {
                return $edges;
            }

            foreach ($connection->edges as $edge) {
                if ($edge instanceof stdClass) {
                    $edges[] = $edge;
                }
            }

            $hasNextPageFlag = $connection->pageInfo->hasNextPage ?? false;
            $endCursor = $connection->pageInfo->endCursor ?? null;
            if ($hasNextPageFlag === true && is_string($endCursor) && $endCursor !== '') {
                $cursor = $endCursor;
            } else {
                $hasNextPage = false;
            }
        }

        return $edges;
    }

    /**
     * Build a cache key compatible with both legacy disk Cache fixtures and strict PSR-16 stores.
     *
     * @param string $query
     * @param string|null $qn
     * @param array<string, mixed> $variables
     * @return string
     */
    private function buildCacheKey(string $query, ?string $qn, array $variables): string
    {
        $localeSuffix = ''; // fr-fr, en-en, etc.
        if ($this->config->useLocalization === true) {
            $sanitizedLang = preg_replace(
                '/[^a-z0-9]+/',
                '_',
                strtolower($this->config->language)
            );
            $localeSuffix = '-' . ($sanitizedLang !== null ? $sanitizedLang : '');
        }

        $encodedVars = count($variables) > 0 ? json_encode($variables) : '';
        $varsString = $encodedVars !== false ? $encodedVars : '';

        if ($this->cache instanceof Cache) {
            /** @psalm-suppress WeakHash (it's not really meant to obfuscate the name) */
            return "gql.{$qn}." . $varsString . md5($query) . $localeSuffix . '.json';
        }

        $safeQueryName = $qn !== null && $qn !== ''
            ? (preg_replace('/[^A-Za-z0-9_.-]+/', '_', $qn) ?? 'query')
            : 'query';
        $hash = hash('xxh128', $query . '|' . $varsString . '|' . $localeSuffix);

        return "gql.{$safeQueryName}.{$hash}.json";
    }

    /**
     * Get or initialize the reusable Request instance for GraphQL API calls.
     *
     * @return Request
     */
    private function getRequest(): Request
    {
        if ($this->request !== null) {
            return $this->request;
        }

        $request = $this->requestFactory !== null
            ? ($this->requestFactory)($this->config->apiUrl, $this->config)
            : new Request($this->config->apiUrl, $this->config);

        $request->addHeaderLine('Content-Type', 'application/json');
        $request->addHeaderLine('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36');
        $request->addHeaderLine('x-imdb-client-name', 'imdb-web-next-localized');

        if ($this->config->useLocalization === true) {
            $request->addHeaderLine('x-imdb-user-country', $this->config->country !== '' ? $this->config->country : 'US');
            $request->addHeaderLine('X-Imdb-User-Language', $this->config->language !== '' ? $this->config->language : 'en-US');
        }

        $this->request = $request;
        return $this->request;
    }

    /**
     * Execute the HTTP GraphQL POST request.
     *
     * @param string $query
     * @param string|null $queryName
     * @param array<string, mixed> $variables
     * @return stdClass|null Decoded `data` object on success, or null on error
     * @throws Exception When HTTP request fails and Config::$throwHttpExceptions is enabled
     */
    private function doRequest(string $query, ?string $queryName = null, array $variables = []): ?stdClass
    {
        $payload = json_encode(
            [
                'operationName' => $queryName,
                'query' => $query,
                'variables' => (object) $variables, // apparently $variables needs to be object
            ]
        );

        if ($payload === false) {
            $this->logger->error('[GraphQL] Failed to JSON encode request payload for ' . ($queryName ?? ''));
            return null;
        }

        $request = $this->getRequest();
        $this->logger->info('[GraphQL] Requesting ' . ($queryName ?? ''));
        $request->post($payload);

        $status = $request->getStatus();
        if ($status === 200) {
            $responseBody = $request->getResponseBody();
            $responseObj = is_string($responseBody) ? json_decode($responseBody) : null;

            // Ensure response contains expected data property
            if (
                $responseObj instanceof stdClass
                && isset($responseObj->data)
                && $responseObj->data instanceof stdClass
            ) {
                if (isset($responseObj->errors)) {
                    $errorsJson = json_encode($responseObj->errors);
                    $this->logger->warning(
                        '[GraphQL] Partial errors for ' . ($queryName ?? '')
                        . ' Errors: ' . ($errorsJson !== false ? $errorsJson : '')
                    );
                }
                return $responseObj->data;
            }

            $responseStr = is_string($responseBody) ? $responseBody : '';
            $this->logger->error(
                '[GraphQL] GraphQL Error or Missing Data for ' . ($queryName ?? '')
                . ' Response: ' . $responseStr
            );
            return null;
        }

        $rawBody = $request->getResponseBody();
        $responseStr = is_string($rawBody) ? $rawBody : '';
        $curlError = $request->getError();
        $this->logger->error(
            '[GraphQL] Failed to retrieve query ' . ($queryName ?? '')
            . ' (HTTP ' . ($status ?? 'null') . ')'
            . ($curlError !== '' ? ' cURL error: ' . $curlError : '')
            . ' Response headers: ' . implode(' ', $request->getLastResponseHeaders())
            . ' Response body: ' . $responseStr
        );
        if ($this->config->throwHttpExceptions) {
            // Some classes don't use imdbId like Chart, Trailers, Calendar and KeywordSearch
            $imdbErrorID = isset($variables['id']) && is_string($variables['id']) ? $variables['id'] : 'n/a';
            $message = "Failed to retrieve query [{$queryName}], IMDb id [{$imdbErrorID}]";
            $this->logger->error($message);
            throw new Exception($message);
        }

        return null;
    }
}
