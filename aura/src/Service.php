<?php

namespace ghostphp\aura;

use ghostphp\aura\Template;
use ghostphp\aura\Repository;
use ghostphp\aura\utils\Session;

/**
 * Class Service
 *
 * Provides various utility methods for managing sessions, CSRF tokens, and rendering templates.
 */
class Service {
    /**
     * @var Repository The repository instance.
     */
    private Repository $repository;

    /**
     * @var bool Whether this instance started the current transaction.
     */
    private bool $ownsTransaction = false;

    /**
     * Service constructor.
     *
     * Initializes the repository used for transaction management.
     */
    public function __construct() {
        $this->repository = new Repository();   
    }

    /**
     * Begin a transaction on the repository.
     *
     * Starts a transaction to ensure that multiple database operations are handled atomically.
     * If a transaction is already active on the shared connection (e.g. started by an outer Service),
     * this instance joins it and leaves commit/rollBack to the owner.
     *
     * @return bool True if this instance started the transaction, false if it joined an existing one.
     */
    public function beginTransaction(): bool {
        $pdo = $this->repository->getPdo();

        if ($pdo->inTransaction()) {
            return false; // 外側のトランザクションに参加する
        }

        $pdo->beginTransaction();
        $this->ownsTransaction = true;
        return true;
    }

    /**
     * Commit the current transaction.
     *
     * Only the instance that started the transaction commits it.
     *
     * @return bool True if committed, false if this instance does not own the transaction.
     */
    public function commit(): bool {
        if (!$this->ownsTransaction) {
            return false; // 自分が開始したトランザクションではない
        }

        $this->repository->getPdo()->commit();
        $this->ownsTransaction = false;
        return true;
    }

    /**
     * Roll back the current transaction.
     *
     * Only the instance that started the transaction rolls it back.
     * A joined (inner) Service should throw instead, so the owner can roll back.
     *
     * @return bool True if rolled back, false if this instance does not own the transaction.
     */
    public function rollBack(): bool {
        if (!$this->ownsTransaction) {
            return false; // 自分が開始したトランザクションではない
        }

        $pdo = $this->repository->getPdo();
        // 既に終了している場合に二重ロールバックで落ちないようにする
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $this->ownsTransaction = false;
        return true;
    }

}