<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\Template;

class TemplateTest extends TestCase
{
    public function test_accepts_plain_template_names()
    {
        $this->assertInstanceOf(Template::class, new Template('post/form', []));
        $this->assertInstanceOf(Template::class, new Template('errors/404', []));
    }

    public static function invalidNames(): array
    {
        return [
            'parent directory' => ['../.env'],
            'nested traversal' => ['post/../../config'],
            'absolute path'    => ['/etc/passwd'],
            'windows path'     => ['C:\\Windows\\win'],
            'stream wrapper'   => ['php://filter/resource=index'],
            'empty'            => [''],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidNames')]
    public function test_rejects_unsafe_template_names(string $name)
    {
        $this->expectException(\InvalidArgumentException::class);
        new Template($name, []);
    }
}
