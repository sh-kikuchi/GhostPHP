<?php

// Guarded so an app that still defines its own h() does not hit "Cannot redeclare"
if (!function_exists('h')) {
    /**
     * Anti-XSS measures: escaping process.
     * @param ?string  $str
     * @return string htmlspecialchars($str)
     */
    function h(?string $str): string {
        return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
    }
}
