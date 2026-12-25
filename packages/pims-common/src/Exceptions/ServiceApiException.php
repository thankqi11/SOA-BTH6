<?php

namespace Pims\Common\Exceptions;

use RuntimeException;

final class ServiceApiException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message, public readonly array $errors = [])
    {
        parent::__construct($message, $status);
    }

    public function payload(): array
    {
        return ['message' => $this->getMessage(), 'errors' => $this->errors];
    }
}
