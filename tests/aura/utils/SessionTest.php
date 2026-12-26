<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use app\aura\utils\Session;

class SessionTest extends TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_expired_session_is_cleared_and_id_is_regenerated()
    {
        session_start();
        $_SESSION['signin_user'] = ['id' => 1];
        $_SESSION['expiry_time'] = time() - 10;
        $oldId = session_id();

        new Session();

        $this->assertArrayNotHasKey('signin_user', $_SESSION);
        $this->assertNotSame($oldId, session_id());
        $this->assertGreaterThan(time(), $_SESSION['expiry_time']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_start_hardens_the_session_cookie()
    {
        Session::start();

        $params = session_get_cookie_params();
        $this->assertSame(PHP_SESSION_ACTIVE, session_status());
        $this->assertTrue($params['httponly']);
        $this->assertSame('Lax', $params['samesite']);
        $this->assertSame('1', ini_get('session.use_strict_mode'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_valid_session_is_kept_and_extended()
    {
        session_start();
        $_SESSION['signin_user'] = ['id' => 1];
        $_SESSION['expiry_time'] = time() + 100;
        $oldId = session_id();

        new Session();

        $this->assertSame(['id' => 1], $_SESSION['signin_user']);
        $this->assertSame($oldId, session_id());
        $this->assertGreaterThan(time() + 3000, $_SESSION['expiry_time']);
    }
}
