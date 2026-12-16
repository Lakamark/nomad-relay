<?php

declare(strict_types=1);

namespace App\Logging;

use Psr\Log\AbstractLogger;
use Stringable;

final class ApplicationLogger extends AbstractLogger
{
    private int $errorCount = 0;

    public function log(
        mixed $level,
        string|Stringable $message,
        array $context = [],
    ): void {
        if ($level === 'error') {
            ++$this->errorCount;
        }

        printf("[%s] %s\n", $level, $message);
    }

    public function errorCount(): int
    {
        return $this->errorCount;
    }
}