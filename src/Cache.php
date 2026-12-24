<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb;

use FilesystemIterator;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Exception;

/**
 * File caching
 * Caches files to disk in cacheDir optionally gzipping if cacheUseZip
 */
final class Cache implements CacheInterface
{
    private const UNSAFE_KEY_CHARS = ['/', '\\', '?', '%', '*', ':', '|', '"', '<', '>'];

    /**
     * Cache constructor.
     * @param Config $config
     * @param LoggerInterface $logger
     * @throws Exception
     */
    public function __construct(
        protected readonly Config $config,
        protected readonly LoggerInterface $logger
    ) {

        if (($this->config->cacheUse || $this->config->cacheStore) && !is_dir($this->config->cacheDir)) {
            @mkdir($this->config->cacheDir, 0755, true);
            @mkdir($this->config->photoroot, 0755, true);

            if (!is_dir($this->config->cacheDir)) {
                $this->logger->critical("[Cache] Configured cache directory [{$this->config->cacheDir}] does not exist!");
                throw new Exception("[Cache] Configured cache directory [{$this->config->cacheDir}] does not exist!");
            }
        }

        if ($this->config->cacheStore && !is_writable($this->config->cacheDir)) {
            $this->logger->critical("[Cache] Configured cache directory [{$this->config->cacheDir}] lacks write permission!");
            throw new Exception("[Cache] Configured cache directory [{$this->config->cacheDir}] lacks write permission!");
        }

        // @TODO add a limit on how frequently a purge can occur
        $this->purge();
    }

    /**
     * {@inheritDoc}
     */
    #[\Override]
    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->config->cacheUse) {
            return $default;
        }

        $cleanKey = $this->sanitiseKey($key);
        $fname = $this->config->cacheDir . '/' . $cleanKey;

        if (!file_exists($fname)) {
            $this->logger->debug("[Cache] Cache miss for [{$key}]");
            return $default;
        }

        $this->logger->debug("[Cache] Cache hit for [$key]");

        if ($this->config->cacheUseZip) {
            /** @psalm-suppress TaintedUrlComponent */
            $content = file_get_contents('compress.zlib://' . $fname); // This can read uncompressed files too
            if ($content === false) {
                return $default;
            }
            if ($this->config->cacheConvertZip) {
                /** @psalm-suppress TaintedUrlComponent */
                $fp = @fopen($fname, 'r');
                if ($fp !== false) {
                    $zipchk = fread($fp, 2);
                    fclose($fp);

                    // Check for gzip magic header bytes (\x1f\x8b)
                    if ($zipchk !== false && strlen($zipchk) >= 2 && !str_starts_with($zipchk, "\x1f\x8b")) {
                        /* converting on access */
                        file_put_contents('compress.zlib://' . $fname, $content);
                    }
                }
            }

            return $content;
        }

        // no zip
        /** @psalm-suppress TaintedUrlComponent */
        $content = file_get_contents($fname);
        if ($content === false) {
            return $default;
        }
        return $content;
    }

    /**
     * {@inheritDoc}
     */
    public function set($key, $value, $ttl = null): bool
    {
        if (!$this->config->cacheStore) {
            return false;
        }

        $cleanKey = $this->sanitiseKey($key);
        $fname = $this->config->cacheDir . '/' . $cleanKey;

        $this->logger->debug("[Cache] Writing key [$key] to [$fname]");

        if ($this->config->cacheUseZip) {
            /** @psalm-suppress TaintedUrlComponent */
            $fp = gzopen($fname, "w");
            if ($fp !== false) {
                gzputs($fp, $value);
                gzclose($fp);
            }
        } else { // no zip
            file_put_contents($fname, $value);
        }

        return true;
    }

    /**
     * This method looks for files older than the cache_expire set in the
     * \Imdb\Config and removes them
     */
    public function purge(): void
    {
        if (!$this->config->cacheStore || $this->config->cacheExpire === 0) {
            return;
        }

        $cacheDir = $this->config->cacheDir;
        if (!is_dir($cacheDir)) {
            return;
        }
        $this->logger->debug("[Cache] Purging old cache entries");

        $iterator = new FilesystemIterator($cacheDir, FilesystemIterator::SKIP_DOTS);
        $now = time();

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isDir() || $file->getFilename() === '.placeholder') {
                continue;
            }

            if ($now - $file->getMTime() > $this->config->cacheExpire) {
                unlink($file->getPathname());
            }
        }
    }

    /**
     * Replace characters the OS won't like using with the filesystem
     *
     * @psalm-taint-escape file
     * @psalm-taint-escape ssrf
     */
    protected function sanitiseKey(string $key): string
    {
        return str_replace(self::UNSAFE_KEY_CHARS, '.', $key);
    }

    /**
     * Some empty functions so we match the interface. These will never be used
     * {@inheritDoc}
     */
    public function getMultiple($keys, $default = null): iterable
    {
        return $default;
    }

    /**
     * Some empty functions so we match the interface. These will never be used
     * {@inheritDoc}
     */
    public function clear(): bool
    {
        return false;
    }

    /**
     * Some empty functions so we match the interface. These will never be used
     *  {@inheritDoc}
     */
    public function delete($key): bool
    {
        return false;
    }

    /**
     * Some empty functions so we match the interface. These will never be used
     * {@inheritDoc}
     */
    public function deleteMultiple($keys): bool
    {
        return false;
    }

    /**
     * Some empty functions so we match the interface. These will never be used
     * {@inheritDoc}
     */
    public function has($key): bool
    {
        return false;
    }

    /**
     * Some empty functions so we match the interface. These will never be used
     * {@inheritDoc}
     *
     * @param iterable<mixed> $values
     */
    public function setMultiple($values, $ttl = null): bool
    {
        return false;
    }
}
