<?php

namespace ghostphp\aura;

/**
 * Class Path
 *
 * Holds the project root and builds absolute paths from it, so that
 * classes inside vendor/ never assume where the application lives.
 *
 * Call Path::setBasePath(__DIR__) once from the application's bootstrap.php.
 *
 * Example (project root: C:\Apache24\htdocs\ghostphp):
 *   Path::setBasePath(__DIR__);
 *   Path::base();                     // C:/Apache24/htdocs/ghostphp
 *   Path::logs();                     // C:/Apache24/htdocs/ghostphp/logs
 *   Path::storage('csv/users.csv');   // C:/Apache24/htdocs/ghostphp/storage/csv/users.csv
 *   Path::migrations('seed');         // C:/Apache24/htdocs/ghostphp/migrations/seed
 */
final class Path {
    /** @var string|null Project root without a trailing slash. */
    private static ?string $basePath = null;

    /**
     * Set the project root.
     *
     * Backslashes become forward slashes and the trailing slash is dropped:
     *   Path::setBasePath('C:\Apache24\htdocs\ghostphp\');  // stored as C:/Apache24/htdocs/ghostphp
     *
     * @param string $path Absolute path to the project root.
     * @return void
     */
    public static function setBasePath(string $path): void {
        self::$basePath = self::normalize($path);
    }

    /**
     * Build an absolute path under the project root.
     *
     * If setBasePath() was called, that path (the __DIR__ passed from bootstrap.php)
     * is used; otherwise it falls back to getcwd(), the current working directory,
     * which matches how the old relative paths were resolved.
     *
     * Examples (base path: C:/Apache24/htdocs/ghostphp):
     *   Path::base();               // C:/Apache24/htdocs/ghostphp
     *   Path::base('logs');         // C:/Apache24/htdocs/ghostphp/logs
     *   Path::base('/storage/csv'); // C:/Apache24/htdocs/ghostphp/storage/csv (leading slash is ignored)
     *
     * Fallback when setBasePath() was never called:
     *   cd C:\Apache24\htdocs\ghostphp && php ghost migrate  // getcwd() = project root, works
     *   cd C:\ && php C:\Apache24\htdocs\ghostphp\ghost ...  // getcwd() = C:\, resolves to C:/logs
     *
     * @param string $relative Path relative to the project root, e.g. 'storage/csv'.
     * @return string
     */
    public static function base(string $relative = ''): string {
        $base = self::$basePath ?? self::normalize((string)getcwd());

        return $relative === '' ? $base : $base . '/' . ltrim($relative, '/');
    }

    /**
     * Absolute path under the logs directory.
     *
     *   Path::logs();                     // C:/Apache24/htdocs/ghostphp/logs
     *   Path::logs('log_2026-12-23.log'); // C:/Apache24/htdocs/ghostphp/logs/log_2026-12-23.log
     */
    public static function logs(string $relative = ''): string {
        return self::base(self::join('logs', $relative));
    }

    /**
     * Absolute path under the storage directory.
     *
     *   Path::storage();                // C:/Apache24/htdocs/ghostphp/storage
     *   Path::storage('csv/users.csv'); // C:/Apache24/htdocs/ghostphp/storage/csv/users.csv
     */
    public static function storage(string $relative = ''): string {
        return self::base(self::join('storage', $relative));
    }

    /**
     * Absolute path under the migrations directory.
     *
     *   Path::migrations('migrate'); // C:/Apache24/htdocs/ghostphp/migrations/migrate
     *   Path::migrations('seed');    // C:/Apache24/htdocs/ghostphp/migrations/seed
     */
    public static function migrations(string $relative = ''): string {
        return self::base(self::join('migrations', $relative));
    }

    /**
     * Use forward slashes and drop the trailing slash.
     *
     *   normalize('C:\Apache24\htdocs\ghostphp\'); // C:/Apache24/htdocs/ghostphp
     *   normalize('/var/www/app/');               // /var/www/app
     */
    private static function normalize(string $path): string {
        return rtrim(str_replace('\\', '/', $path), '/');
    }

    /**
     * Join a directory and an optional relative path.
     *
     *   join('storage', '');        // storage
     *   join('storage', 'csv');     // storage/csv
     *   join('storage', '/csv');    // storage/csv (leading slash is ignored)
     */
    private static function join(string $dir, string $relative): string {
        return $relative === '' ? $dir : $dir . '/' . ltrim($relative, '/');
    }
}
