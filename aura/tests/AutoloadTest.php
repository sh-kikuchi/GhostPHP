<?php

use PHPUnit\Framework\TestCase;

/**
 * aura/autoload.php must work on its own, without Composer.
 *
 * Composer's autoloader is already active inside PHPUnit, so the check runs
 * in a separate PHP process that loads only aura/autoload.php.
 */
class AutoloadTest extends TestCase
{
    public function test_autoload_php_loads_classes_and_helpers_without_composer()
    {
        $autoload = dirname(__DIR__) . '/autoload.php';

        $code = 'require ' . var_export($autoload, true) . ';'
            . 'echo class_exists(\'ghostphp\\\\aura\\\\database\\\\QueryBuilder\') ? "class:ok " : "class:missing ";'
            . 'echo function_exists("h") && function_exists("csrf_token") && function_exists("route") ? "helpers:ok " : "helpers:missing ";'
            . 'echo class_exists(\'Composer\\\\Autoload\\\\ClassLoader\', false) ? "composer:loaded" : "composer:none";';

        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code));

        $this->assertSame('class:ok helpers:ok composer:none', trim((string)$output));
    }

    public function test_autoload_php_ignores_classes_outside_aura()
    {
        $autoload = dirname(__DIR__) . '/autoload.php';

        $code = 'require ' . var_export($autoload, true) . ';'
            . 'echo class_exists(\'ghostphp\\\\aura\\\\NoSuchClass\') ? "found" : "missing";'
            . 'echo class_exists(\'app\\\\controllers\\\\UserController\') ? " app:found" : " app:missing";';

        $output = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code));

        $this->assertSame('missing app:missing', trim((string)$output));
    }
}
