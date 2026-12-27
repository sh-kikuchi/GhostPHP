<?php
// vendor/bin/phpunit --display-warnings tests/services/PostServiceTest.php

use PHPUnit\Framework\TestCase;
use app\services\PostService;
use ghostphp\aura\Logger;
use ghostphp\aura\utils\Session;
use app\repositories\PostRepository;
use app\repositories\UserRepository;
use app\requests\PostRequest;

require 'bootstrap.php';

/**
 * Test cases for PostService.
 */
class PostServiceTest extends TestCase {
    private PostService $service;
    private PostRepository $postRepository;
    private UserRepository $userRepository;
    private Logger $logger;
    private Session $session;

    /**
     * Set up test dependencies.
     *
     * @return void
     */
    protected function setUp(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = ['signin_user' => ['id' => 1, 'name' => 'me']];
        $_POST = [];

        $this->logger = $this->createMock(Logger::class);
        $this->postRepository = $this->createMock(PostRepository::class);
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->session = $this->createMock(Session::class);

        $this->service = new PostService(
            $this->logger,
            $this->postRepository,
            $this->userRepository,
            $this->session
        );
    }

    /**
     * Test retrieving the post list.
     *
     * @return void
     */
    public function testIndex(): void {
        $posts = [
            [
                'id' => 1,
                'title' => 'Post1',
                'body' => 'Body'
            ]
        ];

        $this->postRepository
            ->expects($this->once())
            ->method('show')
            ->willReturn($posts);

        $result = $this->service->index();

        $this->assertEquals($posts, $result);
    }

    /**
     * Test retrieving an empty post list returns an empty array.
     *
     * @return void
     */
    public function testIndexEmpty(): void {
        $this->postRepository
            ->expects($this->once())
            ->method('show')
            ->willReturn([]);

        $this->assertSame([], $this->service->index());
    }

    /**
     * Test creating a PostEntity from a request.
     *
     * @return void
     */
    public function testMakePost(): void {
        $request = new PostRequest();

        $request->fill([
            'user_id' => 1,
            'title' => 'Test Title',
            'body' => 'Test Body'
        ]);

        $entity = $this->service->makePost($request);

        $this->assertEquals(1, $entity->getUserId());
        $this->assertEquals('Test Title', $entity->getTitle());
        $this->assertEquals('Test Body', $entity->getBody());
    }

    /**
     * Test that the author is taken from the session, not from the form.
     *
     * @return void
     */
    public function testMakePostIgnoresUserIdFromRequest(): void {
        $request = new PostRequest();
        $request->fill(['user_id' => 99, 'title' => 'T', 'body' => 'B']);

        $this->assertEquals(1, $this->service->makePost($request)->getUserId());
    }

    /**
     * Test that guests cannot create posts.
     *
     * @return void
     */
    public function testCreateRequiresSignin(): void {
        $_SESSION = [];
        $request = new PostRequest();
        $request->fill(['title' => 'T', 'body' => 'B']);

        $this->postRepository->expects($this->never())->method('createPost');

        $this->assertFalse($this->service->create($request));
    }

    /**
     * Test successful post creation.
     *
     * @return void
     */
    public function testCreateSuccess(): void {
        $request = new PostRequest();

        $request->fill([
            'user_id' => 1,
            'title' => 'Test Title',
            'body' => 'Test Body'
        ]);

        $this->postRepository
            ->expects($this->once())
            ->method('createPost')
            ->willReturn(true);

        $this->assertTrue(
            $this->service->create($request)
        );
    }

    /**
     * Test failed post creation.
     *
     * @return void
     */
    public function testCreateFailure(): void {
        $request = new PostRequest();

        $request->fill([
            'user_id' => 1,
            'title' => 'Test Title',
            'body' => 'Test Body'
        ]);

        $this->postRepository
            ->expects($this->once())
            ->method('createPost')
            ->willReturn(false);

        $this->assertFalse(
            $this->service->create($request)
        );
    }

    /**
     * Test successful post update.
     *
     * @return void
     */
    public function testUpdateSuccess(): void {
        $_SESSION['csrf_token']['post_update'] = 'token';
        $_POST['csrf_token'] = 'token';

        $request = new PostRequest();

        $request->fill([
            'id' => 1,
            'user_id' => 1,
            'title' => 'Updated',
            'body' => 'Body',
            'csrf_token' => 'token'
        ]);

        $this->postRepository
            ->method('getPost')
            ->with(1)
            ->willReturn(['id' => 1, 'user_id' => 1]);

        $this->postRepository
            ->expects($this->once())
            ->method('updatePost')
            ->willReturn(true);

        $this->assertTrue(
            $this->service->update($request)
        );
    }

    /**
     * Test that a post written by someone else cannot be updated.
     *
     * @return void
     */
    public function testUpdateDeniedForOtherAuthor(): void {
        $request = new PostRequest();
        $request->fill(['id' => 1, 'title' => 'Updated', 'body' => 'Body']);

        $this->postRepository
            ->method('getPost')
            ->willReturn(['id' => 1, 'user_id' => 2]);

        $this->postRepository->expects($this->never())->method('updatePost');

        $this->assertFalse($this->service->update($request));
    }

    /**
     * Test successful post deletion.
     *
     * @return void
     */
    public function testDeleteSuccess(): void {
        $_SESSION['csrf_token']['post_delete'] = 'token';
        $_POST['csrf_token'] = 'token';

        $this->postRepository
            ->method('getPost')
            ->with(1)
            ->willReturn(['id' => 1, 'user_id' => 1]);

        $this->postRepository
            ->expects($this->once())
            ->method('deletePost')
            ->with(1)
            ->willReturn(true);

        $this->assertTrue(
            $this->service->delete(1)
        );
    }

    /**
     * Test that a post written by someone else cannot be deleted.
     *
     * @return void
     */
    public function testDeleteDeniedForOtherAuthor(): void {
        $this->postRepository
            ->method('getPost')
            ->willReturn(['id' => 1, 'user_id' => 2]);

        $this->postRepository->expects($this->never())->method('deletePost');

        $this->assertFalse($this->service->delete(1));
    }

    /**
     * Test that deleting a missing post fails without deleting anything.
     *
     * @return void
     */
    public function testDeleteDeniedForMissingPost(): void {
        $this->postRepository->method('getPost')->willReturn(null);
        $this->postRepository->expects($this->never())->method('deletePost');

        $this->assertFalse($this->service->delete(999));
    }

    /**
     * Test retrieving a post by ID.
     *
     * @return void
     */
    public function testGetPost(): void {
        $post = [
            'id' => 1,
            'title' => 'Post1',
            'body' => 'Body'
        ];

        $this->postRepository
            ->expects($this->once())
            ->method('getPost')
            ->with(1)
            ->willReturn($post);

        $this->assertEquals(
            $post,
            $this->service->getPost(1)
        );
    }
}