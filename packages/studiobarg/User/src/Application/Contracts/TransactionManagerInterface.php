<?php

declare(strict_types=1);

namespace Studiobarg\User\Application\Contracts;

interface TransactionManagerInterface
{
    public function begin(): void;
    public function commit(): void;
    public function rollback(): void;
    public function transaction(callable $callback): mixed;
}
