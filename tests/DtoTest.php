<?php

/**
 * IMDbQuery
 * This program is free software; you can redistribute and/or modify it
 * under the terms of the GNU General Public License (see doc/LICENSE)
 */

declare(strict_types=1);

namespace Tests;

use Imdb\Company;
use Imdb\Company\CompanyHydrator;
use Imdb\Config;
use Imdb\Dto\AirdateParts;
use Imdb\Dto\CastMember;
use Imdb\Dto\CompanyAffiliation;
use Imdb\Dto\CompanyEmployment;
use Imdb\Dto\CompanyJob;
use Imdb\Dto\CompanyKnownFor;
use Imdb\Dto\CompanyMeterRanking;
use Imdb\Dto\CompanyProfile;
use Imdb\Dto\CompanyStaffMember;
use Imdb\Dto\Episode;
use Imdb\GraphQL;
use Imdb\Image;
use Imdb\Title;
use Imdb\Title\TitleHydrator;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;

/**
 * Tests for immutable readonly DTOs and DTO-returning facade/hydrator methods.
 *
 * @see \Imdb\Dto\CastMember
 * @see \Imdb\Dto\Episode
 * @see \Imdb\Dto\CompanyProfile
 */
class DtoTest extends TestCase
{
    /**
     * Verify CastMember round-trips with Title::cast() and has readonly properties.
     *
     * @return void
     */
    public function testCastMemberDtoRoundTripAndTitleCastDto(): void
    {
        $config = new Config();
        $config->cacheDir = __DIR__ . '/cache/';
        $config->useCache = true;
        $config->storeCache = false;
        $config->useZip = true;

        $title = new Title('0133093', $config);
        $castArrays = $title->cast();
        $castDtos = $title->castDto();

        $this->assertNotEmpty($castDtos);
        $this->assertSameSize($castArrays, $castDtos);
        $this->assertInstanceOf(CastMember::class, $castDtos[0]);
        $this->assertSame($castArrays[0], $castDtos[0]->toArray());
        $this->assertSame($castArrays[0]['name'], $castDtos[0]->name);
        $this->assertSame($castArrays[0]['imdb'], $castDtos[0]->imdb);
    }

    /**
     * Verify Episode and AirdateParts DTOs round-trip cleanly via TitleHydrator::hydrateEpisodeDto().
     *
     * @return void
     */
    public function testEpisodeDtoHydrationAndRoundTrip(): void
    {
        $edge = (object) [
            'node' => (object) [
                'id' => 'tt0959621',
                'titleText' => (object) ['text' => 'Pilot'],
                'plot' => (object) ['plotText' => (object) ['plainText' => 'A chemistry teacher turns to crime.']],
                'primaryImage' => (object) [
                    'url' => 'https://m.media-amazon.com/images/M/episode.jpg',
                    'width' => 1000,
                    'height' => 563,
                ],
                'series' => (object) [
                    'displayableEpisodeNumber' => (object) [
                        'episodeNumber' => (object) [
                            'episodeNumber' => 1,
                        ],
                    ],
                ],
                'releaseDate' => (object) [
                    'day' => 20,
                    'month' => 1,
                    'year' => 2008,
                ],
            ],
        ];

        $arrayResult = TitleHydrator::hydrateEpisodeEdge($edge, 1, new Image(), false, 200, 112);
        $dto = TitleHydrator::hydrateEpisodeDto($edge, 1, new Image(), false, 200, 112);

        $this->assertInstanceOf(Episode::class, $dto);
        $this->assertInstanceOf(AirdateParts::class, $dto->airdateParts);
        $this->assertSame('0959621', $dto->imdbid);
        $this->assertSame('Pilot', $dto->title);
        $this->assertSame(1, $dto->season);
        $this->assertSame(1, $dto->episode);
        $this->assertSame(20, $dto->airdateParts->day);
        $this->assertSame(1, $dto->airdateParts->month);
        $this->assertSame(2008, $dto->airdateParts->year);
        $this->assertSame($arrayResult, $dto->toArray());
    }

    /**
     * Verify CompanyProfile and all nested DTOs hydrate and round-trip cleanly.
     *
     * @return void
     */
    public function testCompanyProfileDtoHydrationAndRoundTrip(): void
    {
        $rawCompany = (object) [
            'id' => 'co0002663',
            'companyText' => (object) ['text' => 'Warner Bros.'],
            'country' => (object) ['text' => 'United States'],
            'companyTypes' => [
                (object) ['text' => 'Production'],
            ],
            'meterRanking' => (object) [
                'currentRank' => 12,
                'rankChange' => (object) [
                    'changeDirection' => 'UP',
                    'difference' => 3,
                ],
            ],
            'keyStaff' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'name' => (object) [
                                'id' => 'nm0000001',
                                'nameText' => (object) ['text' => 'Jane Doe'],
                            ],
                            'summary' => (object) [
                                'employment' => [
                                    (object) [
                                        'title' => (object) ['text' => 'CEO'],
                                        'occupation' => (object) ['text' => 'Executive'],
                                        'branch' => (object) ['text' => 'Film'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'knownForTitles' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'title' => (object) [
                                'id' => 'tt0133093',
                                'titleText' => (object) ['text' => 'The Matrix'],
                                'releaseYear' => (object) ['year' => 1999, 'endYear' => null],
                            ],
                            'summary' => (object) [
                                'jobs' => [
                                    (object) [
                                        'category' => (object) ['text' => 'Production'],
                                        'job' => (object) ['text' => 'in association with'],
                                    ],
                                ],
                                'countries' => [
                                    (object) ['text' => 'United States'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'affiliations' => (object) [
                'edges' => [
                    (object) [
                        'node' => (object) [
                            'company' => (object) ['companyText' => (object) ['text' => 'Village Roadshow']],
                            'text' => 'Co-production partner',
                        ],
                    ],
                ],
            ],
        ];

        $arrayResult = CompanyHydrator::hydrateCompanyInfo($rawCompany);
        $dto = CompanyHydrator::hydrateCompanyInfoDto($rawCompany);

        $this->assertInstanceOf(CompanyProfile::class, $dto);
        $this->assertSame('0002663', $dto->id);
        $this->assertSame('Warner Bros.', $dto->name);
        $this->assertInstanceOf(CompanyMeterRanking::class, $dto->meterRanking);
        $this->assertSame(12, $dto->meterRanking->currentRank);
        $this->assertSame('UP', $dto->meterRanking->changeDirection);
        $this->assertInstanceOf(CompanyStaffMember::class, $dto->keyStaff[0]);
        $this->assertInstanceOf(CompanyEmployment::class, $dto->keyStaff[0]->employments[0]);
        $this->assertInstanceOf(CompanyKnownFor::class, $dto->knownFor[0]);
        $this->assertInstanceOf(CompanyJob::class, $dto->knownFor[0]->jobs[0]);
        $this->assertInstanceOf(CompanyAffiliation::class, $dto->affiliations[0]);
        $this->assertSame($arrayResult, $dto->toArray());
    }

    /**
     * Verify Company::companyInfoDto() returns null when the GraphQL response has no company node.
     *
     * @return void
     */
    public function testCompanyInfoDtoReturnsNullWhenMissing(): void
    {
        $config = new Config();
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('get')->willReturn((string) json_encode(['company' => null]));
        $graphql = new GraphQL($cache, new NullLogger(), $config);

        $company = new Company($config, null, $cache, $graphql);
        $this->assertNull($company->companyInfoDto('co0002663'));
    }
}
