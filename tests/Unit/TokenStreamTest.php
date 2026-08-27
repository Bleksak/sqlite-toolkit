<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Lexer;
use Bleksak\SqliteParser\Lexer\Token;
use Bleksak\SqliteParser\Lexer\TokenStream;
use Bleksak\SqliteParser\ParseError;
use PHPUnit\Framework\TestCase;

final class TokenStreamTest extends TestCase
{
    private function stream(string $sql): TokenStream
    {
        return new TokenStream(new Lexer($sql)->tokens());
    }

    public function testCurrentIsFirstToken(): void
    {
        $stream = $this->stream('SELECT 1');
        self::assertSame(TokenKind::Select, $stream->current()?->kind);
    }

    public function testPeekDoesNotConsume(): void
    {
        $stream = $this->stream('SELECT 1');
        self::assertSame(TokenKind::Integer, $stream->peekAt(1)?->kind);
        self::assertSame(TokenKind::Select, $stream->current()?->kind);
    }

    public function testPeekAtEofIsNull(): void
    {
        $stream = $this->stream('SELECT 1');
        self::assertNull($stream->peekAt(2));
        self::assertNull($stream->peekAt(10));
    }

    public function testTakeReturnsConsumedToken(): void
    {
        $stream = $this->stream('SELECT 1');
        $taken = $stream->take();
        self::assertSame(TokenKind::Select, $taken->kind);
        self::assertSame('SELECT', $taken->text);
        self::assertSame(TokenKind::Integer, $stream->current()?->kind);
    }

    public function testNextReturnsNewCurrent(): void
    {
        $stream = $this->stream('SELECT 1');
        self::assertSame(TokenKind::Integer, $stream->next()?->kind);
        self::assertNull($stream->next());
    }

    public function testEatReturnsConsumedToken(): void
    {
        $stream = $this->stream('SELECT 1');
        $taken = $stream->eat(TokenKind::Select);
        self::assertSame('SELECT', $taken->text);
        self::assertSame(TokenKind::Integer, $stream->current()?->kind);
    }

    public function testEatMismatchThrows(): void
    {
        $stream = $this->stream('SELECT 1');
        try {
            $stream->eat(TokenKind::From);
            self::fail('expected ParseError');
        } catch (ParseError $e) {
            self::assertSame('expected from, got select', $e->getMessage());
            self::assertSame(0, $e->offset);
            self::assertSame('SELECT', $e->token);
        }
        self::assertSame(TokenKind::Select, $stream->current()?->kind);
    }

    public function testTakeAtEofThrows(): void
    {
        $stream = $this->stream('SELECT 1');
        $stream->take();
        $stream->take();
        try {
            $stream->take();
            self::fail('expected ParseError');
        } catch (ParseError $e) {
            self::assertSame('unexpected end of input', $e->getMessage());
            self::assertSame(8, $e->offset);
            self::assertNull($e->token);
        }
    }

    public function testNextAtEofThrows(): void
    {
        $stream = $this->stream('');
        $this->expectException(ParseError::class);
        $stream->next();
    }

    public function testEatAtEofThrows(): void
    {
        $stream = $this->stream('SELECT');
        $stream->eat(TokenKind::Select);
        $this->expectException(ParseError::class);
        $stream->eat(TokenKind::From);
    }

    public function testEmptyStream(): void
    {
        $stream = $this->stream('');
        self::assertNull($stream->current());
        self::assertNull($stream->peekAt(1));
        self::assertNull($stream->last());
    }

    public function testLastIsLastYielded(): void
    {
        $stream = $this->stream('SELECT 1');
        $stream->next();
        $stream->next();
        $last = $stream->last();
        self::assertNotNull($last);
        self::assertSame(TokenKind::Integer, $last->kind);
        self::assertSame(8, $last->end);
    }

    public function testPullsAreLazy(): void
    {
        $tokens = [
            new Token(TokenKind::Select, 'SELECT', 0, 6),
            new Token(TokenKind::Integer, '1', 7, 8),
        ];
        $pulled = new \ArrayObject([0]);
        $factory = static function () use ($pulled, $tokens): \Generator {
            foreach ($tokens as $token) {
                $pulled[0]++;
                yield $token;
            }
        };

        $stream = new TokenStream($factory());
        self::assertSame(TokenKind::Select, $stream->current()?->kind);
        self::assertSame(1, $pulled[0]);
        self::assertSame(TokenKind::Integer, $stream->peekAt(1)?->kind);
    }

    public function testTakeAllInOrder(): void
    {
        $stream = $this->stream('SELECT 1 FROM t');
        self::assertSame('SELECT', $stream->take()->text);
        self::assertSame('1', $stream->take()->text);
        self::assertSame('FROM', $stream->take()->text);
        self::assertSame('t', $stream->take()->text);
        self::assertNull($stream->current());
    }
}
