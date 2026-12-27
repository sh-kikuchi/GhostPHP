<?php

use ghostphp\aura\AutoloadManager;
use ghostphp\aura\Path;
use ghostphp\aura\Template;
use ghostphp\aura\https\Redirect;

/**
 * Application Bootstrap
 *
 * Initializes the application environment and core infrastructure.
 *
 * Responsibilities:
 * - Tell aura where the project root is (Path)
 * - Initialize and configure the autoloader
 * - Load environment variables from the .env file
 * - Register application directories for autoloading
 * - Configure the template directories used by Template and Redirect
 *
 * Execution Flow:
 * 1. Set the project root for aura (logs, storage and migrations are resolved from it)
 * 2. Instantiate the AutoloadManager
 * 3. Load environment variables from .env
 * 4. Register directories (interfaces, config) for autoloading
 * 5. Activate the autoloader
 * 6. Set the template base paths (absolute, so rendering does not depend on the working directory)
 *
 * Notes:
 * - aura is the ghostphp/aura package; Composer loads its classes and helper
 *   functions (h, route, csrf_token, paginate, date helpers)
 * - The .env file must be located at the project root
 * - Directories should be registered using absolute paths
 * - This file is intended to run at application startup
 */

// Tell aura where the project root is (must run before Logger / File / commands are used)
Path::setBasePath(__DIR__);

// Initialize autoloader
$autoloader = new AutoloadManager();

// Load environment variables (.env)
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Register directories for autoloading
$autoloader->registerDir(__DIR__ . '/interfaces/repositories');
$autoloader->registerDir(__DIR__ . '/config');

// Activate autoloader
$autoloader->autoload();

// Configure template directories
Template::setBasePath(__DIR__ . '/templates');
Redirect::setErrorTemplatesBasePath(__DIR__ . '/templates/errors');