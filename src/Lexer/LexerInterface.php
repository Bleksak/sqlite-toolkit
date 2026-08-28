<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

/**
 * @api Lexer for SQLite SQL.
 */
interface LexerInterface
{
    /**
     * Yields the tokens of the input lazily, a chunk at a time. This
     * is what the parser reads: a chunk is a batch of tokens handed
     * over at once, not a window the reader may look around in.
     *
     * @return \Generator<int, list<Token>, mixed, mixed>
     */
    public function tokenChunks(): \Generator;

    /**
     * Yields the tokens of the input lazily, one at a time, for
     * callers that want a plain token stream.
     *
     * @return \Generator<int, Token, mixed, mixed>
     */
    public function tokens(): \Generator;
}
