# Development

## Local environment

```
composer install
composer serve             # php -S 127.0.0.1:8000 -t .
composer worker            # resource worker, in a second terminal (Ctrl+C stops it)
composer queue-worker      # queue worker (buildings, research, shipyard), in a third terminal
composer fleet-worker      # fleet worker (missions, missiles), in a fourth terminal
```
Then run the installer at `http://127.0.0.1:8000/install/`. XAMPP works too (project in
`htdocs/xnovia`, browse `http://localhost/xnovia/`); start the workers from the project folder with
`C:\xampp\php\php.exe install\resource-worker.php`, `install\queue-worker.php` and `install\fleet-worker.php`
(or `composer worker`, `composer queue-worker` and `composer fleet-worker`).

Production rates change, the queues progress and the fleets fly only while the workers run (see [maintenance.md](maintenance.md#resource-worker));
it waits while database migrations are pending (`php install/cli.php`). `--once` runs a single
tick, handy to check a change of production.

Useful for testing:

* *Administration → Random players* fills the universe with generated accounts;
* *Administration → Add resources* / *Add moon*;
* set `game_speed` and `fleet_speed` high (for example 250000) to finish queues and flights quickly;
* Set `XNOVIA_SQL_DEBUG=1` in the root `.env` to show SQL statements and timings in the page footer for universe and lobby administrators. Bound values stay hidden. Use `0` to disable or leave empty to follow the `debug` game setting. Recreate the app container after changing `.env` with Docker Compose.

## Adding a page

1. Create the controller in `src/Controller` (or `src/Controller/Admin`):

   ```php
   <?php

   declare(strict_types=1);

   namespace Xmke\Xnova\Controller;

   use Xmke\Xnova\Common\Language;
   use Xmke\Xnova\Http\Controller;
   use Xmke\Xnova\View\Page;
   use Xmke\Xnova\View\Template;

   final class ExampleController implements Controller
   {
       public function handle(): void
       {
           global $lang;
           Language::load('example');
           Page::display(Template::render('example_body', $lang), $lang['example_title']);
       }
   }
   ```

2. Register it in `src/Http/Routes.php`:

   ```php
   'example' => new Route(Pages\ExampleController::class),
   ```

   Use `identity: Identity::None` for public pages, `admin: true` for administration pages (and
   check `$user['authlevel']` in the controller), `light: true` when the page does not need fleets
   to be processed or the planet to be loaded.

3. Add the template `templates/OpenGame/example_body.tpl`.
4. Add the texts to `language/en/example.json`, `language/fr/example.json` and `language/it/example.json`.
   Keep the same keys and argument names in every locale. English supplies missing translations.
5. Link to it with `index.php?page=example` (`Http\Kernel::url('example', [...])` builds the URL).

## Translations

Each UTF-8 JSON catalog contains ICU MessageFormat strings. The directory is the locale and the
relative filename is the domain, such as `admin/interface`. Keep the existing keys stable.
Nested maps such as `tech` and `info` retain the numeric game IDs used by PHP.

Requests read the catalogs compiled to PHP in `cache/language/` (`Common\LanguageCache`, served by
OPcache), not the JSON. A catalog older than its JSON is compiled again when OPcache checks
timestamps (the default outside the Docker images). Otherwise run `php install/build-cache.php`
or *Administration → Clear the template cache* after changing a catalog.

Use named arguments such as `{endDate}`. For quantities use ICU plural branches, for example
`{count, plural, =0 {No populated planets} =1 {# populated planet} other {# populated planets}}`.
Use `Language::format()` with the pattern and a named argument array, as in
`Language::format($lang['gf_planet_count'], ['count' => $count])`. Pass the recipient's locale as
the third argument for messages written in another player's language. Pass preformatted dates or
game quantities when the display has an established format.

PHP templates still receive plain labels and rendered messages. Escape arguments according to
the output context. Existing catalog entries can include HTML or entities used by the PHP
views. Add new messages as plain text where possible. The live clock and the sales counter in
the current browser UI interpolate simple named arguments in text. Keep `clock_text`
(`{date}`, `{time}`) and `adm_sales_active` (`{count}`) within that subset.

A React build can import the same JSON files. Flatten nested keys with their domain, for example
`tech.tech.202`, to create stable React Intl message IDs. Use `en` as `defaultLocale` and
supply the English entry as `defaultMessage` for fallback. For legacy strings with HTML,
`IntlMessageFormat` supports `ignoreTag: true`, which returns the markup as text. Convert
such entries to text or explicit React components when porting the corresponding views.
Keep the source catalogs under the existing server directory restrictions and bundle the
catalogs needed by the client when building React.
[PHP MessageFormatter](https://www.php.net/manual/en/class.messageformatter.php) ·
[React Intl](https://formatjs.github.io/docs/react-intl/api/#formatmessage) ·
[FormatJS IntlMessageFormat](https://formatjs.github.io/docs/intl-messageformat/)

## Conventions

* New classes: `declare(strict_types=1)`, typed parameters and return values, `final` by default,
  one class per file under the PSR-4 path.
* Files moved from the legacy code keep coercive typing on purpose; convert them only together with
  the casts their inputs need.
* **SQL**: always `Database::query/fetch/fetchAll/fetchColumn($sql, $table, $parameters)` with `?`
  placeholders. `{{table}}` is replaced by the prefixed table name. Dynamic column names go through
  `Database::identifier()`, lists of placeholders through `Database::placeholders($n)`, `LIKE`
  patterns through `Database::containsPattern()`. Several writes that must succeed together go in
  `Database::transaction(fn () => ...)`.
* **Output**: `{{value}}` escapes; use `{{{value}}}` only for HTML built by the code from
  escaped parts. In PHP, escape with `View\Html::escape()`; player text with formatting goes
  through `View\UserText`.
* **Forms**: every POST is checked against the session CSRF token. `Page::display()` adds the token
  to the forms it renders; forms built in JavaScript read it from `data-token`. A GET link that
  changes state must carry `Csrf::query()` and the controller must call `Csrf::requireToken()`.
* **Shell**: the application does not run external commands; keep it that way.
* **Game data**: change prices, production, requirements or combat values in `includes/data/*.php`,
  not in the controllers. A new element needs an identifier, a database column (installer and
  migration), entries in the data files, texts in `tech.json` and `infos.json` in every language and
  images in `skins/*/gebaeude/`.
* **Database changes**: write a migration in `src/Install/Migration` and register it in
  `Install\Migrator::all()` ([versions.md](versions.md#writing-a-migration)). New installations
  run every migration, so `includes/databaseinfos.php` stays as it is.
* **Points**: anything that creates or destroys buildings, research, ships or defenses must update
  the points with `Game\Score\ScoreChange` so that they stay equal to a full rebuild.
* **Scripts**: plain JavaScript in `scripts/`, no global dependency; reference them in templates with
  `{{asset_v}}` so browsers fetch new versions.

## Templates
Templates (`templates/OpenGame/*.tpl`) are compiled to PHP by
[LightnCandy](https://github.com/zordius/lightncandy) (`View\Template`) with only the Handlebars
features below. Render one with `Template::render('name', $data)`, a source with
`Template::renderString($source, $data)`.

* `{{value}}` escapes (existing entities are kept); `{{{value}}}` prints HTML as it is.
* Every block says what it does: `{{#if value}}…{{else}}…{{/if}}`, `{{#unless value}}`, `{{^value}}…{{/value}}`
  (shown when the value is empty), `{{#each list}}…{{else}}…{{/each}}` (`{{.}}` or `{{this}}` is the
  item of a list of values), `{{#with hash}}…{{/with}}` (shown when the hash is not empty or `false`).
  A bare `{{#value}}` is refused by `TemplateTest`: its context would depend on the type of the value.
* A name is read from the current context only, never from the enclosing ones (a lookup through
  every context would slow down every value). `{{#each}}` and `{{#with}}` open a context;
  `{{#if}}`, `{{#unless}}` and `{{^value}}` do not. A value of an enclosing context is written
  `{{../name}}`, two levels up `{{../../name}}`:

  ```handlebars
  {{#each rows}}<tr><td>{{name}}</td><td>{{../gm_edit}}</td>{{#with fleet}}<td>{{ships}} {{../name}} {{../../skin_path}}</td>{{/with}}</tr>{{/each}}
  ```
* `{{skin_path}}`, `{{asset_v}}` and `{{csp_nonce}}` are added to the data of every template (a value
  of the data with the same name wins); inside a block they are root values too (`{{../skin_path}}`).
* Truth follows PHP: `0`, `"0"`, `""`, `null`, `false` and `[]` are false.
* Names `log`, `if`, `each`, `with`, `unless`, `lookup` are helpers of LightnCandy: do not use them
  as values.
* Compiled templates are kept in `cache/templates/<hash>.php` (hash of the minified source and of the
  compilation settings) and `cache/templates/<name>.v<version>.php` (minified source and renderer of a
  named template), served by OPcache. A template newer than its file is compiled again when OPcache
  checks timestamps; delete the folder (or use *Administration → Clear the template cache*, or
  `php install/build-cache.php`) after changing `View\Template`, `View\HtmlMinifier` or
  `View\TemplateRuntime`. Without a writable folder, templates are compiled on each request.

## Skin
The skin (images and `formate.css`) is the folder named by the constant `DEFAULT_SKINPATH`,
defined once in `Http\Kernel::defineConstants()` (`skins/epicblue/`); the installer uses the same
constant. To change the skin, copy the folder (same file names: `img/`, `pic/`, `images/`,
`planeten/`, `gebaeude/`, `formate.css`) and change that constant only. Never write `skins/<name>/`
elsewhere:

* **PHP**: `DEFAULT_SKINPATH . 'img/m.gif'`.
* **Templates**: `{{skin_path}}img/m.gif` (value added by `View\Template`, `{{../skin_path}}` inside a
  block, see [Templates](#templates)); installer templates,
  served from `install/`, write `../{{skin_path}}`.
* **Stylesheets of `css/`**: they cannot read the constant, so they set colours only. An image of
  the skin used by one of their classes goes in the `formate.css` of the skin, with a path relative
  to the skin (`url(img/bg1.gif)`); `formate.css` is loaded before them, so they must set
  `background-color` rather than the `background` shorthand, which would clear the image.
* **Tests**: build paths with `DEFAULT_SKINPATH` (defined by `tests/bootstrap.php`).

## Checking a change

Unit tests are in `tests/` (PHPUnit, installed by `composer install`); the release workflow runs
them before building the images. Before committing:

```
composer test                           # unit tests (vendor/bin/phpunit)
php -l path/to/File.php                 # syntax
php index.php page=admin/statbuilder    # points still consistent
```

and load the pages concerned while signed in, watching the PHP error log. Compare the points of a
few players before and after a rebuild when the change touches costs or combat.

## Repository

* Main branch: `main`. Every push to `main` publishes a release (incremented `VERSION`, Docker Hub
  images, tag, GitHub release): see [versions.md](versions.md#releases-and-docker-hub).
* Commit one subject per commit, with a message that says what changed and why.
* Licence: GPL-3.0-or-later (see `LICENCE`).
