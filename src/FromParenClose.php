<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::RightParen) {
            throw ParseError::unexpected($token);
        }

        return FromSourceComplete::of(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            FromSourceFactory::parenTerms(
                $this->inner,
                $this->start,
                $token->end,
            ),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->start);
    }
}
