<?php

use ghostphp\aura\Logger;
use PHPUnit\Framework\TestCase;

class LoggerTest extends TestCase {
    private string $dir;

    protected function setUp(): void {
        $this->dir = sys_get_temp_dir() . '/ghostphp_logger_' . uniqid();
    }

    protected function tearDown(): void {
        @unlink($this->dir . '/test.log');
        @rmdir($this->dir);
    }

    public function testWritesToGivenDirectory(): void {
        $logger = new Logger('test.log', $this->dir);
        $logger->info('hello');

        $this->assertFileExists($this->dir . '/test.log');
        $this->assertStringContainsString('[INFO] hello', file_get_contents($this->dir . '/test.log'));
    }
}
