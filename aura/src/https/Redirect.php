<?php

namespace ghostphp\aura\https;

/**
 * Class Redirect
 *
 * Provides methods for handling HTTP redirects.
 */
class Redirect
{
    /**
     * Base directory that error templates are resolved against.
     * Set by the consuming application (e.g. in bootstrap.php) since
     * templates are application content, not part of this framework.
     */
    private static string $errorTemplatesBasePath = 'templates/errors';

    /**
     * Configure the base directory used to resolve error template paths.
     *
     * @param string $path Absolute path to the application's error templates directory.
     */
    public static function setErrorTemplatesBasePath(string $path): void {
        self::$errorTemplatesBasePath = rtrim($path, '/');
    }

    /**
     * Redirect to a specified URL.
     *
     * @param string $path The path to redirect to.
     * @param int $statusCode The HTTP status code for the redirect (optional, default is 302).
     * @return void
     * @throws \InvalidArgumentException If the path could send the browser to another site.
     */
    public static function to(string $path, int $statusCode = 302): void  {
        header('Location: ' . self::url($path), true, $statusCode);
    }

    /**
     * Build the redirect URL for a path inside this application.
     *
     * Backslashes ('/\evil.example' is read as '//evil.example'), control characters
     * and schemes ('https:', 'javascript:') are refused, so the result always stays on this site.
     *
     * e.g. url('post/create') -> '/ghostphp/post/create'
     *
     * @param string $path A path inside the application.
     * @return string
     * @throws \InvalidArgumentException If the path could send the browser to another site.
     */
    public static function url(string $path): string {
        if (preg_match('/[\\\\\x00-\x1F\x7F]|^\s*[A-Za-z][A-Za-z0-9+.-]*:/', $path)) {
            throw new \InvalidArgumentException('Invalid redirect path.');
        }

        return HttpRequest::basePath() . '/' . ltrim($path, '/');
    }

    /**
     * Redirect to the error page.
     *
     * @param int $statusCode The HTTP status code for the error (optional, default is 404).
     * @return void
     */
    public static function error(int $statusCode = 404)
    {
        http_response_code($statusCode);
        if ($statusCode == 500) {
            include(self::$errorTemplatesBasePath . '/500.php');
        } else {
            include(self::$errorTemplatesBasePath . '/404.php');
        }
        exit();
    }
}
