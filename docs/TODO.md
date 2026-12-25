## Proceed with only one instrution at a time                                                                            
                                                                                                   
5. Use PHP 8.1 Backed Enums & Strict Input Validation                                                    
                                                                                                   
• Current state: News::newsList() interpolates $listType directly into the GraphQL query (category:      
$listType), TitleSearch::search() accepts raw strings for types, and MdbBase::setid() logs and continues 
with an empty $this->imdbID on invalid IDs.
• Improvement: Introduce PHP 8.1 backed enums (NewsCategory, TitleType, SortBy, SortOrder) for GraphQL   
enum values (accepting enum|string during transition) and fail fast with InvalidArgumentException on     
malformed IMDb IDs or invalid enum inputs.

6. Split Config & Decouple Cache from Image Paths

• Current state: src/Config.php:15-450 is a 450-line god-object mixing HTTP, cache, localization, search 
limits, and 14 separate thumbnail dimension properties. Additionally, Cache::__construct() calls         
@mkdir($this->config->photoroot, ...) even though Cache only manages cacheDir.
• Improvement: Remove $photoroot creation from Cache, and group Config into focused sub-configs (e.g.,   
CacheConfig, HttpConfig, ThumbnailConfig, LocalizationConfig) while keeping top-level properties on      
Config if backwards compatibility is needed.

7. Gradually Replace Complex Array Shapes with readonly DTOs (Next Major)

• Current state: src/Title.php:27-61, src/Name.php:23-50, and src/Company.php:19-55 define ~40 nested    
@phpstan-type array shapes.
• Improvement: For new endpoints or a v2 release, return readonly DTOs (e.g., CastMember, Episode,       
CompanyProfile) from hydrators so callers get IDE autocompletion and runtime type safety instead of      
untyped associative arrays.

