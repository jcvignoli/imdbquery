<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use stdClass;

/**
 * Accessing Movie information through GraphQL
 */
class GraphQL
{
    /**
     * GraphQL constructor.
     * @param CacheInterface $cache
     * @param LoggerInterface $logger
     * @param Config $config
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        private readonly Config $config
    ) {
    }

    /**
     * Build the query.
     *
     * @param string $query
     * @param string|null $qn
     * @param array{id?:string|null, after?:string|null} $variables
     * @return stdClass
     */
    public function query(string $query, ?string $qn = null, array $variables = array()): stdClass
    {
        $localeSuffix = ''; // fr-fr, en-en, etc.
        if ($this->config->useLocalization === true) {
            $localeSuffix = '-' . preg_replace(
                '/[^a-z0-9]+/',
                '_',
                strtolower($this->config->language)
            );
        }
        $encodedVars = count($variables) > 0 ? json_encode($variables) : '';
        $key = "gql.$qn." . ($encodedVars !== false ? $encodedVars : '') . md5($query) . $localeSuffix . ".json";

        $fromCache = $this->cache->get($key);
        if (is_string($fromCache)) {
            $decoded = json_decode($fromCache);
            if ($decoded instanceof stdClass) {
                return $decoded;
            }
        }
        // strip spaces from query due to hosters request limit
        $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));
        $result = $this->doRequest($fullQuery, $qn, $variables);
        $encodedResult = json_encode($result);
        if ($encodedResult !== false) {
            $this->cache->set($key, $encodedResult);
        }
        return $result;
    }

    /**
     * @param string $query
     * @param string|null $queryName
     * @param array{id?:string|null, after?:string|null} $variables
     * @return stdClass
     */
    private function doRequest(string $query, ?string $queryName = null, array $variables = array()): stdClass
    {
        $request = new Request($this->config->apiUrl, $this->config);
        $request->addHeaderLine("Content-Type", "application/json");
        $request->addHeaderLine("User-Agent", "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36");
        $request->addHeaderLine("x-imdb-client-name", "imdb-web-next-localized");

        if ($this->config->useLocalization === true) {
            $request->addHeaderLine("x-imdb-user-country", $this->config->country !== '' ? $this->config->country : "US");
            $request->addHeaderLine("X-Imdb-User-Language", $this->config->language !== '' ? $this->config->language : "US");
        }
        $payload = json_encode(
            array(
                'operationName' => $queryName,
                'query' => $query,
                'variables' => (object) $variables // apparently $variables needs to object
            )
        );

        if ($payload === false) {
            $this->logger->error("[GraphQL] Failed to JSON encode request payload for {$queryName}");
            return new stdClass();
        }

        $this->logger->info("[GraphQL] Requesting {$queryName}");
        $request->post($payload);
        if (200 === $request->getStatus()) {
            $responseBody = $request->getResponseBody();
            $responseObj = is_string($responseBody) ? json_decode($responseBody) : null;

            // Ensure response contains expected data property
            if (
                $responseObj instanceof stdClass
                && isset($responseObj->data)
                && $responseObj->data instanceof stdClass
            ) {
                return $responseObj->data;
            }

            $responseStr = is_string($responseBody) ? $responseBody : '';
            $this->logger->error('[GraphQL] GraphQL Error or Missing Data for ' . $queryName . ' Response: ' . $responseStr);
            return new \stdClass();
        } else {
            $rawBody = $request->getResponseBody();
            $responseStr = is_string($rawBody) ? $rawBody : '';
            $this->logger->error('[GraphQL] Failed to retrieve query ' . $queryName . ' Response headers: ' . implode(' ', $request->getLastResponseHeaders()) . ' Response body: ' . $responseStr);
            if ($this->config->throwHttpExceptions) {
                // Some classes don't use imdbId like Chart, Trailers, Calendar and KeywordSearch
                $imdbErrorID = !isset($variables['id']) ? 'n/a' : $variables['id'];
                $this->logger->error("Failed to retrieve query [{$queryName}] , IMDb id [{$imdbErrorID}]");
            }
            return new stdClass();
        }
    }
}
