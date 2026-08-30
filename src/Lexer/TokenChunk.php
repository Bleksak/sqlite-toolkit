<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Lexer;

/**
 * A run of tokens as four parallel arrays rather than a run of Token
 * objects. The parser reads a token as four scalars, so nothing has to
 * be allocated to hand one over.
 */
final class TokenChunk
{
    /**
     * @param list<Token::KIND_*> $kinds
     * @param list<string> $texts
     * @param list<int> $starts
     * @param list<int> $ends
     */
    public function __construct(
        public array $kinds,
        public array $texts,
        public array $starts,
        public array $ends,
        public int $count,
    ) {}

    /** @return list<Token> */
    public function tokens(): array
    {
        $tokens = [];

        for ($i = 0; $i < $this->count; $i++) {
            $tokens[] = new Token(
                $this->kinds[$i],
                $this->texts[$i],
                $this->starts[$i],
                $this->ends[$i],
            );
        }

        return $tokens;
    }
}
