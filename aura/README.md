# ghostphp/aura

The core of GhostPHP, a lightweight PHP framework: routing, requests and validation, controllers, services, repositories with a query builder, templates, sessions, mail, file uploads, logging and CLI commands.

Requires PHP 8.4 or later with the `fileinfo`, `mbstring` and `pdo` extensions.

## Install

### With Composer

```bash
composer require ghostphp/aura
```

### Without Composer

Copy this folder into your application as `aura/`, then load the autoloader once:

```php
require __DIR__ . '/aura/autoload.php';
```

`ghostphp\aura\utils\Mail` uses PHPMailer. Without Composer, load PHPMailer yourself if you send mail.

## Setup

Tell aura where your project root is, so that logs, uploads and migrations go to your project:

```php
use ghostphp\aura\Path;

Path::setBasePath(__DIR__);
```

## Upgrading from `app\aura`

Applications written for the old `app\aura` namespace keep working if they load the compatibility layer once:

```php
require __DIR__ . '/vendor/ghostphp/aura/compat.php';
```

Rewrite `use app\aura\...` to `use ghostphp\aura\...` before v5.0, which removes the compatibility layer.

## Documentation

See https://github.com/sh-kikuchi/GhostPHP for a full application and its documentation.

## License

MIT
