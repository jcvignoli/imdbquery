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
use Imdb\Image;
use Imdb\MediaDownloader;
use Imdb\Name\Components\NameMedia;
use Imdb\Request;
use Imdb\Title\Components\TitleMedia;
use Imdb\User;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Psr\SimpleCache\CacheInterface;
use Stringable;

/**
 * Tests for MediaDownloader, TitleMedia/NameMedia savephoto delegation, and plain-text PSR-3 logging.
 *
 * @see \Imdb\MediaDownloader
 */
class MediaDownloaderTest extends TestCase
{
    /** @var resource|null */
    private static $serverProcess = null;

    private static string $serverUrl = '';
    private static string $routerFile = '';

    /**
     * Start a local PHP built-in HTTP server for deterministic image download tests.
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

        self::$serverUrl = 'http://' . $address;
        $tmpDir = sys_get_temp_dir();
        $routerTmp = tempnam($tmpDir, 'media_router_');
        self::$routerFile = $routerTmp !== false ? $routerTmp : ($tmpDir . '/media_router_' . uniqid() . '.php');

        $routerCode = <<<'PHP'
<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
switch ($path) {
    case '/poster.jpg':
        http_response_code(200);
        header('Content-Type: image/jpeg');
        echo "FAKE_JPEG_BYTES";
        break;
    case '/poster.webp':
        http_response_code(200);
        header('Content-Type: image/webp');
        echo "FAKE_WEBP_BYTES";
        break;
    case '/error.html':
        http_response_code(200);
        header('Content-Type: text/html; charset=utf-8');
        echo "Not Found";
        break;
    case '/notfound':
        http_response_code(404);
        header('Content-Type: text/plain');
        echo "Missing";
        break;
    default:
        http_response_code(404);
        echo "Unknown";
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

        $deadline = microtime(true) + 3.0;
        while (microtime(true) < $deadline) {
            $conn = @fsockopen('127.0.0.1', (int) explode(':', $address)[1], $e1, $e2, 0.1);
            if (is_resource($conn)) {
                fclose($conn);
                return;
            }
            usleep(20000);
        }

        self::fail('Local PHP test server did not start in time.');
    }

    /**
     * Tear down the local PHP built-in HTTP server.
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
        if (self::$routerFile !== '' && file_exists(self::$routerFile)) {
            @unlink(self::$routerFile);
        }
        parent::tearDownAfterClass();
    }

    /**
     * Create an in-memory PSR-3 logger that records all log messages.
     *
     * @return AbstractLogger&object{records: list<array{level: string, message: string}>}
     */
    private function createMemoryLogger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /** @var list<array{level: string, message: string}> */
            public array $records = [];

            /**
             * @param mixed $level
             * @param string|Stringable $message
             * @param array<mixed> $context
             */
            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [
                    'level' => is_string($level) ? $level : '',
                    'message' => (string) $message,
                ];
            }
        };
    }

    /**
     * Verify downloadImage() saves valid image responses via an injected Request factory.
     *
     * @return void
     */
    public function testDownloadImageSuccess(): void
    {
        $config = new Config();
        $logger = $this->createMemoryLogger();
        $downloader = new MediaDownloader(
            $config,
            $logger,
            static fn (string $url, Config $cfg): Request => new Request($url, $cfg)
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'imdb_img_');
        $this->assertNotFalse($tmpFile);

        try {
            $result = $downloader->downloadImage(self::$serverUrl . '/poster.webp', $tmpFile);
            $this->assertTrue($result);
            $this->assertSame('FAKE_WEBP_BYTES', file_get_contents($tmpFile));
            $this->assertSame([], $logger->records);
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * Verify non-image responses fail cleanly and log plain-text messages without HTML tags.
     *
     * @return void
     */
    public function testDownloadImageRejectsNonImageAndLogsWithoutHtml(): void
    {
        $config = new Config();
        $logger = $this->createMemoryLogger();
        $downloader = new MediaDownloader($config, $logger);

        $dest = sys_get_temp_dir() . '/imdb_non_img_' . uniqid() . '.jpg';
        $result = $downloader->downloadImage(self::$serverUrl . '/error.html', $dest);

        $this->assertFalse($result);
        $this->assertFileDoesNotExist($dest);
        $this->assertNotEmpty($logger->records);

        foreach ($logger->records as $record) {
            $this->assertDoesNotMatchRegularExpression('/<(?:br|pre)\b/i', $record['message']);
        }
    }

    /**
     * Verify empty URL and unwritable destination paths fail cleanly without HTML in logs.
     *
     * @return void
     */
    public function testDownloadImageHandlesEmptyUrlAndBadDestination(): void
    {
        $config = new Config();
        $logger = $this->createMemoryLogger();
        $downloader = new MediaDownloader($config, $logger);

        $this->assertFalse($downloader->downloadImage('', '/tmp/unused.jpg'));

        $badDest = sys_get_temp_dir() . '/nonexistent_dir_' . uniqid() . '/poster.jpg';
        $this->assertFalse($downloader->downloadImage(self::$serverUrl . '/poster.jpg', $badDest));
        $this->assertNotEmpty($logger->records);
        $this->assertDoesNotMatchRegularExpression('/<(?:br|pre)\b/i', $logger->records[0]['message']);
    }

    /**
     * Verify TitleMedia and NameMedia delegate savephoto() to MediaDownloader using cached GraphQL fixtures.
     *
     * @return void
     */
    public function testTitleAndNameMediaDelegateSavephoto(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $logger = $this->createMemoryLogger();
        $cache = new \Imdb\Cache($config, $logger);
        $graphql = new GraphQL($cache, $logger, $config);
        $image = new Image();

        $rewritingDownloader = new MediaDownloader(
            $config,
            $logger,
            static fn (string $url, Config $cfg): Request => new Request(self::$serverUrl . '/poster.jpg', $cfg)
        );

        $titleMedia = new TitleMedia('0133093', $graphql, $config, $logger, $image, $rewritingDownloader);
        $nameMedia = new NameMedia('0000206', $graphql, $config, $logger, $image, $rewritingDownloader);

        $titleFile = tempnam(sys_get_temp_dir(), 'imdb_title_');
        $nameFile = tempnam(sys_get_temp_dir(), 'imdb_name_');
        $this->assertNotFalse($titleFile);
        $this->assertNotFalse($nameFile);

        try {
            $this->assertTrue($titleMedia->savephoto($titleFile, true));
            $this->assertSame('FAKE_JPEG_BYTES', file_get_contents($titleFile));

            $this->assertTrue($nameMedia->savephoto($nameFile, true));
            $this->assertSame('FAKE_JPEG_BYTES', file_get_contents($nameFile));
        } finally {
            @unlink($titleFile);
            @unlink($nameFile);
        }
    }

    /**
     * Verify invalid IMDb IDs on MdbBase and User log plain-text messages without HTML tags.
     *
     * @return void
     */
    public function testInvalidIdLogsContainNoHtmlTags(): void
    {
        $config = new Config();
        $logger = $this->createMemoryLogger();
        $cache = $this->createStub(CacheInterface::class);

        try {
            new \Imdb\Title('invalid-id', $config, $logger, $cache);
            $this->fail('Expected InvalidArgumentException for invalid Title ID.');
        } catch (\InvalidArgumentException) {
        }

        try {
            new User('invalid-user', $config, $logger, $cache);
            $this->fail('Expected InvalidArgumentException for invalid User ID.');
        } catch (\InvalidArgumentException) {
        }

        $this->assertCount(2, $logger->records);
        foreach ($logger->records as $record) {
            $this->assertDoesNotMatchRegularExpression('/<(?:br|pre)\b/i', $record['message']);
        }
    }
}
