<?php
namespace ghostphp\aura;

use ghostphp\aura\https\Redirect;
use ghostphp\aura\https\HttpRequest;
use ghostphp\aura\https\Validator;

/**
 * Class Controller
 *
 * Provides common functionality for controllers, including handling of
 * CSRF tokens, request and response management, and validation.
 */
abstract class Controller {

    /** @var HttpRequest */
    protected HttpRequest $request;

    /** @var Redirect */
    protected Redirect $redirect;

    /** @var Validator */
    protected Validator $validator;

    /**
     * Controller constructor.
     *
     * Initializes the request, response, redirect, and validator instances.
     */
    public function __construct() {
        $this->request   = new HttpRequest();
        $this->redirect  = new Redirect();
        $this->validator = new Validator();
    }

    /**
     * Generate a CSRF token for a specified form.
     *
     * @param string $form_name The name of the form for which the token is being generated.
     * @return string The generated CSRF token.
     */
    public function setToken(string $form_name): string {
        $csrf_token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'][$form_name] = $csrf_token;

        return $csrf_token;
    }

    /**
     * Check if the provided CSRF token is valid for a specified form.
     *
     * @param string $form_name The name of the form to check the token against.
     * @return bool True if the token is valid, false otherwise.
     */
    public function checkToken(string $form_name): bool {
        if (!isset($_SESSION['csrf_token'][$form_name])) {
            return false;
        }

        $token = $this->request->body()['csrf_token'] ?? null;

        return \is_string($token)
            && hash_equals($_SESSION['csrf_token'][$form_name], $token);

    }

    /**
     * Generates a CSRF token and stores it in the session.
     *
     * Stored as the 'default' form of setToken(), so it no longer overwrites
     * the per-form tokens (it used to replace the whole $_SESSION['csrf_token']).
     *
     * @deprecated Use setToken() / checkToken(). This method will be removed in v5.0.
     * @return string The generated CSRF token.
     */
    public function generateCsrfToken(): string {
        return $this->setToken('default');
    }

    /**
     * Validates the provided CSRF token against the one stored in the session.
     *
     * @deprecated Use setToken() / checkToken(). This method will be removed in v5.0.
     * @param string $token The CSRF token submitted in the form.
     * @return bool True if the tokens match, false otherwise.
     */
    public function validateCsrfToken(string $token): bool {
        $stored = $_SESSION['csrf_token']['default'] ?? null;

        return \is_string($stored) && hash_equals($stored, $token);
    }
}