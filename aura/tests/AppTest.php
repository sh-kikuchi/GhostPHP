<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\App;

class AppTest extends TestCase
{
    private array $defaults;

    protected function setUp(): void
    {
        $this->defaults = App::securityHeaders();
    }

    protected function tearDown(): void
    {
        App::setSecurityHeaders($this->defaults);
    }

    public function test_default_security_headers()
    {
        $headers = App::securityHeaders();

        $this->assertSame('SAMEORIGIN', $headers['X-Frame-Options']);
        $this->assertSame('nosniff', $headers['X-Content-Type-Options']);
        $this->assertSame('strict-origin-when-cross-origin', $headers['Referrer-Policy']);
        $this->assertSame("frame-ancestors 'self'", $headers['Content-Security-Policy']);
    }

    public function test_security_headers_can_be_replaced_or_disabled()
    {
        App::setSecurityHeaders(['X-Frame-Options' => 'DENY']);
        $this->assertSame(['X-Frame-Options' => 'DENY'], App::securityHeaders());

        App::setSecurityHeaders([]);
        $this->assertSame([], App::securityHeaders());
    }
}
