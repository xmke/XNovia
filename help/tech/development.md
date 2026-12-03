# Development

## Local environment

```
composer install
composer serve             # php -S 127.0.0.1:8000 -t .
```

Then run the installer at `http://127.0.0.1:8000/install/`. XAMPP works too (project in
`htdocs/xnovia`, browse `http://localhost/xnovia/`).

Useful for testing:

* *Administration → Random players* fills the universe with generated accounts;
* *Administration → Add resources* / *Add moon*;
* set `game_speed` and `fleet_speed` high (for example 250000) to finish queues and flights quickly;
* `debug = 1` in the settings shows the number of SQL queries of each page to administrators.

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
4. Add the texts to `language/en/example.mo`, `language/fr/example.mo` and `language/it/example.mo`.
   Every language must define the same keys.
5. Link to it with `index.php?page=example` (`Http\Kernel::url('example', [...])` builds the URL).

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
* **Output**: Mustache `{{value}}` escapes; use `{{{value}}}` only for HTML built by the code from
  escaped parts. In PHP, escape with `View\Html::escape()`; player text with formatting goes
  through `View\UserText`.
* **Forms**: every POST is checked against the session CSRF token. `Page::display()` adds the token
  to the forms it renders; forms built in JavaScript read it from `data-token`. A GET link that
  changes state must carry `Csrf::query()` and the controller must call `Csrf::requireToken()`.
* **Shell**: the application does not run external commands; keep it that way.
* **Game data**: change prices, production, requirements or combat values in `includes/data/*.php`,
  not in the controllers. A new element needs an identifier, a database column (installer and
  migration), entries in the data files, texts in `tech.mo` and `infos.mo` in every language and
  images in `skins/*/gebaeude/`.
* **Database changes**: write a migration in `src/Install/Migration` and register it in
  `Install\Migrator::all()` ([versions.md](versions.md#writing-a-migration)). New installations
  run every migration, so `includes/databaseinfos.php` stays as it is.
* **Points**: anything that creates or destroys buildings, research, ships or defenses must update
  the points with `Game\Score\ScoreChange` so that they stay equal to a full rebuild.
* **Scripts**: plain JavaScript in `scripts/`, no global dependency; reference them in templates with
  `{{asset_v}}` so browsers fetch new versions.

## Skin
The skin (images and `formate.css`) is the folder named by the constant `DEFAULT_SKINPATH`,
defined once in `Http\Kernel::defineConstants()` (`skins/epicblue/`); the installer uses the same
constant. To change the skin, copy the folder (same file names: `img/`, `pic/`, `images/`,
`planeten/`, `gebaeude/`, `formate.css`) and change that constant only. Never write `skins/<name>/`
elsewhere:

* **PHP**: `DEFAULT_SKINPATH . 'img/m.gif'`.
* **Templates**: `{{skin_path}}img/m.gif` (Mustache helper of `View\Template`); installer templates,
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
