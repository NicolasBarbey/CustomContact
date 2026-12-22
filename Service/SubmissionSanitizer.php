<?php

declare(strict_types=1);

namespace CustomContact\Service;

/**
 * The pure rules applied to what a visitor posts on a custom contact form: no database, no request.
 */
final readonly class SubmissionSanitizer
{
    /** A bot fills every input it finds: a real visitor never sees this one, so a value in it means a bot. */
    public const HONEYPOT_FIELD = '_customer_email';

    /**
     * @param array<string, mixed> $postedFields
     */
    public function isBot(array $postedFields): bool
    {
        return !empty($postedFields[self::HONEYPOT_FIELD]);
    }
}
