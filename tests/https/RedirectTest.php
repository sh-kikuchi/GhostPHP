<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\https\Redirect;

class RedirectTest extends TestCase
{
    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $_SERVER['SCRIPT_NAME'] = '/ghostphp/index.php';
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
    }

    public function test_builds_paths_inside_the_application()
    {
        $this->assertSame('/ghostphp/post/create', Redirect::url('post/create'));
        $this->assertSame('/ghostphp/post/update?id=3', Redirect::url('/post/update?id=3'));
        $this->assertSame('/ghostphp/evil.example', Redirect::url('//evil.example'));
    }

    public static function unsafePaths(): array
    {
        return [
            'backslash'   => ['\\evil.example'],
            'scheme'      => ['https://evil.example'],
            'javascript'  => ['javascript:alert(1)'],
            'header line' => ["signin\r\nSet-Cookie: x=1"],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unsafePaths')]
    public function test_rejects_paths_that_leave_the_site(string $path)
    {
        $this->expectException(\InvalidArgumentException::class);
        Redirect::url($path);
    }
}
