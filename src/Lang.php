<?php

namespace ghostphp\aura;

/**
 * Class Lang
 *
 * Resolves the active locale from the APP_LOCALE environment variable
 * and returns locale-specific messages with :placeholder substitution.
 *
 * Messages are looked up in two catalogs and merged per key:
 *   1. the package defaults:  ghostphp\aura\lang\Messages<Locale>
 *   2. the application:       <catalog namespace>\Messages<Locale> (default: app\config)
 * The application's catalog wins, so an app only needs to list the keys it changes.
 *
 * A locale is available when either catalog exists for it, so adding French
 * still only needs one new file under config/:
 *
 *   config/messages_en.php -> app\config\MessagesEn
 *   config/messages_ja.php -> app\config\MessagesJa
 *   config/messages_fr.php -> app\config\MessagesFr (example: this class never needs to change)
 */
class Lang {
    public const DEFAULT_LOCALE = 'en';

    /** @var string Namespace of the package's default catalogs. */
    private const PACKAGE_NAMESPACE = __NAMESPACE__ . '\\lang\\';

    /** @var string Namespace of the application's catalogs. */
    private static string $appNamespace = 'app\\config\\';

    /**
     * Change the namespace the application's catalogs live in.
     *
     * @param string $namespace e.g. 'app\\config'.
     * @return void
     */
    public static function setCatalogNamespace(string $namespace): void {
        self::$appNamespace = rtrim($namespace, '\\') . '\\';
    }

    /**
     * Resolve the active locale from $_ENV['APP_LOCALE'].
     * Falls back to the default locale when unset, or when no catalog
     * exists for the requested locale.
     *
     * @return string
     */
    public static function locale(): string {
        $locale = $_ENV['APP_LOCALE'] ?? self::DEFAULT_LOCALE;

        return self::messages($locale) !== []
            ? $locale
            : self::DEFAULT_LOCALE;
    }

    /**
     * Get a validation message by catalog key, with :placeholder substitution.
     *
     * @param string $key Catalog key, e.g. 'REQUIRED'.
     * @param array<string, mixed> $replace Map of placeholder name => value, e.g. ['field' => 'email'].
     * @return string
     */
    public static function get(string $key, array $replace = []): string {
        $messages = self::messages(self::locale());
        $message = $messages[$key] ?? $key;

        foreach ($replace as $placeholder => $value) {
            $message = \str_replace(':' . $placeholder, (string)$value, $message);
        }

        return $message;
    }

    /**
     * Merge the package defaults and the application's catalog for a locale.
     * Keys from the application override the package defaults.
     *
     * @param string $locale
     * @return array<string, string> Empty when neither catalog exists.
     */
    private static function messages(string $locale): array {
        $messages = [];

        foreach ([self::PACKAGE_NAMESPACE, self::$appNamespace] as $namespace) {
            $className = self::catalogClass($namespace, $locale);
            if ($className !== null) {
                $messages = \array_merge($messages, $className::VALIDATOR);
            }
        }

        return $messages;
    }

    /**
     * Resolve the catalog class name for a namespace and locale,
     * e.g. ('app\\config\\', 'en') -> app\config\MessagesEn.
     *
     * @param string $namespace Namespace with a trailing backslash.
     * @param string $locale
     * @return string|null Null when the class does not exist.
     */
    private static function catalogClass(string $namespace, string $locale): ?string {
        $studly = \str_replace('_', '', \ucwords($locale, '_'));
        $className = $namespace . 'Messages' . $studly;

        return (\class_exists($className) && \defined($className . '::VALIDATOR'))
            ? $className
            : null;
    }
}
