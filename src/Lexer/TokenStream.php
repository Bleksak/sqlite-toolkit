<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\ParseError;

/**
 * A pull-based cursor over a token generator. The constructor starts
 * the source at the first token; beyond that, only the tokens needed
 * for lookahead are buffered and the rest of the stream stays
 * unscanned.
 */
final class TokenStream
{
    /** @var list<Token> */
    private array $buffer = [];

    private ?Token $last = null;

    public function __construct(
        /** @var \Generator<int, Token, mixed, mixed> */
        private readonly \Generator $source,
    ) {
        // Start the source up to the first yield so pull() can always
        // advance with next(); an unwound generator would skip its
        // first token on the first next() call.
        if (!$this->source->valid()) {
            return;
        }

        $token = $this->source->current();
        \assert($token instanceof Token);

        $this->buffer[] = $token;
        $this->last = $token;
    }

    /** The token at the cursor, or null at the end of the input. */
    public function current(): ?Token
    {
        $this->refill(1);

        return $this->buffer[0] ?? null;
    }

    /** Looks $offset tokens ahead of the cursor without consuming. */
    public function peekAt(int $offset): ?Token
    {
        $this->refill($offset + 1);

        return $this->buffer[$offset] ?? null;
    }

    /**
     * Advances the cursor and returns the new current token (null at
     * the end of the input).
     *
     * @throws ParseError
     */
    public function next(): ?Token
    {
        $this->take();
        $this->refill(1);

        return $this->buffer[0] ?? null;
    }

    /**
     * Consumes the current token and returns it.
     *
     * @throws ParseError
     */
    public function take(): Token
    {
        $this->refill(1);

        $token = $this->buffer[0] ?? null;
        if ($token === null) {
            throw $this->eofError();
        }

        \array_shift($this->buffer);

        return $token;
    }

    /**
     * Asserts the current token's kind, consumes it, and returns it.
     *
     * @throws ParseError
     */
    public function eat(TokenKind $kind): Token
    {
        $this->refill(1);

        $token = $this->buffer[0] ?? null;
        if ($token === null) {
            throw $this->eofError();
        }

        if ($token->kind !== $kind) {
            throw new ParseError(
                \sprintf(
                    'expected %s, got %s',
                    $kind->value,
                    $token->kind->value,
                ),
                $token->start,
                $token->text,
            );
        }

        \array_shift($this->buffer);

        return $token;
    }

    /** The last yielded token, or null if none was yielded yet. */
    public function last(): ?Token
    {
        return $this->last;
    }

    private function refill(int $count): void
    {
        while (\count($this->buffer) < $count) {
            $token = $this->pull();
            if ($token === null) {
                break;
            }

            $this->buffer[] = $token;
        }
    }

    /**
     * The next not-yet-buffered token, or null when the source is
     * exhausted. pull() runs only when a token is requested, so the
     * source is never scanned ahead of the cursor.
     */
    private function pull(): ?Token
    {
        $this->source->next();

        if (!$this->source->valid()) {
            return null;
        }

        $token = $this->source->current();
        $this->last = $token;

        return $token;
    }

    private function eofError(): ParseError
    {
        return new ParseError(
            'unexpected end of input',
            $this->last->end ?? 0,
            null,
        );
    }
}
