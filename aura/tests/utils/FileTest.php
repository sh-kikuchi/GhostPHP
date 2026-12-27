<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\utils\File;

class FileTest extends TestCase
{
    private array $env;
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        $this->env = $_ENV;
        $_ENV['ALLOWED_EXTENSIONS'] = 'gif,jpg,jpeg,png';
        unset($_ENV['UPLOAD_MAX_BYTES']);
    }

    protected function tearDown(): void
    {
        $_ENV = $this->env;
        foreach ($this->tmpFiles as $file) {
            @unlink($file);
        }
    }

    private function tmpFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ghost');
        file_put_contents($path, $content);
        $this->tmpFiles[] = $path;
        return $path;
    }

    private function png(): string
    {
        // A 1x1 transparent PNG
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    }

    public function test_accepts_a_real_png()
    {
        $this->assertNull((new File())->validate($this->tmpFile($this->png()), 'png'));
    }

    public function test_rejects_html_renamed_to_png()
    {
        $path = $this->tmpFile('<html><script>alert(1)</script></html>');

        $this->assertSame('Invalid file content', (new File())->validate($path, 'png'));
    }

    public function test_rejects_extensions_not_in_allowed_list()
    {
        $this->assertSame('Invalid file type', (new File())->validate($this->tmpFile($this->png()), 'php'));
    }

    public function test_rejects_allowed_extensions_without_a_known_content_type()
    {
        $_ENV['ALLOWED_EXTENSIONS'] = 'png,svg';

        $this->assertSame('Invalid file type', (new File())->validate($this->tmpFile('<svg/>'), 'svg'));
    }

    public function test_rejects_files_over_the_size_limit()
    {
        $_ENV['UPLOAD_MAX_BYTES'] = '10';

        $this->assertSame('File is too large', (new File())->validate($this->tmpFile($this->png()), 'png'));
    }
}
