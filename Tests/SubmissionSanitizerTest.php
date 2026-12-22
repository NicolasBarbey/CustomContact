<?php

declare(strict_types=1);

namespace CustomContact\Tests;

use CustomContact\Service\SubmissionSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SubmissionSanitizerTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, bool}>
     */
    public static function submissions(): iterable
    {
        yield 'honeypot filled by a bot' => [['Name' => 'Jean', '_customer_email' => 'spam@example.com'], true];
        yield 'honeypot left empty' => [['Name' => 'Jean', '_customer_email' => ''], false];
        yield 'honeypot absent' => [['Name' => 'Jean'], false];
        yield 'honeypot filled with any text' => [['_customer_email' => 'x'], true];
    }

    /**
     * @param array<string, mixed> $postedFields
     */
    #[DataProvider('submissions')]
    public function testAFilledHoneypotMarksTheSubmissionAsSpam(array $postedFields, bool $isBot): void
    {
        self::assertSame($isBot, (new SubmissionSanitizer())->isBot($postedFields));
    }
}
