<?php

declare(strict_types=1);

namespace SillyTavern\SDK\Exception;

/**
 * Thrown when an upstream model / API gateway rejects a generation for
 * content-moderation reasons (e.g. "Inappropriate input/output rejected for
 * security reasons").
 *
 * Extends SillyTavernException so existing catch blocks keep working, while
 * allowing callers to distinguish moderation rejections from transport or
 * server errors.
 */
class ContentRejectedException extends SillyTavernException
{
    public function __construct(
        string $message,
        public readonly string $rawReply = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
