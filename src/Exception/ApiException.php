<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Exception;

/**
 * Thrown when the SillyTavern server returns an HTTP error response (4xx / 5xx).
 */
class ApiException extends SillyTavernException
{
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly string $responseBody = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * Decode the response body as JSON, returning null when it is not valid JSON.
     *
     * @return array<string, mixed>|null
     */
    public function getErrorData(): ?array
    {
        if ($this->responseBody === '') {
            return null;
        }

        $data = json_decode($this->responseBody, true);

        return is_array($data) ? $data : null;
    }
}
