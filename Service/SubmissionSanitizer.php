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

    /**
     * The fields as the mail lists them: a list (checkboxes, multiple select) becomes one line, and the underscores
     * the browser needs in a field name become the spaces of its label. The honeypot is not a field of the form.
     *
     * @param array<string, mixed> $postedFields
     *
     * @return array<string, mixed>
     */
    public function serialise(array $postedFields): array
    {
        $serialised = [];

        foreach ($postedFields as $name => $value) {
            if (self::HONEYPOT_FIELD === $name) {
                continue;
            }

            $serialised[str_replace('_', ' ', (string) $name)] = \is_array($value) ? implode(', ', $value) : $value;
        }

        return $serialised;
    }
}
