<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class FromParenClose implements StateInterface
{
    /**
     * @param list<FromTermContext> $terms
     * @param list<FromTermContext> $inner
     */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public ?JoinContext $join,
        public int $start,
        public array $inner,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return FromSourceComplete::of(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            FromSourceFactory::parenTerms($this->inner, $this->start, $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->start);
    }
}
