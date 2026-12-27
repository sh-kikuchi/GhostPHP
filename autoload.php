<?php

/**
 * Autoloader for using aura without Composer.
 *
 * With Composer, do not include this file: composer.json already maps
 * ghostphp\aura\ to src/ and loads the helper functions.
 *
 * Without Composer, copy the aura folder into the application and include
 * this file once, before anything uses aura:
 *
 *   require __DIR__ . '/aura/autoload.php';
 *
 * Mail needs PHPMailer (phpmailer/phpmailer), which this file does not load.
 * Load it yourself if you use ghostphp\aura\utils\Mail.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'ghostphp\\aura\\';

    // Only handle aura's own classes; leave the rest to other autoloaders
    if (strncmp($class, $prefix, \strlen($prefix)) !== 0) {
        return;
    }

    // e.g. ghostphp\aura\https\Redirect -> src/https/Redirect.php
    $relative = str_replace('\\', '/', substr($class, \strlen($prefix)));
    $file = __DIR__ . '/src/' . $relative . '.php';

    if (is_file($file)) {
        require $file;
    }
});

// The same helper functions that composer.json lists under "files"
foreach (['csrf', 'date', 'htmlspecialchars', 'pagination', 'route'] as $helper) {
    require_once __DIR__ . '/src/utils/functions/' . $helper . '.php';
}
