<?php

// Guarded so an app that still defines its own csrf_token() does not hit "Cannot redeclare"
if (!function_exists('csrf_token')) {
    /**
     * Generate a CSRF token for a form and store it in the session.
     *
     * Same storage as Controller::setToken(), so Controller::checkToken() verifies it.
     * Useful in shared templates such as the header, where no controller passes a token.
     *
     * @example
     * <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token('signout')); ?>">
     *
     * @param string $form_name The name of the form, as passed to checkToken().
     * @return string The generated token.
     */
    function csrf_token(string $form_name): string {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'][$form_name] = $token;

        return $token;
    }
}
