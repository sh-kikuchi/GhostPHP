<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\https\HttpRequest;

class HttpRequestTest extends TestCase
{
    private array $server;
    private array $get;
    private array $post;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $this->get = $_GET;
        $this->post = $_POST;
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_GET = $this->get;
        $_POST = $this->post;
    }

    public function test_get_method_returns_lowercase_method()
    {
        $_SERVER['REQUEST_METHOD'] = 'PUT';

        $this->assertSame('put', (new HttpRequest())->getMethod());
    }

    public function test_post_with_method_field_is_overridden()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_method' => 'DELETE'];

        $this->assertSame('delete', (new HttpRequest())->getMethod());
    }

    public function test_unknown_method_field_is_ignored()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_method' => 'GET'];

        $this->assertSame('post', (new HttpRequest())->getMethod());
    }

    public function test_method_field_is_ignored_for_get()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_POST = ['_method' => 'DELETE'];

        $this->assertSame('get', (new HttpRequest())->getMethod());
    }

    public function test_body_excludes_query_string()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        unset($_SERVER['CONTENT_TYPE']);
        $_GET = ['csrf_token' => 'from-url'];
        $_POST = ['title' => 'hello'];

        $body = (new HttpRequest())->body();

        $this->assertSame(['title' => 'hello'], $body);
        $this->assertArrayNotHasKey('csrf_token', $body);
    }

    public static function pathProvider(): array
    {
        return [
            'subdirectory'            => ['/ghostphp/index.php', '/ghostphp/post/create', 'post/create'],
            'subdirectory with query' => ['/ghostphp/index.php', '/ghostphp/post/update?id=3', 'post/update'],
            'subdirectory top'        => ['/ghostphp/index.php', '/ghostphp/', ''],
            'root'                    => ['/index.php', '/post/create', 'post/create'],
            'root with query'         => ['/index.php', '/post/update?id=3', 'post/update'],
            'root top'                => ['/index.php', '/', ''],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pathProvider')]
    public function test_get_path(string $script, string $uri, string $expected)
    {
        $_SERVER['SCRIPT_NAME'] = $script;
        $_SERVER['REQUEST_URI'] = $uri;

        $this->assertSame($expected, (new HttpRequest())->getPath());
    }

    public function test_route_has_a_single_leading_slash_at_root()
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $this->assertSame('/signin', route('signin'));

        $_SERVER['SCRIPT_NAME'] = '/ghostphp/index.php';
        $this->assertSame('/ghostphp/signin', route('signin'));
    }
}
