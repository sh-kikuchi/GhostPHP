<?php

use PHPUnit\Framework\TestCase;

// ghostphp itself never loads compat.php; only this test does
require_once dirname(__DIR__) . '/compat.php';

class CompatTest extends TestCase
{
    public function test_legacy_name_is_the_same_class()
    {
        // Logger takes a directory, so the test does not write into logs/
        $logger = new \ghostphp\aura\Logger('compat_test.log', sys_get_temp_dir());

        // Would fail with a lazy autoloader when the legacy name was never loaded
        $this->assertInstanceOf(\app\aura\Logger::class, $logger);
        $this->assertSame(\ghostphp\aura\https\Validator::class, get_class(new \app\aura\https\Validator()));
    }

    public function test_legacy_name_passes_a_type_check()
    {
        $takesLegacy = static fn (\app\aura\database\QueryBuilder $builder): string => get_class($builder);

        $pdo = $this->createMock(\PDO::class);
        $builder = new \ghostphp\aura\database\QueryBuilder($pdo, 'users');

        $this->assertSame(\ghostphp\aura\database\QueryBuilder::class, $takesLegacy($builder));
    }

    public function test_every_class_in_src_has_a_legacy_alias()
    {
        $src = dirname(__DIR__) . '/src';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS));

        $missing = [];
        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            // Helper functions are not classes
            if ($file->getExtension() !== 'php' || str_contains($path, '/utils/functions/')) {
                continue;
            }

            // e.g. .../src/https/Redirect.php -> https\Redirect
            $relative = str_replace('/', '\\', substr($path, \strlen(str_replace('\\', '/', $src)) + 1, -4));

            if (!class_exists('app\\aura\\' . $relative, false)) {
                $missing[] = $relative;
            }
        }

        $this->assertSame([], $missing, 'Add these classes to the list in aura/compat.php');
    }
}
