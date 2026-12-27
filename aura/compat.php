<?php

/**
 * Compatibility layer: lets code written for `app\aura\*` (GhostPHP v4.7 and
 * earlier) keep working with the `ghostphp\aura\*` package.
 *
 * Opt-in: require this file from bootstrap.php, after the autoloader, only
 * while the app still uses `use app\aura\...`. It will be removed in v5.0.
 *
 *   require_once __DIR__ . '/vendor/autoload.php';
 *   require_once __DIR__ . '/vendor/ghostphp/aura/compat.php';
 *
 * Aliases are created eagerly. A lazy autoloader is not enough, because
 * `instanceof` and parameter type checks never trigger autoloading: an object
 * of ghostphp\aura\X would fail a check against an alias that does not exist yet.
 *
 * When a class is added to or removed from src/, update the list below
 * (CompatTest fails until it matches).
 */

(static function (): void {
    $classes = [
        'App', 'AutoloadManager', 'Controller', 'Lang', 'Logger', 'Path',
        'Repository', 'Service', 'Template',
        'database\DataBaseConnect', 'database\QueryBuilder',
        'https\HttpRequest', 'https\Redirect', 'https\Request',
        'https\Response', 'https\Validator',
        'lang\MessagesEn', 'lang\MessagesJa',
        'routes\Router',
        'utils\File', 'utils\Mail', 'utils\Session', 'utils\Validator',
        'utils\commands\ExportCSV', 'utils\commands\ImportCSV',
        'utils\commands\Migrate', 'utils\commands\Seed',
    ];

    foreach ($classes as $class) {
        $legacy = 'app\\aura\\' . $class;
        $target = 'ghostphp\\aura\\' . $class;

        // Skip if the legacy name is already taken (e.g. an old aura/ copy is still loaded)
        if (class_exists($legacy, false)) {
            continue;
        }

        class_alias($target, $legacy);
    }
})();
