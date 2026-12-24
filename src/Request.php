<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use CurlHandle;
use Exception;

/**
 * The request class
 * Here we emulate a browser accessing the IMDB site. You don't need to
 * call any of its method directly - they are rather used by the IMDB classes.
 */
final class Request
{
    private const DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36';

    /**
     * @var CurlHandle cURL handle instance.
     */
    private CurlHandle $ch;

    /**
     * @var string|false Raw HTML or response payload, or false if request failed or was not sent.
     */
    private string|false $page = false;

    /**
     * @var string Last cURL transport error message, or empty string on success.
     */
    private string $lastError = '';

    /**
     * @var array<string, string> Map of lowercase header name to formatted "Name: Value" header line.
     */
    private array $requestHeaders = [];

    /**
     * @var array<int, string> Raw response header lines captured during execution.
     */
    private array $responseHeaders = [];

    /**
     * @var array<string, string> Parsed response headers keyed by lowercase header name.
     */
    private array $parsedHeaders = [];

    /**
     * Initializes a new HTTP request targeting a specified URL.
     *
     * @param string $url Target endpoint URL.
     * @param Config $config Configuration options (e.g. timeout limits).
     */
    public function __construct(string $url, private readonly Config $config)
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new Exception('Failed to initialize cURL handle');
        }
        $this->ch = $ch;

        curl_setopt_array($this->ch, [
            CURLOPT_ACCEPT_ENCODING => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADERFUNCTION => [$this, 'callbackCurlOptHeaderFunction'],
            CURLOPT_USERAGENT => self::DEFAULT_USER_AGENT,
            CURLOPT_TIMEOUT => $this->config->curloptTimeout,
            CURLOPT_CONNECTTIMEOUT => min(10, max(1, $this->config->curloptTimeout)),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TCP_KEEPALIVE => 1,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2TLS,
        ]);
    }

    /**
     * Adds or replaces a custom HTTP header line on the outbound request.
     *
     * @param string $name Header field name (e.g., 'Accept-Language').
     * @param string $value Header field value (e.g., 'en-US,en;q=0.9').
     */
    public function addHeaderLine(string $name, string $value): void
    {
        $this->setHeader($name, $value);
    }

    /**
     * Sets (or overwrites) a custom HTTP header on the outbound request.
     *
     * @param string $name Header field name (case-insensitive deduplication).
     * @param string $value Header field value.
     */
    public function setHeader(string $name, string $value): void
    {
        $this->requestHeaders[strtolower($name)] = "{$name}: {$value}";
    }

    /**
     * Clears all custom outbound HTTP headers.
     */
    public function resetHeaders(): void
    {
        $this->requestHeaders = [];
    }

    /**
     * Sends an HTTP GET request, resetting any previous POST state.
     *
     * @return bool True if response content was received, false on cURL execution failure.
     */
    public function get(): bool
    {
        curl_setopt($this->ch, CURLOPT_HTTPGET, true);

        return $this->sendRequest();
    }

    /**
     * Sends an HTTP POST request with the specified body content.
     *
     * @param string|array<mixed> $content Raw post body string or key-value payload array.
     * @return bool True if the request executed successfully, false on failure.
     */
    public function post(string|array $content): bool
    {
        curl_setopt($this->ch, CURLOPT_POST, true);
        curl_setopt($this->ch, CURLOPT_POSTFIELDS, $content);

        return $this->sendRequest();
    }

    /**
     * Executes the HTTP request.
     *
     * @return bool True if response content was received, false on cURL execution failure.
     */
    public function sendRequest(): bool
    {
        $this->responseHeaders = [];
        $this->parsedHeaders = [];
        $this->lastError = '';

        curl_setopt($this->ch, CURLOPT_HTTPHEADER, array_values($this->requestHeaders));

        $result = curl_exec($this->ch);
        if (is_string($result)) {
            $this->page = $result;
            return true;
        }

        $this->page = false;
        $this->lastError = curl_error($this->ch);

        return false;
    }

    /**
     * Gets the last cURL transport error message, if any.
     *
     * @return string Error message, or empty string if the last request succeeded.
     */
    public function getError(): string
    {
        return $this->lastError;
    }

    /**
     * Gets the raw response body from the last executed request.
     *
     * @return string|false Raw HTML string, or false if the request failed or hasn't run.
     */
    public function getResponseBody(): string|false
    {
        return $this->page;
    }

    /**
     * Extracts a specific header value from the response in O(1) time.
     *
     * @param string $header Header field name to look up (e.g., 'Content-Type').
     * @return string Trimmed header value, or an empty string if not present.
     */
    public function getResponseHeader(string $header): string
    {
        return $this->parsedHeaders[strtolower($header)] ?? '';
    }

    /**
     * Gets the HTTP response status code for the last request.
     *
     * @return int|null HTTP status code (e.g., 200, 404), or null if the request failed/unexecuted.
     */
    public function getStatus(): ?int
    {
        $statusCode = curl_getinfo($this->ch, CURLINFO_RESPONSE_CODE);

        if ($statusCode === 0) {
            return null;
        }

        return $statusCode;
    }

    /**
     * Gets all raw response header lines captured from the last request.
     *
     * @return array<int, string> Sequential list of raw header strings.
     */
    public function getLastResponseHeaders(): array
    {
        return $this->responseHeaders;
    }

    /**
     * cURL callback function to collect and index response header lines as they arrive.
     *
     * @param CurlHandle $ch The cURL handle instance.
     * @param string $str Header line string received.
     * @return int Length of the string processed.
     *
     * @phpstan-ignore method.unusedParameter (CURLOPT_HEADERFUNCTION: phpstan doesn't understand there are two params)
     */
    private function callbackCurlOptHeaderFunction(CurlHandle $ch, string $str): int
    {
        $len = strlen($str);
        if ($len === 0) {
            return 0;
        }

        $trimmed = trim($str);
        if (str_starts_with(strtoupper($trimmed), 'HTTP/')) {
            $this->responseHeaders = [];
            $this->parsedHeaders = [];
        }

        $this->responseHeaders[] = $str;

        $colonPos = strpos($str, ':');
        if ($colonPos !== false) {
            $name = strtolower(trim(substr($str, 0, $colonPos)));
            $value = trim(substr($str, $colonPos + 1));
            if ($name !== '') {
                $this->parsedHeaders[$name] = $value;
            }
        }

        return $len;
    }
}
