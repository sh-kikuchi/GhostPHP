<?php

namespace ghostphp\aura\utils;

use ghostphp\aura\Path;

class File {
    /**
     * Default upload size limit when UPLOAD_MAX_BYTES is not set (2 MiB).
     */
    private const DEFAULT_MAX_BYTES = 2 * 1024 * 1024;

    /**
     * Content types accepted for each extension, as detected by finfo.
     * To allow another extension, add it to ALLOWED_EXTENSIONS and here.
     */
    private const MIME_TYPES = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
        'txt'  => ['text/plain'],
        'csv'  => ['text/csv', 'text/plain'],
    ];

    /**
     * Handles file upload processing.
     *
     * @since 1.1.0
     * @updated 2026-02-11
     * Changes:
     * - Added support for multiple file uploads.
     * - Refactored internal processing logic.
     *
     * @param array $file_data The $_FILES array.
     * @return array Upload result data.
     */
    public function uploadFile(array $file_data): array {
        $results = [];
        foreach ($file_data as $inputName => $data) {
            if (\is_array($data['name'])) {
                foreach ($data['name'] as $i => $name) {
                    $results[] = $this->processFile([
                        'name'     => $data['name'][$i],
                        'tmp_name' => $data['tmp_name'][$i],
                        'error'    => $data['error'][$i],
                    ]);
                }
            } else {
                $results[] = $this->processFile($data);
            }
        }
        return $results;
    }

    /**
     * Processes a single uploaded file.
     *
     * Validates the upload, checks the file extension,
     * saves the file to the storage directory,
     * and returns the upload result.
     *
     * @param array $file Uploaded file information.
     * @return array Upload result containing success status and file path or error message.
     */
    private function processFile(array $file): array {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => 'Upload error'];
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        $error = $this->validate($file['tmp_name'], $extension);
        if ($error !== null) {
            return ['success' => false, 'message' => $error];
        }

        // A random name: the original name is never used on disk
        $fileName = bin2hex(random_bytes(16)) . '.' . $extension;

        // Write with an absolute path, but keep returning the project-relative path as before
        if (!move_uploaded_file($file['tmp_name'], Path::storage($fileName))) {
            return ['success' => false, 'message' => 'Failed to save file'];
        }

        return ['success' => true, 'path' => 'storage/' . $fileName];
    }

    /**
     * Check an uploaded file before it is saved.
     *
     * - The extension must be listed in ALLOWED_EXTENSIONS (.env).
     * - The size must not exceed UPLOAD_MAX_BYTES (.env, default 2 MiB).
     * - The real content type (read from the file, not from the browser) must match the extension.
     *   Extensions not in MIME_TYPES are refused, because their content cannot be checked.
     *
     * e.g. validate('/tmp/php123', 'png') -> null when it is a real PNG
     *      validate('/tmp/php123', 'png') -> 'Invalid file content' when it is HTML renamed to .png
     *
     * @param string $path Path of the uploaded (temporary) file.
     * @param string $extension Lowercase extension taken from the original name.
     * @return string|null An error message, or null when the file is acceptable.
     */
    public function validate(string $path, string $extension): ?string {
        $allowed = array_map('trim', explode(',', strtolower((string)($_ENV['ALLOWED_EXTENSIONS'] ?? ''))));
        if ($extension === '' || !\in_array($extension, $allowed, true)) {
            return 'Invalid file type';
        }

        $maxBytes = (int)($_ENV['UPLOAD_MAX_BYTES'] ?? self::DEFAULT_MAX_BYTES);
        $size = @filesize($path);
        if ($size === false || $size > $maxBytes) {
            return 'File is too large';
        }

        $mimeTypes = self::MIME_TYPES[$extension] ?? null;
        if ($mimeTypes === null) {
            return 'Invalid file type';
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime === false || !\in_array($mime, $mimeTypes, true)) {
            return 'Invalid file content';
        }

        return null;
    }
}