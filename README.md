# PHP MVC

[![CI](https://github.com/Mke5/php-mvc/actions/workflows/ci.yml/badge.svg)](https://github.com/Mke5/php-mvc/actions/workflows/ci.yml)

A small, readable MVC framework for PHP 8.2+. Routing, a prepared-statement model
layer, hardened sessions with CSRF protection, a migration runner and scaffolding
live in about 1,400 lines of framework code you can read in one sitting.

It is built for learning: every part of the request lifecycle is visible, nothing
is hidden behind magic.

## Requirements

- PHP 8.2 or newer with `pdo`, `mbstring` and `fileinfo`
- MySQL 5.7+ / MariaDB 10.2+, **or** SQLite 3 for local development
- Apache (with `mod_rewrite`) or Nginx; the PHP built-in server is enough for local work

## Quick start

```bash
git clone https://github.com/Mke5/php-mvc.git
cd php-mvc

cp app/core/config.example.php app/core/config.php
composer install          # optional: PHPUnit and the composer autoloader

# Create the schema and a demo account
php sh db:create
php sh db:migrate
php sh db:seed

# Serve it (the router script handles pretty URLs)
composer serve           # php -S localhost:8000 -t public public/router.php
```

Open <http://localhost:8000>, then sign in with `demo@example.com` / `password123`.

### Using SQLite instead of MySQL

Any environment variable in the configuration is read with `getenv()`, so you can
run the whole thing without a database server:

```bash
DB_DRIVER=sqlite DB_NAME=database/dev.sqlite php sh db:migrate
DB_DRIVER=sqlite DB_NAME=database/dev.sqlite APP_URL=http://localhost:8000 \
  php -S localhost:8000 -t public public/router.php
```

The bundled users migration and the migration generator both emit SQLite DDL when
`DB_DRIVER=sqlite`, so migrations run unchanged.

## Configuration

`app/core/config.php` is git-ignored; copy it from `config.example.php`. Every value
can also be supplied as an environment variable:

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_ENV` | `local` | Environment name |
| `APP_DEBUG` | true when `APP_ENV=local` | Show errors and stack traces |
| `APP_NAME` | `PHP MVC` | Used in views and page titles |
| `APP_URL` | derived from the request | Public base URL, no trailing slash |
| `DB_DRIVER` | `mysql` | `mysql` or `sqlite` |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | MySQL connection |
| `DB_NAME` | `mvc` | Schema name, or the file path for SQLite |
| `DB_USER` / `DB_PASS` | `root` / empty | MySQL credentials |

`BASE_PATH`, `APP_PATH`, `PUBLIC_PATH`, `UPLOAD_PATH`, `ROOT_URL` and `ASSETS` are
defined by the config and are available everywhere.

## Project structure

```
app/
├── controllers/     Request handlers (Controller\*)
├── core/            Framework: App, Controller, Model, Database, Session, Request, Pager
├── migrations/      Schema changes, one class per file
├── models/          Data access (App\Models\*)
├── seeders/         Sample data
├── sh/              The Sh CLI
└── views/           Templates: pages, layouts/, partials/
public/              The only directory that should be web-accessible
├── index.php        Front controller
├── router.php       Router for PHP's built-in server
├── assets/          CSS and images
└── uploads/         User uploads (writable, git-ignored)
sh                   CLI entry point
tests/               PHPUnit tests
```

## Routing

The URL is mapped to `Controller\<Name>::<method>()`:

| URL | Handler |
| --- | --- |
| `/` | `Home::index()` |
| `/about` | `About::index()` |
| `/signin/authenticate` | `Signin::authenticate()` |
| `/blog/show/12` | `Blog::show('12')` |

- Segment one becomes the controller (`user-profile` → `UserProfile`).
- Segment two becomes the method; it is matched case-insensitively and must be public.
- Remaining segments are passed as arguments.
- An unknown controller or method renders `404.view.php` with HTTP status 404.

## Controllers, views and models

```php
namespace Controller;

class Posts extends Controller
{
    public function index(): void
    {
        $posts = $this->loadModel('Post');

        $this->view('posts/index', [
            'title' => 'Posts',
            'posts' => $posts->findAll(),
        ]);
    }
}
```

`$this->view($name, $data, $layout)` renders `app/views/{$name}.view.php` inside
`app/views/layouts/main.view.php` (`$content` holds the page). Pass `null` as the
third argument to render the view on its own. All values are escaped explicitly in
the views with `esc()`.

Helpers available in views: `url()`, `assets()`, `esc()`, `old_value()`,
`old_checked()`, `old_select()`, `csrf_field()`, `flash()`, `get_date()`,
`get_image()`, `url_segment()`.

### Models

A model is a class that uses the `Model` trait (which brings the PDO `Database`
trait with it) and declares its table:

```php
namespace App\Models;

class Post
{
    use Model;

    protected string $table = 'posts';
    protected array $allowedColumns = ['title', 'body', 'user_id'];
}
```

Out of the box: `findAll()`, `where()`, `first()`, `firstOrNull()`, `search()`,
`insert()`, `update()`, `delete()`, `count()`, plus the chainable `limit()`,
`offset()` and `orderBy()`. Every value is bound with a prepared statement, and
identifiers are validated and quoted; writes are limited to `$allowedColumns`.

`Database` also exposes `connect()`, `read()`, `readOne()`, `write()`,
`lastInsertId()` and `transaction(callable)`.

## CLI

```bash
php sh help
```

| Command | What it does |
| --- | --- |
| `db:create` | Create the database and the `migrations` table |
| `db:drop` | Drop the database (asks for confirmation) |
| `db:migrate` | Run pending migrations |
| `db:seed` | Run every seeder in `app/seeders` |
| `migrate:status` | List migrations and whether they ran |
| `migrate:rollback` | Roll back the most recent migration |
| `migrate:reset` | Roll back every migration |
| `migrate:refresh` | Reset, then migrate |
| `make:controller Name` | Create a controller |
| `make:model Name` | Create a model |
| `make:migration table col:type ...` | Create a migration |

### Migrations

```bash
php sh make:migration posts title:string body:text user_id:integer:users
php sh make:migration alter:posts published:boolean
```

Column types: `string`, `text`, `integer`, `boolean`, `datetime`, `float`,
`double`, `enum`. Append `unique` or `index` as options:
`email:string:unique`. Enum values are separated with semicolons:
`status:enum:draft;published` (quote the argument in your shell).

Each migration is a class with `up()` and `down()` returning SQL:

```php
namespace App\Migrations;

class CreateUsersTable
{
    public function up(): string { /* ... */ }
    public function down(): string { return 'DROP TABLE IF EXISTS users;'; }
}
```

Files run in filename order, every run is recorded in the `migrations` table, and a
failing migration stops the run with a non-zero exit code. Generated migrations
target the configured driver (MySQL or SQLite).

## Security

- Passwords hashed with `password_hash()` and rehashed on login when needed.
- Sessions use `HttpOnly`, `SameSite=Lax` cookies, strict mode, and are regenerated
  on login; logout clears the session and its cookie.
- CSRF tokens are per-session, compared with `hash_equals()`, and required on every
  state-changing form (`csrf_field()`).
- Uploads are limited to 2 MB and accepted only when `finfo` detects a real
  JPEG/PNG/WebP/GIF; files are stored outside the document root's script paths with
  random names.
- All SQL is prepared. `debug` output is only shown when `DEBUG` is on.
- `public/` is the only web-exposed directory. Set `APP_DEBUG=0` in production.

## Tests

```bash
composer test        # or: ./vendor/bin/phpunit
```

The suite runs against an in-memory SQLite database and covers the model layer,
session/CSRF handling and the helper functions (22 tests).

## Known limitations

This is an educational framework, not a competitor to Laravel:

- No router middleware, route groups or named routes.
- No relationships or query builder joins in the model layer.
- One database connection per request; no connection pooling.
- Views are plain PHP includes; there is no template compiler.
- File uploads are handled locally, with no storage abstraction.
