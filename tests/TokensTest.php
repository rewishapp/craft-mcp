<?php

namespace rewish\craft\mcp\tests;

use PHPUnit\Framework\TestCase;
use rewish\craft\mcp\services\Tokens;

/**
 * @coversNothing
 */
final class TokensTest extends TestCase
{
    public function testPrefixAndFormatConstants(): void
    {
        self::assertSame('cmcp_', Tokens::PREFIX);
        self::assertSame(12, Tokens::PREFIX_LENGTH);
        self::assertSame(24, Tokens::TOKEN_BYTES);
    }

    public function testGeneratePlainToken(): void
    {
        $token = Tokens::generatePlainToken();

        self::assertStringStartsWith(Tokens::PREFIX, $token);
        self::assertSame(53, \strlen($token));
        self::assertTrue(Tokens::isValidFormat($token));
    }

    public function testExtractPrefix(): void
    {
        $token = 'cmcp_abcdef1234567890';
        self::assertSame('cmcp_abcdef1', Tokens::extractPrefix($token));
        self::assertSame(12, \strlen(Tokens::extractPrefix($token)));
    }

    public function testIsValidFormat(): void
    {
        self::assertTrue(Tokens::isValidFormat('cmcp_12345678'));
        self::assertFalse(Tokens::isValidFormat('cmcp_short'));
        self::assertFalse(Tokens::isValidFormat('other_12345678'));
        self::assertFalse(Tokens::isValidFormat(''));
        self::assertFalse(Tokens::isValidFormat('   '));
    }

    public function testHash(): void
    {
        $raw = 'cmcp_test123456';
        self::assertSame(hash('sha256', $raw), Tokens::hash($raw));
        self::assertSame(hash('sha256', $raw), Tokens::hash('  '.$raw.'  '));
    }

    public function testIsExpiredUtc(): void
    {
        self::assertTrue(Tokens::isExpiredUtc('2020-01-01 00:00:00'));
        self::assertFalse(Tokens::isExpiredUtc('2099-01-01 00:00:00'));
        self::assertTrue(Tokens::isExpiredUtc('invalid-date-string'));
    }
}
