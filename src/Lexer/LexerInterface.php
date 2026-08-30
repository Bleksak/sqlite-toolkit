<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Lexer;

/** @api */
interface LexerInterface
{
    /** @return \Generator<int, list<Token>, mixed, mixed> */
    public function tokenChunks(): \Generator;

    /** @return \Generator<int, Token, mixed, mixed> */
    public function tokens(): \Generator;

    /** @return \Generator<int, TokenChunk, mixed, mixed> */
    public function scan(): \Generator;

    public function nextChunk(): ?TokenChunk;
}
