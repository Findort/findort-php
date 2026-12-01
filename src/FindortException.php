<?php

declare(strict_types=1);

namespace Findort;

/** Thrown for API errors. getCode() is the HTTP status, errorCode the Findort code (e.g. rate_limited). */
final class FindortException extends \RuntimeException
{
    public function __construct(string $message, int $status, public readonly string $errorCode)
    {
        parent::__construct($message, $status);
    }
}
