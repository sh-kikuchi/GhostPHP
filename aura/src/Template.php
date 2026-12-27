<?php

namespace ghostphp\aura;

/**
 * Class Template
 *
 * Manages the rendering of template files with associated data.
 */
class Template {

    protected string $path;
    protected array $data;

    /**
     * Base directory that template files are resolved against.
     * Set by the consuming application (e.g. in bootstrap.php) since
     * templates are application content, not part of this framework.
     */
    private static string $basePath = 'templates';

    /**
     * Configure the base directory used to resolve template paths.
     *
     * @param string $path Absolute path to the application's templates directory.
     */
    public static function setBasePath(string $path): void {
        self::$basePath = rtrim($path, '/');
    }

    /**
     * Template constructor.
     *
     * @param string $path The path to the template file, e.g. 'post/form' (no extension).
     * @param array $data The data to be passed to the template.
     * @throws \InvalidArgumentException If the path is not a plain relative template name.
     */
    public function __construct(string $path, array $data) {
        // Only names like 'post/form': no '..', no absolute paths, no stream wrappers
        if (!preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $path)) {
            throw new \InvalidArgumentException('Invalid template name.');
        }

        $this->path  = $path;
        $this->data = !empty($data) ? $data : [];
    }

    /**
     * Render the template.
     *
     * Includes the template file and extracts the data for use within the template.
     * Keys that are not valid variable names, or that would replace an existing
     * variable such as $this, are skipped.
     *
     * @return void
     */
    public function render() {
        extract($this->data, EXTR_SKIP);

        include self::$basePath . '/' . $this->path . '.php';
    }
}