<?php

namespace ghostphp\aura;

use ghostphp\aura\https\HttpRequest;
use ghostphp\aura\routes\Router;

/**
 * Class App
 *
 * Main application class that initializes the request and router, and runs the application.
 */
class App {
    public Router  $router;
    public HttpRequest $request;

    /**
     * Security headers sent with every response.
     *
     * - X-Frame-Options / frame-ancestors: other sites cannot frame the pages (clickjacking)
     * - X-Content-Type-Options: browsers do not guess a different content type (MIME sniffing)
     * - Referrer-Policy: full URLs are not leaked to other sites
     *
     * The CSP is limited to frame-ancestors so that existing inline scripts keep working.
     *
     * @var array<string, string>
     */
    private static array $securityHeaders = [
        'X-Frame-Options'         => 'SAMEORIGIN',
        'X-Content-Type-Options'  => 'nosniff',
        'Referrer-Policy'         => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "frame-ancestors 'self'",
    ];

    /**
     * App constructor.
     *
     * Initializes the HttpRequest and Router instances.
     */
    public function __construct()
    {
        $this->request = new HttpRequest();
        $this->router  = new Router($this->request);
    }

    /**
     * Replace the security headers sent by run(). Pass [] to send none.
     *
     * e.g. App::setSecurityHeaders([...App::securityHeaders(), 'Content-Security-Policy' => "default-src 'self'"]);
     *
     * @param array<string, string> $headers Header name => value.
     * @return void
     */
    public static function setSecurityHeaders(array $headers): void {
        self::$securityHeaders = $headers;
    }

    /**
     * The security headers run() will send.
     *
     * @return array<string, string>
     */
    public static function securityHeaders(): array {
        return self::$securityHeaders;
    }

    /**
     * Runs the application by resolving the current request.
     *
     * @return void
     */
    public function run()
    {
        $this->sendSecurityHeaders();
        $this->router->resolve();
    }

    /**
     * Send the configured security headers, unless output has already started.
     *
     * @return void
     */
    private function sendSecurityHeaders(): void {
        if (headers_sent()) {
            return;
        }

        foreach (self::$securityHeaders as $name => $value) {
            header("{$name}: {$value}");
        }
    }
}
