<?php

namespace app\services;

use ghostphp\aura\Service;
use ghostphp\aura\Logger;
use ghostphp\aura\utils\Session;
use app\requests\PostRequest;
use app\entities\PostEntity as Post;
use app\repositories\PostRepository;
use app\repositories\UserRepository;

/**
 * Class PostService
 *
 * Handles post-related business logic.
 *
 * @package app\services
 */
class PostService extends Service {
    /**
     * PostService constructor.
     *
     * @param Logger $logger
     * @param PostRepository $postRepository
     * @param UserRepository $userRepository
     * @param Session $session
     */
    public function __construct(
        private Logger $logger,
        private PostRepository $postRepository,
        private UserRepository $userRepository,
        private Session $session) {
        parent::__construct();
    }

    /**
     * Retrieve the post list.
     *
     * The sign-in check is done by the Controller before calling this method.
     *
     * @return array List of posts (empty array if there are none).
     */
    public function index(): array {
        return $this->postRepository->show();
    }

    /**
     * Create a new post.
     *
     * @param PostRequest $postRequest
     * @return bool
     */
    public function create(PostRequest $postRequest): bool {
        $this->beginTransaction();

        try {

            $post = $this->makePost($postRequest);

            $result =
                $this->postRepository
                    ->createPost($post);

            if (!$result) {
                throw new \Exception(
                    'Post creation failed.'
                );
            }

            $this->commit();

            return true;

        } catch (\Exception $e) {

            $this->rollBack();

            $this->logger->error(
                $e->getMessage()
            );

            return false;
        }
    }

    /**
     * Update an existing post.
     *
     * @param PostRequest $postRequest
     * @return bool
     */
    public function update(PostRequest $postRequest): bool {
        $this->beginTransaction();

        try {

            // Only the author may update a post; the id comes from the form and can be changed
            if (!$this->ownsPost((int)$postRequest->input('id'))) {
                throw new \Exception(
                    'Post update denied: not the author.'
                );
            }

            $post = $this->makePost($postRequest);

            $result =
                $this->postRepository
                    ->updatePost($post);

            if (!$result) {
                throw new \Exception(
                    'Post update failed.'
                );
            }

            $this->commit();

            return true;

        } catch (\Exception $e) {

            $this->rollBack();

            $this->logger->error(
                $e->getMessage()
            );

            return false;
        }
    }

    /**
     * Delete a post.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool {
        $this->beginTransaction();

        try {

            // Only the author may delete a post
            if (!$this->ownsPost($id)) {
                throw new \Exception(
                    'Post deletion denied: not the author.'
                );
            }

            $result =
                $this->postRepository
                    ->deletePost($id);

            if (!$result) {
                throw new \Exception(
                    'Post deletion failed.'
                );
            }

            $this->commit();

            return true;

        } catch (\Exception $e) {

            $this->rollBack();

            $this->logger->error(
                $e->getMessage()
            );

            return false;
        }
    }

    /**
     * Retrieve a post by its ID.
     *
     * @param int $id
     * @return array|null
     */
    public function getPost(int $id): ?array {
        $this->logger->info(
            'Fetching post.'
        );

        return $this->postRepository
            ->getPost($id);
    }

    /**
     * Create a Post entity from the request.
     *
     * @param PostRequest $postRequest
     * @return Post
     */
    public function makePost(PostRequest $postRequest): Post {
        $userId = $this->currentUserId();
        if ($userId === null) {
            throw new \Exception('Not signed in.');
        }

        $post = new Post();

        if (!empty($postRequest->input('id'))) {
            $post->setId($postRequest->input('id'));
        }

        // The author is always the signed-in user, never a user_id sent with the form
        $post->setUserId($userId);
        $post->setTitle($postRequest->input('title'));
        $post->setBody($postRequest->input('body'));

        return $post;
    }

    /**
     * The id of the signed-in user, or null when nobody is signed in.
     *
     * @return int|null
     */
    private function currentUserId(): ?int {
        $id = $_SESSION['signin_user']['id'] ?? null;

        return $id === null ? null : (int)$id;
    }

    /**
     * Whether the signed-in user wrote the given post.
     *
     * @param int $postId
     * @return bool False when nobody is signed in or the post does not exist.
     */
    private function ownsPost(int $postId): bool {
        $userId = $this->currentUserId();
        if ($userId === null) {
            return false;
        }

        $post = $this->postRepository->getPost($postId);

        return $post !== null && (int)$post['user_id'] === $userId;
    }
}