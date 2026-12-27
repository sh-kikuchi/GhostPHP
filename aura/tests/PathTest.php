<?php

use ghostphp\aura\Path;
use PHPUnit\Framework\TestCase;

class PathTest extends TestCase {
    protected function tearDown(): void {
        // Restore the project root set by bootstrap.php
        Path::setBasePath(dirname(__DIR__, 2));
    }

    public function testBuildsPathsFromBasePath(): void {
        Path::setBasePath('C:\\project\\');

        $this->assertSame('C:/project', Path::base());
        $this->assertSame('C:/project/logs', Path::logs());
        $this->assertSame('C:/project/storage/csv/users.csv', Path::storage('csv/users.csv'));
        $this->assertSame('C:/project/migrations/seed', Path::migrations('seed'));
    }

    public function testIgnoresLeadingSlashOfRelativePath(): void {
        Path::setBasePath('/var/www/app/');

        $this->assertSame('/var/www/app/storage/csv', Path::base('/storage/csv'));
        $this->assertSame('/var/www/app/storage/csv', Path::storage('/csv'));
    }

    public function testBootstrapSetsProjectRoot(): void {
        $root = str_replace('\\', '/', dirname(__DIR__, 2));

        $this->assertSame($root . '/logs', Path::logs());
    }
}
