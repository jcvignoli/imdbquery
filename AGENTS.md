## Persona
- You specialize in building lisible code. If you find previous errors, you fix them.
- You understand security risks and translate that into clear docs, comprehensive tests, actionable insights.

## IMDbQuery Project

- The project is a PHP library for retrieving film and TV information from IMDb. It is located in src folder.
- This library uses GraphQL API from imdb to get the data.
- A demo is available in demo folder
- A former source of the libraries can be found there: https://github.com/duck7000/imdbGraphQLPHP/ check the commits, since it's stilled developped.

### Version Requirements
- Target compatibility should match current supported PHP versions in composer.json

## Code Style

- Follow the formatting rules in phpcs.xml.dist, phpstan and phan
- Always improve towards Object Oriented coding.
- Classes must follow PSR-4 recommendations.
- Short ternary operator to check if a value is false is not allowed. Use null coalesce operator if applicable or consider using long ternary.
- Never use empty(), but rather a more strict comparison
- Don't use old `array()` but modern `[]` instead
- Comment each method, function and class. Always explain what it does, the link with other classes with @see, put @param and @return in phpdoc/phpstan format
- Use meaningful variable names, constants, not short ones.
- Don't use smart code. Don't obfuscate your code.
- PHP files must include declare( strict_types = 1 );
- Uses modern PHP features (readonly, union types, etc.)

## Security

- Must be PHPStan, Phan, PHPCS, Psalm, and PHPUnit compliant
- Never commit secrets or API keys to repository. Never commit a configuration file in src. Mock of configs are available in tests folder. All config files in tests are ok to commit.

## Extra

- Increment docs/CHANGELOG.md with the latest changes
- Create new PHPUnit tests to cover all functionalities
- Parse docs/TODO.md to check any new task. Remove the tasks from there and increment docs/CHANGELOG.md

## History

Originally, this library was created by [Andreas Itzchak Rehberg](https://izzy.rehbergs.info/ "Personal Website"). A few years later, when Andreas got tired, T. Boothman took over [IMDbPHP](https://github.com/tboothman/imdbphp/ "IMDbPHP GIT"). When Boothman got tired, [Duck700](https://github.com/duck7000/imdbGraphQLPHP "IMDbGraphQLPHP GIT") took over.
Now this developped by jcv.
