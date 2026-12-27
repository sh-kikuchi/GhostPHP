<?php

use PHPUnit\Framework\TestCase;
use app\services\UserService;
use app\repositories\UserRepository;
use ghostphp\aura\utils\File;
use ghostphp\aura\utils\Session;
use ghostphp\aura\utils\Mail;
use app\requests\UserRequest;
use app\requests\FileRequest;

class UserServiceTest extends TestCase
{
    private UserRepository $repo;
    private File $file;
    private Mail $mail;
    private Session $session;
    private UserService $service;

    protected function setUp(): void
    {
        $this->repo = $this->createMock(UserRepository::class);
        $this->file = $this->createMock(File::class);
        $this->mail = $this->createMock(Mail::class);
        $this->session = $this->createMock(Session::class);

        $this->service = new UserService(
            $this->repo,
            $this->file,
            $this->mail,
            $this->session
        );
    }

    public function test_check_sign()
    {
        $this->repo
            ->method('checkSign')
            ->willReturn(true);

        $this->assertTrue($this->service->checkSign());
    }

    public function test_signup_success()
    {
        $request = $this->createMock(UserRequest::class);

        $request->method('input')
            ->willReturnCallback(function ($key) {
                return match ($key) {
                    'id' => null,
                    'name' => 'taro',
                    'email' => 'test@example.com',
                    'password' => 'pass',
                    default => null,
                };
            });

        $this->repo
            ->method('signup')
            ->willReturn(true);

        $service = new UserService(
            $this->repo,
            $this->file,
            $this->mail,
            $this->session
        );

        $this->assertTrue($service->signup($request));
    }

    public function test_signin_success()
    {
        $request = $this->createMock(UserRequest::class);

        $request->method('input')
            ->willReturnCallback(function ($key) {
                return match ($key) {
                    'id' => null,
                    'name' => 'taro',
                    'email' => 'test@example.com',
                    'password' => 'pass',
                    default => null,
                };
            });


        $this->repo
            ->method('signin')
            ->willReturn(true);

        $service = new UserService(
            $this->repo,
            $this->file,
            $this->mail,
            $this->session
        );

        $this->assertTrue($service->signin($request));
    }

    public function test_signout_calls_repo()
    {
        $this->repo
            ->expects($this->once())
            ->method('signout');

        $this->service->signout();
    }

    public function test_upload_calls_file()
    {
        $fileRequest = $this->createMock(FileRequest::class);

        $fileRequest
            ->method('files')
            ->willReturn(['file']);

        $results = [['name' => 'a.png', 'success' => true, 'path' => 'storage/a.png']];

        $this->file
            ->expects($this->once())
            ->method('uploadFile')
            ->with(['file'])
            ->willReturn($results);

        $this->assertSame($results, $this->service->upload($fileRequest));
    }

    public function test_mail_calls_mailer()
    {
        $data = ['to' => 'a@test.com'];

        $this->mail
            ->expects($this->once())
            ->method('sendMail')
            ->with($data);

        $this->service->mail($data);
    }
}