<?php

use PHPUnit\Framework\TestCase;

/**
 * aura/autoload.php must work on its own, without Composer.
 *
 * Composer's autoloader is already active inside PHPUnit, so each check runs
 * in a separate PHP process that loads only aura/autoload.php.
 */
class AutoloadTest extends TestCase
{
    public function test_autoload_php_loads_classes_and_helpers_without_composer()
    {
        $output = $this->runWithAutoloadOnly(<<<'PHP'
            echo class_exists('ghostphp\aura\database\QueryBuilder') ? 'class:ok ' : 'class:missing ';
            echo function_exists('h') && function_exists('csrf_token') && function_exists('route') ? 'helpers:ok ' : 'helpers:missing ';
            echo class_exists('Composer\Autoload\ClassLoader', false) ? 'composer:loaded' : 'composer:none';
            PHP);

        $this->assertSame('class:ok helpers:ok composer:none', $output);
    }

    public function test_autoload_php_ignores_classes_outside_aura()
    {
        $output = $this->runWithAutoloadOnly(<<<'PHP'
            echo class_exists('ghostphp\aura\NoSuchClass') ? 'found' : 'missing';
            echo class_exists('app\controllers\UserController') ? ' app:found' : ' app:missing';
            PHP);

        $this->assertSame('missing app:missing', $output);
    }

    /**
     * Run PHP code in a new process after requiring only aura/autoload.php.
     *
     * The code goes into a temporary file rather than `php -r`, because
     * escapeshellarg() on Windows replaces double quotes with spaces.
     */
    private function runWithAutoloadOnly(string $code): string
    {
        $autoload = dirname(__DIR__) . '/autoload.php';
        $script = tempnam(sys_get_temp_dir(), 'aura_autoload_');
        file_put_contents($script, '<?php require ' . var_export($autoload, true) . ";\n" . $code . "\n");

        try {
            $output = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script));
        } finally {
            unlink($script);
        }

        return trim((string)$output);
    }
}
