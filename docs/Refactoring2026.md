
 ────── IMPLEMENT PHASE 1
  1. Extract External GraphQL Query Definitions (Quick Win, ~1,000–1,200 lines saved)                     
                                                                                                          
  • Problem: A substantial portion of src/Title.php consists of inline Heredoc (<<<EOF query ... EOF)     
  GraphQL query strings and pagination fragments.                                                         
  • Solution:                                                                                             
      • Move GraphQL queries into external .graphql files (e.g. resources/graphql/title/cast.graphql,     
      resources/graphql/title/episodes.graphql) or a dedicated TitleQueries enum / class.                 
      • Load queries via a query registry or simple helper: $this->loadQuery('PrincipalCredits').         
  • Impact:                                                                                               
      • Zero breaking changes to the public API.                                                          
      • Queries can be linted and syntax-checked with GraphQL tooling.                                    
      • Instantly sheds over 1,000 lines from src/Title.php.


 ────── This phase 2 is not implemented, it's a waste of time, don't make traits of methods that basically are more visible in main class
  2. Group Concerns into Traits (Drop-in BC-Preserving Solution, ~2,000 lines saved)                      
                                                                                                          
  • Problem: src/Title.php has completely separate domains (credits/crew, media/trailers/photos, box-     
  office/financials, reviews/parental guides, episodes/series).                                           
  • Solution: Group related methods, caching properties, and helper routines into focused traits inside a 
  Imdb\Title\Traits\ namespace:                                                                           
      • TitleCreditsTrait: cast(), director(), writer(), creditHelper(), principalCredits(), etc.         
      • TitleMediaTrait: photo(), savephoto(), mainphoto(), trailer(), video(), etc.                      
      • TitleEpisodesTrait: episode(), isOngoing(), seasonYearCheck(), graphQlGetAllEpisodes(), etc.      
      • TitleBoxOfficeTrait: budget(), gross(), companyCredits(), prodCompany(), etc.                     
      • TitleTriviaTrait: trivia(), goof(), quote(), crazyCredit(), soundtrack().                         
  • Impact:                                                                                               
      • 100% backward-compatible: class Title extends MdbBase { use TitleCreditsTrait, TitleMediaTrait, ...;
      }.                                                                                                  
      • src/Title.php itself drops to ~300–400 lines (core metadata & initialization).                    
      • Maintains existing caller contracts and demo scripts.

  ────── IMPLEMENT PHASE 3
  3. Component Delegation / Sub-Objects (Composition over Inheritance, Modern OOP)
                                                                                                          
  • Problem: A Title instance violates the Single Responsibility Principle (SRP) by trying to be a general
  film record, a cast registry, an episode indexer, a photo manager, and a financial report.              
  • Solution:                                                                                             
      • Keep core metadata directly on Title (title(), year(), rating(), plotoutline()).                  
      • Expose domain sub-objects (or repositories) lazy-loaded on demand:                                
        $title->credits()->cast();                                                                        
        $title->credits()->directors();                                                                   
        $title->media()->trailers();                                                                      
        $title->episodes()->list(season: 1);                                                              
        $title->financials()->gross();                                                                    
                                                                                                          
      • For backward compatibility during migration, existing methods on Title can simply proxy:          
        public function cast(): array                                                                     
        {                                                                                                 
            return $this->credits()->cast();                                                              
        }                                                                                                 
                                                                                                          
  • Impact:                                                                                               
      • Testable and mockable units in isolation.                                                         
      • Significantly reduced memory footprint (queries only loaded/executed when specific sub-components 
      are invoked).

  ────── IMPLEMENT PHASE 4
  4. Extract Response Hydrators / Parsers (~500–800 lines saved)                                          
                                                                                                          
  • Problem: Methods contain repetitive parsing logic (e.g. iterating GraphQL edges, normalizing string   
  IDs like stripping tt / nm, formatting date components, thumbnail string concatenation).                
  • Solution:                                                                                             
      • Introduce dedicated hydrators/DTO mappers (e.g. CreditHydrator, EpisodeHydrator, AwardHydrator).  
      • Centralize ID stripping (ImdbId::clean($id, 'tt')) and date formatting helpers instead of         
      repeating them in private helper methods across Title, Name, and Company.       
