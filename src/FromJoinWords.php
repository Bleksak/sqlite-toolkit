<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromJoinWords implements StateInterface
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<Token> $words
     */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public array $words,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_JOIN) {
            return new FromStart(
                $this->host,
                $this->terms,
                $this->numbering,
                new JoinContext(
                    JoinOperator::of($this->words, $text, $start),
                    $this->words[0]->start,
                    JoinOperator::isNatural($this->words),
                ),
                $end,
            );
        }

        if (!Token::isJoinKeyword($kind) || \count($this->words) >= 3) {
            throw ParseError::unexpected($text, $start);
        }

        return new self($this->host, $this->terms, $this->numbering, [
            ...$this->words,
            new Token($kind, $text, $start, $end),
        ]);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->words[0]->end);
    }
}
