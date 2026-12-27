<?php

use PHPUnit\Framework\TestCase;
use ghostphp\aura\Controller;

class ControllerTest extends TestCase
{
    private Controller $controller;

    protected function setUp(): void
    {
        $_SESSION = [];
        $_POST = [];
        $this->controller = new class extends Controller {};
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_POST = [];
    }

    public function test_check_token_accepts_the_token_from_set_token()
    {
        $_POST['csrf_token'] = $this->controller->setToken('signin');

        $this->assertTrue($this->controller->checkToken('signin'));
    }

    public function test_check_token_rejects_a_wrong_or_missing_token()
    {
        $this->controller->setToken('signin');

        $_POST['csrf_token'] = 'wrong';
        $this->assertFalse($this->controller->checkToken('signin'));

        unset($_POST['csrf_token']);
        $this->assertFalse($this->controller->checkToken('signin'));
    }

    public function test_deprecated_generate_csrf_token_does_not_break_per_form_tokens()
    {
        $signin = $this->controller->setToken('signin');
        $legacy = $this->controller->generateCsrfToken();

        // Both kinds of token keep working side by side
        $this->assertTrue($this->controller->validateCsrfToken($legacy));
        $_POST['csrf_token'] = $signin;
        $this->assertTrue($this->controller->checkToken('signin'));
    }

    public function test_csrf_token_helper_is_verified_by_check_token()
    {
        $_POST['csrf_token'] = csrf_token('signout');

        $this->assertTrue($this->controller->checkToken('signout'));
    }
}
