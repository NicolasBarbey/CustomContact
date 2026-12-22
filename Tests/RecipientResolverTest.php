<?php

declare(strict_types=1);

namespace CustomContact\Tests;

use CustomContact\Service\RecipientResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RecipientResolverTest extends TestCase
{
    private const FIELDS = [
        ['type' => 'text', 'label' => 'Name'],
        ['type' => 'select-contact', 'label' => 'Contact', 'Liste email contact' => [
            ['label' => 'Sales', 'email' => 'sales@example.com'],
            ['label' => 'Support', 'email' => ' support@example.com'],
        ]],
    ];

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string, 2: list<string>}>
     */
    public static function submissions(): iterable
    {
        yield 'a listed contact' => [['Contact' => 'sales@example.com'], 'shop@example.com', ['sales@example.com']];
        yield 'a contact listed with a space' => [['Contact' => 'support@example.com'], 'shop@example.com', ['support@example.com']];
        yield 'an address nobody listed' => [['Contact' => 'other@example.net'], 'shop@example.com', ['shop@example.com']];
        yield 'nothing picked' => [['Contact' => ''], 'shop@example.com', ['shop@example.com']];
        yield 'a list instead of an address' => [['Contact' => ['sales@example.com']], 'shop@example.com', ['shop@example.com']];
        yield 'several addresses on the form' => [[], 'a@example.com, b@example.com,', ['a@example.com', 'b@example.com']];
        yield 'no address at all' => [[], '', []];
    }

    /**
     * @param array<string, mixed> $postedFields
     * @param list<string>         $expected
     */
    #[DataProvider('submissions')]
    public function testTheRecipients(array $postedFields, string $formEmails, array $expected): void
    {
        self::assertSame($expected, (new RecipientResolver())->resolve(self::FIELDS, $postedFields, $formEmails));
    }
}
