<?php

namespace App\Services;

use RuntimeException;

class ReferencePriceException extends RuntimeException
{
    public readonly ?int $statusCode;

    public readonly string $errorCode;

    public function __construct(?int $statusCode, string $errorCode)
    {
        $this->statusCode = $statusCode;
        $this->errorCode = preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $errorCode) === 1
            ? $errorCode
            : 'unknown_error';

        parent::__construct('A reference price request failed.');
    }

    public function safeSummary(): string
    {
        $status = $this->statusCode === null ? 'unavailable' : (string) $this->statusCode;

        return 'Reference price fetch failed (HTTP '.$status.', errorCode='.$this->errorCode.').';
    }
}
