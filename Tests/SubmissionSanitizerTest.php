<?php

declare(strict_types=1);

namespace CustomContact\Tests;

use CustomContact\Service\SubmissionSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What the custom contact form does with a posted submission, before the mail is built: spam detection and the
 * shape of the fields the mail lists.
 */
final class SubmissionSanitizerTest extends TestCase
{
    /**
     * @return iterable<string, array{array<string, mixed>, bool}>
     */
    public static function submissions(): iterable
    {
        yield 'honeypot filled by a bot' => [['Nom' => 'Jean', '_customer_email' => 'spam@example.com'], true];
        yield 'honeypot left empty' => [['Nom' => 'Jean', '_customer_email' => ''], false];
        yield 'honeypot absent' => [['Nom' => 'Jean'], false];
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

    public function testAListFieldIsFlattenedOnOneLine(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Sujets' => ['Partitions', 'Livraison'], 'Choix' => ['A']]);

        self::assertSame(['Sujets' => 'Partitions, Livraison', 'Choix' => 'A'], $serialised);
    }

    public function testUnderscoresOfFieldNamesBecomeSpaces(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Nom_complet' => 'Jean Dupont', 'Message' => 'Bonjour']);

        self::assertSame(['Nom complet' => 'Jean Dupont', 'Message' => 'Bonjour'], $serialised);
    }

    public function testTheHoneypotIsNotListedAmongTheFields(): void
    {
        $serialised = (new SubmissionSanitizer())->serialise(['Nom' => 'Jean', '_customer_email' => '']);

        self::assertSame(['Nom' => 'Jean'], $serialised);
    }
}
