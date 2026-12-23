<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Imdb\Tests;

use Imdb\Config;
use Imdb\Title;
use PHPUnit\Framework\TestCase;

/**
 * Tests for Title component delegation (Phase 3 composition).
 *
 * Ensures each domain component can be accessed via $title->{component}()
 * and returns identical data as the delegating proxy methods on Title.
 *
 * @see \Imdb\Title
 */
class TitleComponentTest extends TestCase
{
    private Title $title;

    /**
     * Set up a Title instance backed strictly by the local gzipped demo cache.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $config = new Config();
        $config->cacheDir = dirname(__DIR__) . '/demo/cache';
        $config->cacheUse = true;
        $config->cacheStore = false;
        $config->cacheUseZip = true;
        $config->cacheExpire = 0;
        $config->useLocalization = true;
        $config->language = 'en-US';

        $this->title = new Title('0133093', $config);
    }

    /**
     * Verify media() returns a lazy singleton while stateless component accessors return fresh instances.
     *
     * @return void
     */
    public function testComponentAccessorLifecycle(): void
    {
        $this->assertNotSame($this->title->credits(), $this->title->credits());
        $this->assertSame($this->title->media(), $this->title->media());
        $this->assertNotSame($this->title->episodes(), $this->title->episodes());
        $this->assertNotSame($this->title->boxOffice(), $this->title->boxOffice());
        $this->assertNotSame($this->title->extras(), $this->title->extras());
        $this->assertNotSame($this->title->community(), $this->title->community());
        $this->assertNotSame($this->title->technical(), $this->title->technical());
    }

    /**
     * Verify calling methods directly on components yields identical results as Title methods.
     *
     * @return void
     */
    public function testDirectComponentMethodsMatchTitleMethods(): void
    {
        $this->assertSame($this->title->cast(), $this->title->credits()->cast());
        $this->assertSame($this->title->director(), $this->title->credits()->director());

        $this->assertSame($this->title->photo(true), $this->title->media()->photo(true));
        $this->assertSame($this->title->mainphoto(), $this->title->media()->mainphoto());

        $this->assertSame($this->title->isOngoing(), $this->title->episodes()->isOngoing());
        $this->assertSame($this->title->buildFilter('1999'), $this->title->episodes()->buildFilter('1999'));

        $this->assertSame($this->title->budget(), $this->title->boxOffice()->budget());
        $this->assertSame($this->title->gross(), $this->title->boxOffice()->gross());

        $this->assertSame($this->title->quote(), $this->title->extras()->quote());
        $this->assertSame($this->title->soundtrack(), $this->title->extras()->soundtrack());

        $this->assertSame($this->title->top250(), $this->title->community()->top250());
        $this->assertSame($this->title->mainaward(), $this->title->community()->mainaward());

        $this->assertSame($this->title->runtime(), $this->title->technical()->runtime());
        $this->assertSame($this->title->genre(), $this->title->technical()->genre());
    }
}
